<?php

namespace App\Services;

use App\Exceptions\GroqApiException;
use App\Exceptions\ResumeParsingException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

class ResumeParserService
{
    private GroqApiService $groqApi;

    public function __construct(GroqApiService $groqApi)
    {
        $this->groqApi = $groqApi;
    }

    /**
     * Parse a PDF resume and return structured fields.
     *
     * @param  UploadedFile $file  The uploaded PDF resume file.
     * @return array{
     *   contact_details: string,
     *   summary: string,
     *   skills: string,
     *   experience: string,
     *   education: string
     * }
     * @throws ResumeParsingException  If text cannot be extracted from the PDF (user error).
     * @throws GroqApiException        If the Groq API call fails (system error).
     */
    public function parse(UploadedFile $file): array
    {
        $rawText = $this->extractTextFromPdf($file);
        $structured = $this->structureWithGroq($rawText);

        return $this->normalizeOutput($structured);
    }

    /**
     * Extract raw text from the uploaded PDF.
     */
    private function extractTextFromPdf(UploadedFile $file): string
    {
        try {
            $text = (new PdfParser())->parseFile($file->getRealPath())->getText();
        } catch (Throwable $e) {
            Log::warning('PDF parsing failed', [
                'filename' => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);

            throw new ResumeParsingException(
                'We could not read this PDF. Please make sure it is a valid, text-based PDF (not a scan) and try again.',
                previous: $e,
            );
        }

        // Sanitize to valid UTF-8 so json_encode() does not fail when sending the text to Groq.
        $text = trim(mb_convert_encoding($text, 'UTF-8', 'UTF-8'));

        if (mb_strlen($text) < 20) {
            throw new ResumeParsingException(
                'This PDF appears to be empty or a scanned image. Please upload a text-based PDF resume.'
            );
        }

        return $text;
    }

    /**
     * Send raw text to Groq to extract structured resume data.
     *
     * @throws GroqApiException If the Groq API call fails.
     */
    private function structureWithGroq(string $rawText): array
    {
        $systemPrompt = <<<'PROMPT'
You are a resume parsing assistant. Extract structured information from the resume text provided. Respond with ONLY a valid JSON object containing these exact keys: contact_details, summary, skills, experience, education.

Rules:
- contact_details: JSON object with keys: name, email, phone, location
- skills: JSON array of strings
- experience: JSON array of objects with keys: title, company, duration, description
- education: JSON array of objects with keys: degree, institution, year
- summary: string paragraph summarizing the candidate's profile
- If a field is missing from the resume, use an empty array [] or empty string ""
- Do NOT include markdown, code fences, or any text outside the JSON object
PROMPT;

        // Cap the input: a resume never needs more than this, and it bounds token cost.
        return $this->groqApi->complete($systemPrompt, mb_substr($rawText, 0, 20000));
    }

    /**
     * Normalize the Groq output so every field is a JSON-encoded string
     * suitable for storage in the database.
     */
    private function normalizeOutput(array $data): array
    {
        return [
            'contact_details' => is_array($data['contact_details'] ?? null)
                ? json_encode($data['contact_details'])
                : json_encode(['name' => '', 'email' => '', 'phone' => '', 'location' => '']),
            'summary' => is_string($data['summary'] ?? null)
                ? $data['summary']
                : '',
            'skills' => is_array($data['skills'] ?? null)
                ? json_encode($data['skills'])
                : json_encode([]),
            'experience' => is_array($data['experience'] ?? null)
                ? json_encode($data['experience'])
                : json_encode([]),
            'education' => is_array($data['education'] ?? null)
                ? json_encode($data['education'])
                : json_encode([]),
        ];
    }
}
