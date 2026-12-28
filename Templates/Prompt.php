<?php
/** Assemble a selected template with per-message overrides. */
namespace Modules\HexawebAIAssist\Templates;

use Illuminate\Http\Request;

/** Assemble a selected template with per-message overrides. */
final class Prompt
{
    /** Preserve the order of template instructions and subject substitution. */
    public static function sections(Request $request, string $body): array
    {
        $tpl = Catalog::get((int) $request->input('template_id'));
        $sections = [];
        $extra = trim((string) $request->input('extra'));
        $sections[] = "=== TASK ===\nWrite a customer support email reply.".($tpl->prompt ? "\n".$tpl->prompt : '');
        if ($rules = trim($tpl->instructions ?? '')) {
            $sections[] = "=== TEMPLATE BASELINE INSTRUCTIONS (lower precedence) ===\n".$rules;
        }
        if ($extra !== '') {
            $sections[] = "=== EMAIL-SPECIFIC OVERRIDE (higher precedence) ===\n".$extra;
        }
        if ($body !== '') {
            $sections[] = "=== CURRENT EMAIL DRAFT ===\n".$body;
        }
        if ($subject = trim($tpl->subject_template ?? '')) {
            $sections[] = "=== SUBJECT TEMPLATE ===\nResolve all {shortcodes} in this subject using context: ".$subject;
        }
        return $sections;
    }
}
