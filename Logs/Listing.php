<?php
/** Read bounded, filtered administrator history. */
namespace Modules\HexawebAIAssist\Logs;

use Modules\HexaCore\Core\Core;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Settings\Features;

/** Read bounded, filtered administrator history. */
final class Listing
{
    /** Scope all reads and preserve existing filters. */
    public function rows(Request $request)
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('logs'), 403);
        $query = DB::table('ai_request_logs')->orderByDesc('id');
        foreach (['provider','status','action'] as $filter) {
            $value = $request->input($filter);
            if ($value !== null && $value !== '') {
                abort_unless(is_string($value) && strlen($value) <= 50, 422);
                $query->where($filter, $value);
            }
        }
        return $query->limit(200)->get()->map([Details::class,'prepare']);
    }
}
