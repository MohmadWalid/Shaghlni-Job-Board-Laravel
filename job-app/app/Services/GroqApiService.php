<?php

namespace App\Services;

use App\Exceptions\GroqApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GroqApiService
{
    private const ENDPOINT = 'https://api.groq.com/openai/v1/chat/completions';

    private string $apiKey;
    private string $model;
    private int $timeout;

    public function __construct()
    {
        // Read config only: env() returns null once `php artisan config:cache` has run.
        $this->apiKey = (string) config('services.groq.api_key');
        $this->model = (string) config('services.groq.model');
        $this->timeout = (int) config('services.groq.timeout', 30);
    }

    /**
     * Send a prompt to the Groq API and return the decoded JSON response content.
     *
     * @param  string  $systemPrompt  Instructions for the model's role and output format.
     * @param  string  $userMessage   The actual content to process.
     * @return array                  Decoded JSON array from the model's response.
     *
     * @throws GroqApiException  On misconfiguration, HTTP failure or a non-JSON reply.
     */
    public function complete(string $systemPrompt, string $userMessage): array
    {
        if ($this->apiKey === '' || $this->model === '') {
            throw new GroqApiException('Groq is not configured: set GROQ_API_KEY and GROQ_MODEL.', 500, 'not_configured');
        }

        $response = $this->send($systemPrompt, $userMessage);

        if ($response->failed()) {
            $this->throwForFailedResponse($response);
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new GroqApiException('Groq API returned an empty response.', 502, 'empty_response');
        }

        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            Log::warning('Groq API returned non-JSON content', ['content' => mb_substr($content, 0, 500)]);

            throw new GroqApiException('Groq API returned non-JSON content.', 502, 'invalid_json');
        }

        return $decoded;
    }

    /**
     * POST the chat completion, retrying transient failures (network errors,
     * 429 rate limits, 5xx) with a short backoff. Client errors such as 400/401/404
     * are not retried because repeating them cannot succeed.
     */
    private function send(string $systemPrompt, string $userMessage): Response
    {
        try {
            return Http::withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->retry(
                    [500, 1500],
                    when: fn (Throwable $e) => $e instanceof ConnectionException
                        || ($e instanceof RequestException
                            && ($e->response->status() === 429 || $e->response->serverError())),
                    throw: false,
                )
                ->post(self::ENDPOINT, [
                    'model' => $this->model,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userMessage],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new GroqApiException('Could not reach the Groq API: '.$e->getMessage(), null, 'connection_failed', $e);
        }
    }

    private function throwForFailedResponse(Response $response): never
    {
        $errorCode = $response->json('error.code');

        Log::error('Groq API request failed', [
            'status' => $response->status(),
            'model' => $this->model,
            'error_code' => $errorCode,
            'body' => mb_substr($response->body(), 0, 1000),
        ]);

        // A retired or misspelled model is an operator problem, not a user one: make it obvious in the logs.
        if ($errorCode === 'model_not_found') {
            Log::critical("Groq model [{$this->model}] is unavailable. Update GROQ_MODEL in .env.");
        }

        throw new GroqApiException(
            "Groq API returned HTTP {$response->status()}: ".mb_substr($response->body(), 0, 500),
            $response->status(),
            is_string($errorCode) ? $errorCode : null,
        );
    }
}
