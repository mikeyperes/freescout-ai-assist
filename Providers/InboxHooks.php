<?php
/** Register the optional Master Inbox features only when requested. */
namespace Modules\HexawebAIAssist\Providers;

use Modules\HexawebAIAssist\Insights\Columns;
use Modules\HexawebAIAssist\Insights\Policy;
use Modules\HexawebAIAssist\Settings\Features;

/** Register the optional Master Inbox features only when requested. */
final class InboxHooks
{
    /** A disabled extension registers no column, scheduled job or row action. */
    public function register(): void
    {
        if (!Policy::visible()) {
            return;
        }
        $columns = new Columns();
        \Eventy::addFilter('masterinbox.columns', [$columns,'definitions'], 20, 2);
        \Eventy::addFilter('masterinbox.row_actions', [$columns,'actions'], 20, 3);
        // Summary: load stored insights before any inbox row renders.
        // Issue: composing private inbox views tied both columns to the host's templates.
        // Solution: subscribe once to the authorized page, including refresh and View As.
        // Test: InboxPageTest counts reads for both routes and perspectives.
        \Eventy::addAction('masterinbox.page_loaded', [$columns,'pageLoaded'], 20, 2);
        if (Features::on('background') && Policy::limit()) {
            \Eventy::addFilter('schedule', static function ($schedule) {
                $schedule->command('ai-assist:analyze')->everyFiveMinutes()->withoutOverlapping();
                return $schedule;
            });
        }
    }
}
