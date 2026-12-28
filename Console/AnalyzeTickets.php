<?php
/** Process a bounded set of changed tickets under the enabling administrator’s identity. */
namespace Modules\HexawebAIAssist\Console;

use Modules\HexaCore\Core\Core;
use App\Option;
use Illuminate\Console\Command;
use Modules\HexawebAIAssist\Insights\Analyze;
use Modules\HexawebAIAssist\Insights\Policy;
use Modules\HexawebAIAssist\Settings\Features;

/** Process a bounded set of changed tickets under the enabling administrator’s identity. */
final class AnalyzeTickets extends Command
{
    protected $signature = 'ai-assist:analyze {--batch=10}';
    protected $description = 'Analyze changed tickets within the daily request limit';

    /** Skip disabled owners and completed revisions before loading a bounded batch. */
    public function handle(Analyze $analysis): int
    {
        if (!Features::on('background') || !Policy::limit()) {
            return 0;
        }
        $owner = Core::staff((int) Option::get('hexawebaiassist_background_owner',0));
        if (!$owner || !$owner->isAdmin()) {
            return 1;
        }
        $batch = filter_var($this->option('batch'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>100]]);
        if (!$batch) {
            return 1;
        }
        auth()->setUser($owner);
        $used = (int) \DB::table('ai_analysis_days')->where('day', gmdate('Y-m-d'))->value('attempts');
        if ($used >= Policy::limit()) {
            return 0;
        }
        $rows = Core::access()->conversations()
            ->leftJoin('ai_ticket_insights as ai', 'ai.conversation_id', '=', 'conversations.id')
            ->where(static function ($query) {
                $query->whereNull('ai.conversation_id')
                    ->orWhereColumn('conversations.updated_at', '>', 'ai.source_updated_at')
                    ->orWhereColumn('conversations.threads_count', '<>', 'ai.message_count');
            })
            ->orderByDesc('conversations.updated_at')->orderByDesc('conversations.id')
            ->limit(min($batch, Policy::limit() - $used))->get(['conversations.id']);
        foreach ($rows as $ticket) {
            try {
                $analysis->ticket((int) $ticket->id);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpException) {
                continue;
            }
        }
        return 0;
    }
}
