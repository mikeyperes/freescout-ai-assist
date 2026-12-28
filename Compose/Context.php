<?php
/** Limit conversation context to the last ten published customer and staff messages. */
namespace Modules\HexawebAIAssist\Compose;

use App\Thread;
use Illuminate\Support\Facades\DB;

/** Limit conversation context to the last ten published customer and staff messages. */
final class Context
{
    /** The caller must have resolved the ticket through Core before requesting content. */
    public static function messages(int $id): string
    {
        if ($id < 1) {
            return '';
        }
        $threads = DB::table('threads')->where('conversation_id', $id)
            ->whereIn('type', [Thread::TYPE_CUSTOMER, Thread::TYPE_MESSAGE])
            ->where('state', Thread::STATE_PUBLISHED)
            ->orderByDesc('id')->limit(10)->get(['type','body']);
        $parts = [];
        foreach ($threads->reverse() as $thread) {
            $body = mb_substr(trim(strip_tags($thread->body ?? '')), 0, 2000);
            if ($body !== '') {
                $parts[] = ($thread->type == Thread::TYPE_CUSTOMER ? 'Customer' : 'Agent').': '.$body;
            }
        }
        return $parts ? "--- Conversation context ---\n".implode("\n\n", $parts)."\n--- End context ---\n\n" : '';
    }
}
