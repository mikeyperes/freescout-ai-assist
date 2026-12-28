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
        // Laravel 5.5 accepts closures or class strings for view composers.
        view()->composer(['masterinbox::inbox','masterinbox::partials.row'], \Closure::fromCallable([$columns,'prime']));
        if (Features::on('background') && Policy::limit()) {
            \Eventy::addFilter('schedule', static function ($schedule) {
                $schedule->command('ai-assist:analyze')->everyFiveMinutes()->withoutOverlapping();
                return $schedule;
            });
        }
    }
}
