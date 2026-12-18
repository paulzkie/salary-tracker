<?php

namespace App\Services;

use App\Helpers\SalaryHelper;
use App\Models\BannedWord;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AiReplyService
{
    public function hasConfiguredProvider(): bool
    {
        return filled(config('services.openrouter.key')) || filled(config('services.openai.key'));
    }

    public function generateReply(int $userId, string $conversation, ?string $requestId = null): array
    {
        if (! $this->hasConfiguredProvider()) {
            throw new \RuntimeException('No AI provider is configured.');
        }

        $bannedWords = BannedWord::where('created_by', $userId)
            ->pluck('word')
            ->filter()
            ->values()
            ->all();

        $lastErrorMessage = 'Unable to generate an AI reply right now.';
        $lastErrorDetails = null;
        $lastStatus = 500;

        try {
            foreach (['openrouter', 'openai'] as $provider) {
                if (blank(config("services.{$provider}.key"))) {
                    continue;
                }

                $response = $this->requestAiCompletion($provider, $conversation);

                if ($response->successful()) {
                    $reply = trim((string) data_get($response->json(), 'choices.0.message.content', ''));

                    SalaryHelper::logActivity($userId, 'ai_reply_completed', [
                        'request_id' => $requestId,
                        'provider' => $provider,
                        'conversation_length' => mb_strlen($conversation),
                        'reply_length' => mb_strlen($reply),
                        'matched_words_count' => count($this->detectBannedWords($reply, $bannedWords)),
                    ]);

                    return [
                        'reply' => $reply,
                        'provider' => $provider,
                        'matched_words' => $this->detectBannedWords($reply, $bannedWords),
                    ];
                }

                $lastErrorDetails = $response->json();
                $lastStatus = $response->status();
                $lastErrorMessage = $this->formatProviderErrorMessage($provider, $lastErrorDetails, $lastStatus);

                if ($provider === 'openrouter' && $this->shouldFallbackToOpenAi($response, $lastErrorDetails) && filled(config('services.openai.key'))) {
                    \Log::warning('OpenRouter request failed, retrying with OpenAI.', [
                        'status' => $lastStatus,
                        'error' => $lastErrorDetails,
                    ]);

                    continue;
                }

                \Log::warning('AI reply provider request failed.', [
                    'provider' => $provider,
                    'status' => $lastStatus,
                    'details' => $lastErrorDetails,
                ]);

                SalaryHelper::logActivity($userId, 'ai_reply_provider_failed', [
                    'request_id' => $requestId,
                    'provider' => $provider,
                    'status' => $lastStatus,
                    'conversation_length' => mb_strlen($conversation),
                ]);

                throw new \RuntimeException($lastErrorMessage);
            }
        } catch (\RuntimeException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            \Log::error('Error generating AI reply: ' . $exception->getMessage());

            throw new \RuntimeException('Unable to generate an AI reply right now.', 0, $exception);
        }

        if ($lastErrorDetails !== null) {
            \Log::warning('AI reply request failed.', [
                'status' => $lastStatus,
                'details' => $lastErrorDetails,
            ]);

            SalaryHelper::logActivity($userId, 'ai_reply_failed', [
                'request_id' => $requestId,
                'status' => $lastStatus,
                'conversation_length' => mb_strlen($conversation),
            ]);
        }

        throw new \RuntimeException($lastErrorMessage);
    }

    private function requestAiCompletion(string $provider, string $conversation): Response
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are a helpful assistant replying to pasted chat conversations. Reply clearly, naturally, and stay concise unless the user asks for detail.',
            ],
            [
                'role' => 'user',
                'content' => $conversation,
            ],
        ];

        if ($provider === 'openrouter') {
            return Http::withHeaders([
                'HTTP-Referer' => (string) config('app.url'),
                'X-Title' => (string) config('app.name'),
            ])
                ->withToken(config('services.openrouter.key'))
                ->connectTimeout(10)
                ->timeout(25)
                ->post(rtrim((string) config('services.openrouter.base_url'), '/') . '/chat/completions', [
                    'model' => config('services.openrouter.model', 'openai/gpt-4o-mini'),
                    'messages' => $messages,
                ]);
        }

        return Http::withToken(config('services.openai.key'))
            ->connectTimeout(10)
            ->timeout(25)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.model', 'gpt-4o-mini'),
                'messages' => $messages,
            ]);
    }

    private function formatProviderErrorMessage(string $provider, ?array $errorDetails, int $status): string
    {
        $providerLabel = $provider === 'openrouter' ? 'OpenRouter' : 'OpenAI';
        $message = (string) data_get($errorDetails, 'error.message', '');

        if ($message !== '') {
            return $providerLabel . ': ' . $message;
        }

        return $providerLabel . ' request failed with status ' . $status . '.';
    }

    private function shouldFallbackToOpenAi(Response $response, ?array $errorDetails): bool
    {
        $status = $response->status();
        $errorCode = strtolower((string) data_get($errorDetails, 'error.code', ''));
        $errorType = strtolower((string) data_get($errorDetails, 'error.type', ''));

        return in_array($status, [402, 408, 409, 425, 429, 500, 502, 503, 504], true)
            || in_array($errorCode, ['billing_not_active', 'insufficient_quota', 'rate_limit_exceeded', 'provider_error', 'provider_unavailable'], true)
            || str_contains($errorType, 'rate_limit')
            || str_contains($errorType, 'quota')
            || str_contains($errorType, 'provider');
    }

    private function detectBannedWords(string $text, array $bannedWords): array
    {
        $matches = [];

        foreach ($bannedWords as $word) {
            $normalizedWord = trim((string) $word);

            if ($normalizedWord === '') {
                continue;
            }

            if (preg_match('/(?<![A-Za-z0-9_])' . preg_quote($normalizedWord, '/') . '(?![A-Za-z0-9_])/i', $text)) {
                $matches[] = strtolower($normalizedWord);
            }
        }

        return array_values(array_unique($matches));
    }
}
