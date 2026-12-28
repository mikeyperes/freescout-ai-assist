<?php
/** Run one authorized model request for a new ticket revision. */
namespace Modules\HexawebAIAssist\Insights;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Compose\Context;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Settings\Features;

/** Run one authorized model request for a new ticket revision. */
final class Analyze
{
    /** Share the quota with every entry point. */
    public function __construct(private Reservations $reservations) {}

    /** Resolve current permissions and content before claiming a revision. */
    public function ticket(int $id): string
    {
        Core::access()->requireWrite();
        $limit = Policy::limit();
        if (!$limit) {
            return 'off';
        }
        $ticket = Core::access()->ticket($id, true);
        $providers = Catalog::available();
        $provider = Core::setting(Features::ID, 'analysis_provider') ?: Catalog::preferred($providers);
        if (!isset($providers[$provider])) {
            return 'unavailable';
        }
        $model = Core::setting(Features::ID, 'analysis_model') ?: Catalog::model($provider);
        $content = json_encode(['subject'=>$ticket->subject,'messages'=>Context::messages($id)],
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        $revision = hash('sha256', $content);
        if (!$this->reservations->take($id, $revision, Policy::version($ticket), $limit)) {
            return 'skipped';
        }
        try {
            $answer = Core::ask(Features::ID, Assessment::prompt($content), $provider.'/'.$model);
            $values = Assessment::parse($answer);
        } catch (\Throwable) {
            $values = null;
        }
        if (!$this->reservations->finish($id, $revision, $values)) {
            return 'superseded';
        }
        Core::log(Features::ID, $values ? 'analyzed' : 'failed', $id);
        return $values ? 'ready' : 'failed';
    }
}
