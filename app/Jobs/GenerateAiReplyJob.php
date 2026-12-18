<?php

namespace App\Jobs;

use App\Helpers\SalaryHelper;
use App\Services\AiReplyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class GenerateAiReplyJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;
    public int $timeout = 70;

    public function __construct(
        public string $requestId,
        public int $userId,
        public string $conversation,
    ) {
    }

    public function handle(AiReplyService $aiReplyService): void
    {
        SalaryHelper::logActivity($this->userId, 'ai_reply_processing_started', [
            'request_id' => $this->requestId,
            'conversation_length' => mb_strlen($this->conversation),
        ]);

        Cache::put($this->cacheKey(), [
            'user_id' => $this->userId,
            'status' => 'processing',
            'message' => 'Generating AI reply...',
            'created_at' => now()->toIso8601String(),
        ], now()->addMinutes(15));

        try {
            $result = $aiReplyService->generateReply($this->userId, $this->conversation, $this->requestId);

            Cache::put($this->cacheKey(), [
                'user_id' => $this->userId,
                'status' => 'success',
                'reply' => $result['reply'],
                'provider' => $result['provider'],
                'matched_words' => $result['matched_words'],
                'completed_at' => now()->toIso8601String(),
            ], now()->addMinutes(15));
        } catch (\Throwable $exception) {
            \Log::warning('Queued AI reply job failed.', [
                'request_id' => $this->requestId,
                'user_id' => $this->userId,
                'message' => $exception->getMessage(),
            ]);

            SalaryHelper::logActivity($this->userId, 'ai_reply_job_failed', [
                'request_id' => $this->requestId,
                'conversation_length' => mb_strlen($this->conversation),
                'message' => $exception->getMessage(),
            ]);

            Cache::put($this->cacheKey(), [
                'user_id' => $this->userId,
                'status' => 'failed',
                'message' => $exception->getMessage() ?: 'Unable to generate an AI reply right now.',
                'completed_at' => now()->toIso8601String(),
            ], now()->addMinutes(15));

            throw $exception;
        }
    }

    public function failed(\Throwable $exception): void
    {
        SalaryHelper::logActivity($this->userId, 'ai_reply_job_failed_final', [
            'request_id' => $this->requestId,
            'conversation_length' => mb_strlen($this->conversation),
            'message' => $exception->getMessage(),
        ]);

        Cache::put($this->cacheKey(), [
            'user_id' => $this->userId,
            'status' => 'failed',
            'message' => $exception->getMessage() ?: 'Unable to generate an AI reply right now.',
            'completed_at' => now()->toIso8601String(),
        ], now()->addMinutes(15));
    }

    private function cacheKey(): string
    {
        return 'ai_reply_request:' . $this->requestId;
    }
}
