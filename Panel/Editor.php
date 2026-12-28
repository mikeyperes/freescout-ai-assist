<?php
/** Prepare the reply panel without changing its position or the ticket. */
namespace Modules\HexawebAIAssist\Panel;

use Modules\HexaCore\Core\Core;
use App\Option;
use Modules\HexawebAIAssist\Compose\Context;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Templates\Catalog as Templates;

/** Prepare the reply panel without changing its position or the ticket. */
final class Editor
{
    /** Hide interactive tools in View As and when no usable model is available. */
    public function render($conversation): void
    {
        if (!Features::on('panel') || !Features::on('model') || !auth()->check()) {
            return;
        }
        try {
            Core::access()->requireWrite();
            $id = (int) ($conversation->id ?? 0);
            if ($id) {
                Core::access()->ticket($id, true);
            }
            $providers = Catalog::available();
            if (!$providers) {
                return;
            }
            echo view('hexawebaiassist::panel.editor', $this->data($providers, $id))->render();
        } catch (\Throwable) {
            // A hidden ticket or an unavailable optional service must never block the reply form.
            return;
        }
    }

    /** Pass safe values only through the JSON script element. */
    public function data(array $providers, int $id): array
    {
        $defaultProvider = Catalog::preferred($providers);
        $format = trim((string) Option::get('ai_assist.format_instructions', ''));
        $formatConfigured = $format !== '';
        $tabs = array_filter(['compose'=>Features::on('compose'), 'templates'=>Features::on('templates'),
            'polish'=>Features::on('polish'), 'instructions'=>true]);
        $models = $defaults = $systems = $links = [];
        foreach ($providers as $key => $label) {
            $models[$key] = Catalog::choices($key);
            $defaults[$key] = Catalog::model($key);
            $systems[$key] = trim((string) Option::get($key.'_assist.system_prompt', ''));
            $links[$key] = Features::legacy() ? url('/hexaweb/'.$key.'-assist/settings') : url('/hexaweb/ai/settings#providers');
        }
        $templates = isset($tabs['templates']) ? Templates::visible()->get(['id','is_builtin','name'])->unique('name') : collect();
        $groups = $templates->groupBy(static fn ($item) => $item->is_builtin ? 'Built-in' : 'Custom');
        // Keep a large catalog selectable without embedding every prompt in the ticket page.
        $preview = $templates->isEmpty() ? collect() : Templates::visible()
            ->whereIn('id', $templates->take(25)->pluck('id')->all())->get();
        $config = json_encode([
            'formatSchema'=>\Modules\HexawebAIAssist\Compose\Format::RESPONSE_FORMAT,
            'timeZone'=>config('app.timezone','UTC'),
            'defaultProvider'=>$defaultProvider, 'models'=>$defaults, 'systems'=>$systems,
            'hasClaude'=>isset($providers['claude']), 'hasGpt'=>isset($providers['gpt']),
            'composeUrl'=>url('/hexaweb/ai/compose'), 'templateUrl'=>url('/hexaweb/ai/template'),
            'polishUrl'=>url('/hexaweb/ai/polish'), 'settingsUrl'=>url('/hexaweb/ai/settings'),
            'formatConfigured'=>$formatConfigured, 'formatInstructions'=>$format,
            'threadsContext'=>rtrim(Context::messages($id)), 'tabs'=>$tabs,
            'detailUrl'=>url('/hexaweb/ai/templates'),
            'templates'=>(object) $preview->mapWithKeys(static fn ($item) => [$item->id=>Templates::detail($item)])->all(),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        return compact('providers','models','defaults','links','groups','tabs','defaultProvider','formatConfigured','config');
    }
}
