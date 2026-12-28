<?php
/** Reserve an attempt once per content revision across web and scheduled workers. */
namespace Modules\HexawebAIAssist\Insights;

use App\Conversation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Reserve an attempt once per content revision across web and scheduled workers. */
final class Reservations
{
    /** Serialize daily accounting and claim the ticket before any external call. */
    public function take(int $id, string $revision, string $version, int $limit): bool
    {
        if ($limit < 1) {
            return false;
        }
        $day = gmdate('Y-m-d');
        if (!DB::table('ai_analysis_days')->where('day', $day)->exists()) {
            try {
                DB::table('ai_analysis_days')->insert(['day'=>$day, 'attempts'=>0]);
            } catch (QueryException $exception) {
                if (!DB::table('ai_analysis_days')->where('day',$day)->exists()) {
                    throw $exception;
                }
            }
        }
        return DB::transaction(static function () use ($day, $id, $revision, $version, $limit) {
            $counter = DB::table('ai_analysis_days')->where('day',$day);
            $used = (int) (clone $counter)->lockForUpdate()->first()->attempts;
            // A stale worker must never reclaim an older ticket after a newer revision won.
            $ticket = Conversation::where('id',$id)->sharedLock()->first(['id','subject','updated_at','threads_count','state']);
            if (!$ticket || $ticket->state != Conversation::STATE_PUBLISHED || Policy::version($ticket) !== $version) {
                return false;
            }
            $source = ['ticket_version'=>$version, 'message_count'=>(int) $ticket->threads_count,
                'source_updated_at'=>$ticket->updated_at];
            $query = DB::table('ai_ticket_insights')->where('conversation_id', $id);
            $row = (clone $query)->lockForUpdate()->first();
            if ($row && $row->revision === $revision) {
                if ($row->ticket_version !== $version) {
                    $query->update($source);
                }
                return false;
            }
            if ($used >= $limit) {
                return false;
            }
            $values = $source + ['revision'=>$revision, 'state'=>'reserved',
                'priority'=>null, 'summary'=>null, 'updated_at'=>now()];
            if ($row) {
                $query->update($values);
            } else {
                $query->insert($values + ['conversation_id'=>$id]);
            }
            $counter->increment('attempts');
            return true;
        }, 3);
    }

    /** A slow response must not replace a more recent revision. Failures consume the reservation. */
    public function finish(int $id, string $revision, ?array $values): bool
    {
        return DB::table('ai_ticket_insights')->where('conversation_id',$id)->where('revision',$revision)
            ->where('state','reserved')->update(['state'=>$values ? 'ready' : 'failed','updated_at'=>now()] + ($values ?? [])) === 1;
    }
}
