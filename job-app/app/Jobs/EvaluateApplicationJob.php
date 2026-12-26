<?php

namespace App\Jobs;

use App\Exceptions\GroqApiException;
use App\Models\JobApplication;
use App\Services\ApplicationEvaluatorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class EvaluateApplicationJob implements ShouldQueue
{
    use Queueable;

    /** Total attempts, including the first one. */
    public int $tries = 3;

    /** Seconds before each retry: give a rate-limited or degraded provider time to recover. */
    public array $backoff = [30, 120];

    /** Seconds the worker may spend on one attempt. Must exceed the HTTP timeout plus retries. */
    public int $timeout = 120;

    /** If the application was deleted before the job ran, drop the job silently. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public JobApplication $application
    ) {}

    public function handle(ApplicationEvaluatorService $evaluator): void
    {
        $this->application->loadMissing(['resume', 'job_vacancy']);

        try {
            $evaluation = $evaluator->evaluate($this->application->resume, $this->application->job_vacancy);
        } catch (GroqApiException $e) {
            // Retrying a 400/401/404 (bad request, bad key, retired model) cannot succeed: fail now.
            if (! $e->isTransient()) {
                $this->fail($e);

                return;
            }

            throw $e; // Transient: let the queue retry with backoff.
        }

        $this->application->update([
            'ai_generated_score' => $evaluation['score'],
            'ai_generated_feedback' => $evaluation['feedback'],
        ]);
    }

    /**
     * Called once, after the final attempt fails. The application itself is
     * kept: only the AI evaluation is missing, and a recruiter can still review it.
     */
    public function failed(?Throwable $exception): void
    {
        $this->application->update([
            'ai_generated_score' => 0,
            'ai_generated_feedback' => 'AI evaluation is unavailable for this application. It will be reviewed manually.',
        ]);
    }
}
