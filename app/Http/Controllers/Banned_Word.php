<?php

namespace App\Http\Controllers;

use App\Helpers\SalaryHelper;
use App\Jobs\GenerateAiReplyJob;
use App\Services\AiReplyService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Models\BannedWord;

class Banned_Word extends Controller
{
    public function __construct(private AiReplyService $aiReplyService)
    {
    }

    public function index()
    {
        return view('banned_word.page', [
            'user' => Auth::user(),
            'page' => (object)[
                'page_title' => 'Banned Words',
                'page_description' => 'Manage your banned words list',
            ]
        ]);
    }

    public function add(Request $request)
    {
        try {
            // Accept either 'word' or 'banned_word' from the request
            $word = $request->input('banned_word') ?? $request->input('word');

            // Validate the word
            $request->validate([
                'banned_word' => 'required|string|max:255',
            ], [
                'banned_word.required' => 'Word is required.',
                'banned_word.max' => 'Word cannot exceed 255 characters.',
            ]);

            // Check if word already exists
            if (BannedWord::where('word', strtolower($word))->where('created_by', Auth::user()->id)->exists()) {
                return response()->json([
                    'status' => 'failed',
                    'message' => 'This word is already in the banned list.',
                ], 422);
            }

            $bannedWord = BannedWord::create([
                'word' => strtolower(trim($word)),
                'created_by' => Auth::user()->id,
                'created_date' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Banned word added successfully.',
                'data' => $bannedWord
            ]);
        } catch (\Exception $e) {
            \Log::error('Error adding banned word: ' . $e->getMessage());
            return response()->json([
                'status' => 'failed',
                'message' => 'Error adding banned word: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function get_list()
    {
        try {
            $words = BannedWord::where('created_by', Auth::user()->id)
                ->orderBy('created_date', 'desc')
                ->get();

            return response()->json($words);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Error retrieving banned words: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $word = BannedWord::where('id', $id)
                ->where('created_by', Auth::user()->id)
                ->firstOrFail();

            // Check authorization
            $this->authorize('delete', $word);

            $word->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Banned word deleted successfully.'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Record not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Error deleting banned word: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function check(Request $request)
    {
        $request->validate([
            'word' => 'required|string|max:255',
        ]);

        $word = trim($request->input('word'));
        $excludeId = $request->input('exclude_id');

        $query = BannedWord::where('word', strtolower($word))
            ->where('created_by', Auth::user()->id);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $exists = $query->exists();

        return response()->json(['exists' => $exists]);
    }

    public function update(Request $request, $id)
    {
        try {
            // Accept either 'word' or 'banned_word' from the request
            $word = $request->input('banned_word') ?? $request->input('word');

            $request->validate([
                'banned_word' => 'required|string|max:255',
            ], [
                'banned_word.required' => 'Word is required.',
                'banned_word.max' => 'Word cannot exceed 255 characters.',
            ]);

            $bannedWord = BannedWord::where('id', $id)
                ->where('created_by', Auth::user()->id)
                ->firstOrFail();

            // Check authorization
            $this->authorize('update', $bannedWord);

            // Check if new word already exists (excluding current record)
            if (BannedWord::where('word', strtolower($word))
                ->where('created_by', Auth::user()->id)
                ->where('id', '!=', $id)
                ->exists()) {
                return response()->json([
                    'status' => 'failed',
                    'message' => 'This word already exists.',
                ], 422);
            }

            $bannedWord->update([
                'word' => strtolower(trim($word)),
                'updated_date' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Banned word updated successfully.',
                'data' => $bannedWord
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Record not found',
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Error updating banned word: ' . $e->getMessage());
            return response()->json([
                'status' => 'failed',
                'message' => 'Error updating banned word: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function aiReply(Request $request)
    {
        $request->validate([
            'conversation' => 'required|string|max:12000',
        ]);

        if (! $this->aiReplyService->hasConfiguredProvider()) {
            return response()->json([
                'status' => 'failed',
                'message' => 'No AI provider is configured.',
            ], 500);
        }

        $conversation = trim($request->input('conversation'));
        $requestId = (string) Str::uuid();

        Cache::put($this->aiReplyCacheKey($requestId), [
            'user_id' => Auth::id(),
            'status' => 'queued',
            'message' => 'AI reply request queued.',
            'created_at' => now()->toIso8601String(),
        ], now()->addMinutes(15));

        SalaryHelper::logActivity((int) Auth::id(), 'ai_reply_queued', [
            'request_id' => $requestId,
            'conversation_length' => mb_strlen($conversation),
        ]);

        GenerateAiReplyJob::dispatch($requestId, (int) Auth::id(), $conversation);

        return response()->json([
            'status' => 'queued',
            'request_id' => $requestId,
            'message' => 'AI reply request queued.',
        ], 202);
    }

    public function aiReplyStatus(string $requestId)
    {
        $payload = Cache::get($this->aiReplyCacheKey($requestId));

        if (! is_array($payload) || (int) data_get($payload, 'user_id') !== (int) Auth::id()) {
            return response()->json([
                'status' => 'failed',
                'message' => 'AI reply request not found.',
            ], 404);
        }

        $response = $payload;
        unset($response['user_id']);

        $statusCode = match (data_get($payload, 'status')) {
            'queued', 'processing' => 202,
            'failed' => 422,
            default => 200,
        };

        return response()->json($response, $statusCode);
    }

    private function aiReplyCacheKey(string $requestId): string
    {
        return 'ai_reply_request:' . $requestId;
    }
}
