<?php
/** Expose the existing request log management routes. */
namespace Modules\HexawebAIAssist\Http\Controllers;

use Modules\HexaCore\Core\Core;
use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Logs\Listing;
use Modules\HexawebAIAssist\Settings\Features;

/** Expose the existing request log management routes. */
final class LogsController
{
    /** Prepare the latest error shortcut outside Blade. */
    public function logs(Request $request, Listing $listing)
    {
        $logs = $listing->rows($request);
        $lastErrorId = $logs->firstWhere('status','error')->id ?? null;
        $providers = [];
        foreach (\Modules\HexawebAIAssist\Drivers\Catalog::all() as $id=>$driver) {
            $providers[$id] = $driver::LABEL;
        }
        return view('hexawebaiassist::admin.logs', compact('logs','lastErrorId','providers'));
    }

    /** Retain the administrator-only confirmed clearing action. */
    public function logsClear()
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('logs'), 403);
        \DB::table('ai_request_logs')->delete();
        return redirect()->route('hexaweb.ai.logs')->with('flash_success_floating','AI request logs cleared.');
    }
}
