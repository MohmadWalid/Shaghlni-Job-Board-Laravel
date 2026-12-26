<?php

namespace App\Http\Controllers;

use App\Exceptions\GroqApiException;
use App\Exceptions\ResumeParsingException;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Jobs\EvaluateApplicationJob;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Services\ResumeParserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class JobVacancyController extends Controller
{
    /**
     * Display the specified resource.
     */
    public function show(JobVacancy $jobVacancy)
    {
        $jobVacancy->increment('viewCount');
        return view('job-vacancies.show', compact('jobVacancy'));
    }

    /**
     * Show the application form page.
     */
    public function apply(Request $request, JobVacancy $jobVacancy): View|RedirectResponse
    {
        if ($this->hasAlreadyApplied($request, $jobVacancy)) {
            return redirect()
                ->route('job-vacancies.show', $jobVacancy)
                ->with('error', 'You have already applied to this job.');
        }

        $resumes = $request->user()->resumes()->latest('updated_at')->get();

        return view('job-vacancies.apply', compact('jobVacancy', 'resumes'));
    }

    /**
     * Store a new job application.
     *
     * Flow: validate (form request) -> resolve or parse the resume -> persist
     * resume + application atomically -> queue the AI evaluation after commit.
     */
    public function storeApplication(
        StoreJobApplicationRequest $request,
        JobVacancy $jobVacancy,
        ResumeParserService $resumeParser,
    ): RedirectResponse {
        if ($this->hasAlreadyApplied($request, $jobVacancy)) {
            return redirect()
                ->route('job-vacancies.show', $jobVacancy)
                ->with('error', 'You have already applied to this job.');
        }

        $user = $request->user();

        // 1. Resolve the resume. The slow, external Groq call happens here,
        //    OUTSIDE the DB transaction, so no transaction is held open over HTTP.
        $parsedResume = null;

        if ($request->validated('resume_option') === 'new') {
            try {
                $parsedResume = $resumeParser->parse($request->file('resume'));
            } catch (ResumeParsingException $e) {
                // The user's file is unusable: their message is safe to show.
                return back()->withErrors(['resume' => $e->getMessage()])->withInput();
            } catch (GroqApiException $e) {
                // A system fault: log every detail, show the user a safe, actionable message.
                report($e);

                return back()->withErrors(['resume' => $e->userMessage()])->withInput();
            }
        }

        // 2. Persist atomically: never leave an orphan resume without its application.
        $application = DB::transaction(function () use ($request, $user, $jobVacancy, $parsedResume) {
            $resume = $parsedResume === null
                ? $user->resumes()->findOrFail($request->validated('existing_resume_id'))
                : $user->resumes()->create([
                    'file_name' => $request->file('resume')->getClientOriginalName(),
                    'file_url' => 'N/A', // The PDF is not stored; only the parsed data is.
                    ...$parsedResume,
                ]);

            return JobApplication::create([
                'job_vacancy_id' => $jobVacancy->id,
                'resume_id' => $resume->id,
                'user_id' => $user->id,
                'status' => 'Pending',
                'ai_generated_score' => 0,
                'ai_generated_feedback' => null,
            ]);
        });

        // 3. Score asynchronously. afterCommit() guarantees the worker can see the rows.
        EvaluateApplicationJob::dispatch($application)->afterCommit();

        Log::info('Job application submitted', [
            'application_id' => $application->id,
            'user_id' => $user->id,
            'job_vacancy_id' => $jobVacancy->id,
        ]);

        return redirect()
            ->route('job-applications.index')
            ->with('success', 'Application submitted successfully! Our AI is currently evaluating your resume.');
    }

    private function hasAlreadyApplied(Request $request, JobVacancy $jobVacancy): bool
    {
        return JobApplication::query()
            ->where('job_vacancy_id', $jobVacancy->id)
            ->where('user_id', $request->user()->id)
            ->exists();
    }
}
