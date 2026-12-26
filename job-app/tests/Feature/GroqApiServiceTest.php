<?php

namespace Tests\Feature;

use App\Exceptions\GroqApiException;
use App\Services\GroqApiService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * No database needed: every HTTP call to Groq is faked.
 */
class GroqApiServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.groq.api_key' => 'test-key',
            'services.groq.model' => 'test-model',
        ]);

        Http::preventStrayRequests();
        Sleep::fake(); // skip the real retry backoff
    }

    public function test_it_returns_the_decoded_json_content(): void
    {
        Http::fake(['api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => '{"score":82,"feedback":"Good"}']]],
        ])]);

        $result = app(GroqApiService::class)->complete('system', 'user');

        $this->assertSame(['score' => 82, 'feedback' => 'Good'], $result);
        Http::assertSent(fn ($request) => $request['model'] === 'test-model'
            && $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_a_retired_model_raises_a_non_transient_exception_with_a_safe_user_message(): void
    {
        Http::fake(['api.groq.com/*' => Http::response([
            'error' => [
                'message' => 'The model `test-model` does not exist or you do not have access to it.',
                'type' => 'invalid_request_error',
                'code' => 'model_not_found',
            ],
        ], 404)]);

        try {
            app(GroqApiService::class)->complete('system', 'user');
            $this->fail('Expected GroqApiException.');
        } catch (GroqApiException $e) {
            $this->assertSame(404, $e->status);
            $this->assertSame('model_not_found', $e->errorCode);
            $this->assertFalse($e->isTransient());
            // The user never sees provider internals such as the model name or raw JSON.
            $this->assertStringNotContainsString('test-model', $e->userMessage());
            $this->assertStringNotContainsString('{', $e->userMessage());
        }

        Http::assertSentCount(1); // a 404 is not retried
    }

    public function test_server_errors_are_retried_then_succeed(): void
    {
        Http::fake(['api.groq.com/*' => Http::sequence()
            ->push('upstream error', 503)
            ->push(['choices' => [['message' => ['content' => '{"ok":true}']]]])]);

        $this->assertSame(['ok' => true], app(GroqApiService::class)->complete('system', 'user'));
        Http::assertSentCount(2);
    }

    public function test_rate_limits_are_reported_as_transient(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['error' => ['code' => 'rate_limit_exceeded']], 429)]);

        try {
            app(GroqApiService::class)->complete('system', 'user');
            $this->fail('Expected GroqApiException.');
        } catch (GroqApiException $e) {
            $this->assertTrue($e->isTransient());
            $this->assertStringContainsString('busy', $e->userMessage());
        }

        Http::assertSentCount(3); // first try + 2 retries
    }

    public function test_non_json_content_is_rejected(): void
    {
        Http::fake(['api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Sure! Here is your JSON:']]],
        ])]);

        $this->expectException(GroqApiException::class);

        app(GroqApiService::class)->complete('system', 'user');
    }

    public function test_missing_configuration_fails_fast_without_calling_the_api(): void
    {
        config(['services.groq.api_key' => null]);

        $this->expectException(GroqApiException::class);

        try {
            app(GroqApiService::class)->complete('system', 'user');
        } finally {
            Http::assertNothingSent();
        }
    }
}
