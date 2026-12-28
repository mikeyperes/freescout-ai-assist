<?php
/** Build a single grammar instruction for both polish controls. */
namespace Modules\HexawebAIAssist\Polish;

/** Build a single grammar instruction for both polish controls. */
final class Grammar
{
    /** Preserve meaning, length and the existing plain-text result. */
    public static function prompt(string $text): string
    {
        abort_if(trim($text) === '', 422);
        return "Polish and improve the grammar, tone, and clarity of the following customer support email reply. "
            . "Preserve the original meaning and intent. Keep the same approximate length. "
            . "Return only the improved text — no commentary, no explanation, no quotes:\n\n".trim($text);
    }
}
