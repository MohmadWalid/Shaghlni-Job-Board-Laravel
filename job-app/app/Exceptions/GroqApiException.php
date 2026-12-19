<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Raised when the Groq API cannot fulfil a request.
 *
 * The exception message is for logs only: it may contain the raw provider
 * response. Show end users {@see userMessage()} instead, which never leaks
 * internals such as model names, keys or HTTP bodies.
 */
class GroqApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    /**
     * Whether retrying later has a reasonable chance of succeeding
     * (rate limits, provider outages, network failures).
     */
    public function isTransient(): bool
    {
        return $this->status === null || $this->status === 429 || $this->status >= 500;
    }

    /**
     * A message that is safe to show to end users.
     */
    public function userMessage(): string
    {
        return match (true) {
            $this->status === 429 => 'Our AI resume service is busy right now. Please try again in a minute.',
            $this->isTransient() => 'Our AI resume service is temporarily unavailable. Please try again in a few minutes.',
            default => 'We could not process your resume right now. Please try again later or choose a saved resume.',
        };
    }

    /**
     * Extra context attached automatically when the exception is reported.
     */
    public function context(): array
    {
        return ['status' => $this->status, 'error_code' => $this->errorCode];
    }
}
