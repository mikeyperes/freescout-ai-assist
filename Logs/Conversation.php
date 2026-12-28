<?php
/** Present bounded request history below a permitted conversation. */
namespace Modules\HexawebAIAssist\Logs;

use Modules\HexaCore\Core\Core;
use App\Option;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Settings\Balances;

/** Present bounded request history below a permitted conversation. */
final class Conversation
{
    /** Staff in View As never receive the original administrator's request history. */
    public function render($conversation): void
    {
        if (!Features::on('logs') || empty($conversation->id)) {
            return;
        }
        try {
            Core::access()->requireAdmin();
            Core::access()->ticket((int) $conversation->id);
            $logs = \DB::table('ai_request_logs')->where('conversation_id', $conversation->id)
                ->orderByDesc('id')->limit(50)->get()->map([Details::class, 'prepare']);
            if ($logs->isEmpty()) {
                return;
            }
            $hasError = $logs->contains('status','error');
            $totalCost = $logs->sum('cost_usd');
            $logsUrl = url('/hexaweb/ai/logs');
            $balances = Features::on('balances') ? Balances::cached() : [];
            echo view('hexawebaiassist::logs.conversation', compact('logs','hasError','totalCost','logsUrl','balances'))->render();
        } catch (\Throwable) {
            return;
        }
    }
}
