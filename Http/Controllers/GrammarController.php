<?php
/** Answer the Grammar button: which styles there are, and one corrected text. */
namespace Modules\HexawebAIAssist\Http\Controllers;

use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Grammar\Correction;

/** Answer the Grammar button: which styles there are, and one corrected text. */
final class GrammarController
{
    /** Receive the one service behind both answers. */
    public function __construct(private Correction $correction) {}

    /** List the styles when the menu is first opened. No request to an AI service. */
    public function status()
    {
        return response()->json($this->correction->status());
    }

    /** Correct one text. The ticket is neither read nor changed. */
    public function fix(Request $request)
    {
        return response()->json($this->correction->fix($request->input('text'), $request->input('style')));
    }
}
