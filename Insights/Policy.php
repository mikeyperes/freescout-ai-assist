<?php
/** Resolve independent display switches and the shared daily analysis budget. */
namespace Modules\HexawebAIAssist\Insights;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Settings\Features;

/** Resolve independent display switches and the shared daily analysis budget. */
final class Policy
{
    /** Display existing results without making a provider call. */
    public static function visible(): bool
    {
        return Features::on('rank') || Features::on('summary');
    }

    /** A missing, invalid or zero limit never authorizes an attempt. */
    public static function limit(): int
    {
        if (!self::visible() || !Features::on('model')) {
            return 0;
        }
        $value = Core::setting(Features::ID, 'daily_limit');
        return preg_match('/^\d{1,9}$/D', $value) ? (int) $value : 0;
    }

    /** Compare only locally available ticket metadata while drawing an inbox page. */
    public static function version(object $ticket): string
    {
        return hash('sha256', json_encode([$ticket->subject, (string) $ticket->updated_at, (int) $ticket->threads_count]));
    }
}
