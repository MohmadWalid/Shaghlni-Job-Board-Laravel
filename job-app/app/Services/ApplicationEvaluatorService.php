<?php

namespace App\Services;

use App\Models\JobVacancy;
use App\Models\Resume;
use App\Exceptions\GroqApiException;

class ApplicationEvaluatorService
{
    private GroqApiService $groqApi;

    public function __construct(GroqApiService $groqApi)
    {
        $this->groqApi = $groqApi;
    }

    /**
     * Evaluate resume compatibility against a job vacancy.
     *
     * Failures are deliberately NOT swallowed here: the queued job decides
     * whether to retry (transient errors) or record a fallback (final failure).
     *
     * @return array{score: int, feedback: string}
     *
     * @throws GroqApiException
     */
    public function evaluate(Resume $resume, JobVacancy $jobVacancy): array
    {
        $result = $this->groqApi->complete(
            $this->buildSystemPrompt(),
            $this->buildUserMessage($resume, $jobVacancy)
        );

        return $this->normalizeResult($result);
    }

    private function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
You are an expert technical recruiter. Your job is to evaluate a candidate's resume against a job vacancy and provide an honest, helpful assessment.

Respond with ONLY a valid JSON object with exactly these keys:
- score: integer from 0 to 100 representing overall compatibility percentage
- feedback: a single string with 3-5 bullet points (using "•") of actionable recommendations for the candidate to improve their application

Scoring guidelines:
- 80–100: Strong match — most required skills present, relevant experience
- 50–79: Moderate match — some relevant skills, notable gaps
- 20–49: Weak match — significant skill gaps, limited relevant experience
- 0–19: Not a match — fundamentally different career path

Be honest but constructive. Focus on specific, actionable improvements.
Do NOT include any text outside the JSON object.
PROMPT;
    }

    private function buildUserMessage(Resume $resume, JobVacancy $jobVacancy): string
    {
        return <<<EOT
JOB VACANCY:
Title: {$jobVacancy->title}
Description: {$jobVacancy->description}
Required Skills: {$jobVacancy->required_skills}
Location: {$jobVacancy->location}
Type: {$jobVacancy->type}

CANDIDATE RESUME:
Summary: {$resume->summary}
Skills: {$resume->skills}
Experience: {$resume->experience}
Education: {$resume->education}
EOT;
    }

    /**
     * Normalize the raw API result into the expected shape.
     */
    private function normalizeResult(array $result): array
    {
        $score = isset($result['score']) ? (int) $result['score'] : 0;
        $score = max(0, min(100, $score)); // Clamp to 0–100

        $feedback = isset($result['feedback']) && is_string($result['feedback'])
            ? $result['feedback']
            : 'No feedback available.';

        return [
            'score' => $score,
            'feedback' => $feedback,
        ];
    }
}
