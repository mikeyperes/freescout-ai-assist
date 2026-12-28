<?php
/** Apply shared format instructions and parse structured email replies. */
namespace Modules\HexawebAIAssist\Compose;

/** Apply shared format instructions and parse structured email replies. */
final class Format
{
    public const RESPONSE_FORMAT = <<<'EOT'
Return your response using the following XML tags:

<email>Your complete email reply.</email>

<subject>Resolved subject line — only include if a SUBJECT TEMPLATE section was provided. Replace all {shortcodes} with real values inferred from the conversation context or customer data.</subject>

<to>Recipient email address — only include if you can confidently identify one from the conversation context or customer data. Must be a valid email address.</to>

<commentary>Optional. Brief reasoning or notes. Place before <email> if used.</commentary>
EOT;

    /** Append the saved rules and response schema once. */
    public static function append(string $prompt): string
    {
        $sections = [$prompt];
        $rules = trim(\Option::get('ai_assist.format_instructions', '') ?? '');
        if ($rules) {
            $sections[] = "=== FORMAT RULES ===\n" . $rules;
        }
        $sections[] = "=== RESPONSE FORMAT ===\n" . self::RESPONSE_FORMAT;
        return implode("\n\n", $sections);
    }

    /** Preserve plain replies while extracting optional email metadata. */
    public static function parse(string $text): array
    {
        $email      = $text;
        $commentary = '';
        $subject    = '';
        $to         = '';

        if (preg_match('/<email>([\s\S]*?)<\/email>/i', $text, $m)) {
            $email = trim($m[1]);
        } elseif (preg_match('/<email>([\s\S]+)/i', $text, $m)) {
            $email = trim(preg_replace('/<\/email>.*/i', '', $m[1]));
        }

        if (preg_match('/<commentary>([\s\S]*?)<\/commentary>/i', $text, $m)) {
            $commentary = trim($m[1]);
        }

        if (preg_match('/<subject>([\s\S]*?)<\/subject>/i', $text, $m)) {
            $subject = trim($m[1]);
        }

        if (preg_match('/<to>([\s\S]*?)<\/to>/i', $text, $m)) {
            $candidate = trim($m[1]);
            // Only keep if it looks like a valid email address
            if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                $to = $candidate;
            }
        }

        return ['email' => $email, 'commentary' => $commentary, 'subject' => $subject, 'to' => $to];
    }
}
