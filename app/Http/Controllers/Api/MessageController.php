<?php

namespace App\Http\Controllers\Api;

use App\Chat\ChatService;
use App\Chat\ChatTurn;
use App\Chat\MessageData;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Frage stellen und Antwort als Ereignisstrom erhalten (AI-F-01). */
class MessageController extends Controller
{
    public function store(Request $request, string $conversation, ChatService $chat): StreamedResponse
    {
        Gate::authorize('conversations.write');
        $user = $this->user($request);
        $conversation = $this->own($user, $conversation);
        $data = $request->validate([
            'content' => ['required', 'string', 'max:'.config('ai.limits.message_characters')],
            'attachment_ids' => ['array', 'max:'.config('ai.limits.attachments_per_message')],
            'attachment_ids.*' => ['uuid', 'distinct'],
            'personal_data_confirmed' => ['boolean'],
            'flagged_sources' => ['nullable', 'in:send,omit'],
            'history_confirmed_for' => ['nullable', 'uuid'],
        ]);
        if (($data['attachment_ids'] ?? []) !== []) {
            Gate::authorize('attachments.write');
        }
        $lock = $this->lock($conversation);
        try {
            $turn = $chat->ask($user, $conversation, trim((string) $data['content']), array_values($data['attachment_ids'] ?? []), (bool) ($data['personal_data_confirmed'] ?? false), $data['flagged_sources'] ?? null, $data['history_confirmed_for'] ?? null);
        } catch (\Throwable $e) {
            $lock->release();
            throw $e;
        }

        return $this->stream($request, $user, $turn, $chat, $lock);
    }

    public function regenerate(Request $request, string $conversation, ChatService $chat): StreamedResponse
    {
        Gate::authorize('conversations.write');
        $user = $this->user($request);
        $conversation = $this->own($user, $conversation);
        $data = $request->validate(['flagged_sources' => ['nullable', 'in:send,omit'], 'history_confirmed_for' => ['nullable', 'uuid']]);
        $lock = $this->lock($conversation);
        try {
            $turn = $chat->again($user, $conversation, $data['flagged_sources'] ?? null, $data['history_confirmed_for'] ?? null);
        } catch (\Throwable $e) {
            $lock->release();
            throw $e;
        }

        return $this->stream($request, $user, $turn, $chat, $lock);
    }

    public function rate(Request $request, string $message): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'value' => ['present', 'nullable', 'in:helpful,not_helpful'],
            'reason' => ['nullable', 'in:wrong,incomplete,not_useful,tone,other'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $message = Message::query()->with(['attachments', 'sources'])->where('author_role', 'assistant')
            ->whereHas('conversation', fn ($q) => $q->where('user_id', $user->id))->findOrFail($message);
        $negative = $data['value'] === 'not_helpful';
        $message->forceFill([
            'feedback' => $data['value'], 'feedback_reason' => $negative ? ($data['reason'] ?? null) : null,
            'feedback_comment' => $negative && filled($data['comment'] ?? null) ? $data['comment'] : null,
        ])->save();

        return response()->json(['data' => MessageData::from($message)]);
    }

    private function own(User $user, string $id): Conversation
    {
        return Conversation::query()->with('assistant')->where('user_id', $user->id)->findOrFail($id);
    }

    /** Je Unterhaltung nur eine Antwort zugleich; sonst mischen sich zwei Verläufe. */
    private function lock(Conversation $conversation): Lock
    {
        $lock = Cache::lock('answer:'.$conversation->id, (int) config('ai.timeouts.request') * 2 + 30);
        if (! $lock->get()) {
            throw new ProblemException(409, 'answer_in_progress', 'In dieser Unterhaltung läuft noch eine Antwort.');
        }

        return $lock;
    }

    private function stream(Request $request, User $user, ChatTurn $turn, ChatService $chat, Lock $lock): StreamedResponse
    {
        // Sitzung vorher speichern: Während der Antwort bleiben andere Seiten derselben Person bedienbar
        $request->session()->save();

        return response()->stream(function () use ($user, $turn, $chat, $lock): void {
            ignore_user_abort(true);
            set_time_limit(0);
            $send = function (string $text): void {
                echo $text;
                if (! app()->runningUnitTests()) {
                    while (ob_get_level() > 0) {
                        ob_end_flush();
                    }
                    flush();
                }
            };
            $lastBeat = time();
            $emit = function (string $event, array $data) use ($send, &$lastBeat): void {
                $lastBeat = time();
                $send("event: {$event}\ndata: ".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n\n");
            };
            $stopped = function () use ($send, &$lastBeat): bool {
                if (time() - $lastBeat >= 5) {   // Lebenszeichen: Nur beim Schreiben merkt PHP, dass niemand mehr zuhört
                    $lastBeat = time();
                    $send(": warten\n\n");
                }

                return connection_aborted() === 1;
            };
            try {
                $emit('start', ['question' => MessageData::from($turn->question->load(['attachments', 'sources']))]);
                $chat->answer($user, $turn, $emit, $stopped);
            } finally {
                $lock->release();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
