<?php
/** Build the same prompt for preview and submission. */
namespace Modules\HexawebAIAssist\Compose;

use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Polish\Grammar;
use Modules\HexawebAIAssist\Templates\Prompt;

/** Build the same prompt for preview and submission. */
final class Draft
{
    /** Return the formatted prompt and whether ticket context was included. */
    public static function build(string $action, Request $request): array
    {
        if ($action === 'polish') {
            return [Grammar::prompt((string) $request->input('text')), false];
        }
        $body = trim(strip_tags((string) $request->input('email_body')));
        if ($action === 'template') {
            $sections = Prompt::sections($request, $body);
        } else {
            $prompt = trim((string) $request->input('prompt'));
            abort_if($prompt === '', 422);
            $sections = ["=== TASK ===\nWrite a customer support email reply.\n".$prompt];
            if ($body !== '') {
                $sections[] = "=== CURRENT EMAIL DRAFT ===\n".$body;
            }
        }
        $mode = $request->input('context_mode');
        $context = $mode === 'threads' ? Context::messages((int) $request->input('conversation_id')) : '';
        if ($context !== '') {
            $sections[] = "=== CONVERSATION CONTEXT ===\n".$context;
        }
        return [Format::append(implode("\n\n", $sections)), $context !== '' || ($mode === 'body_only' && $body !== '')];
    }
}
