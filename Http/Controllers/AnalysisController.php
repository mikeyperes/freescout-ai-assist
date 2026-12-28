<?php
/** Guard on-demand analysis with both Master Inbox and Core ticket access. */
namespace Modules\HexawebAIAssist\Http\Controllers;

use Illuminate\Http\Request;
use Modules\MasterInbox\Services\Access;
use Modules\HexawebAIAssist\Insights\Analyze;
use Modules\HexawebAIAssist\Insights\Policy;

/** Guard on-demand analysis with both Master Inbox and Core ticket access. */
final class AnalysisController
{
    /** Rebuild the view context from the signed-in request before spending a request. */
    public function analyze(Request $request, $id, Analyze $analysis)
    {
        abort_unless(Policy::limit(), 403);
        $access = app(Access::class);
        $ticket = $access->ticket($access->resolveViewContext($request), $id, true);
        $status = $analysis->ticket((int) $ticket->id);
        $message = match ($status) {
            'ready'=>'Ticket analyzed.',
            'skipped'=>'Already requested or daily limit reached.',
            default=>'Analysis unavailable.',
        };
        return redirect()->back()->with('flash_success_floating', __($message));
    }
}
