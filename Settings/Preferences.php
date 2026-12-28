<?php
/** Retain the help desk’s reply format and existing provider preferences. */
namespace Modules\HexawebAIAssist\Settings;

use Modules\HexaCore\Core\Core;
use App\Option;
use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Drivers\Catalog;

/** Retain the help desk’s reply format and existing provider preferences. */
final class Preferences
{
    /** Return only editable fields and availability flags. */
    public function form(): array
    {
        Core::access()->requireAdmin();
        $providers = Catalog::presentation();
        foreach (Catalog::all() as $key=>$driver) {
            $providers[$key] += ['limit'=>Option::get($key.'_assist.max_tokens', 1024),
                'system'=>Option::get($key.'_assist.system_prompt',''), 'model'=>Catalog::model($key)];
        }
        $integrated = array_filter($providers, static fn ($item) => !$item['external']);
        return ['providers'=>$providers, 'available'=>Catalog::available(), 'integrated'=>$integrated,
            'legacy'=>Features::legacy(),
            'format_instructions'=>Option::get('ai_assist.format_instructions', ''),
            'default_provider'=>Option::get('ai_assist.default_provider', array_key_first($providers)),
            'balances'=>Features::on('balances') ? array_intersect_key(Balances::cached(), $integrated) : []];
    }

    /** Validate all settings before applying the first one. */
    public function save(Request $request): void
    {
        Core::access()->requireAdmin();
        $default = $request->input('default_provider');
        $format = $request->input('format_instructions') ?? '';
        abort_unless(is_string($default) && isset(Catalog::all()[$default]) && is_string($format) && strlen($format) <= 65535, 422);
        $updates = ['ai_assist.default_provider'=>$default, 'ai_assist.format_instructions'=>$format];
        foreach (Catalog::all() as $id=>$driver) {
            if (Features::legacy() && $driver::LEGACY_SETTINGS) {
                continue;
            }
            if (Features::on($id) || $request->exists($id.'_limit')) {
                $system = $request->input($id.'_system') ?? '';
                $budget = $request->input($id.'_limit');
                abort_unless(is_string($system) && strlen($system) <= 65535 && filter_var($budget, FILTER_VALIDATE_INT,
                    ['options'=>['min_range'=>1, 'max_range'=>1000000]]), 422);
                $updates[$id.'_assist.system_prompt'] = $system;
                $updates[$id.'_assist.max_tokens'] = (int) $budget;
            }
            $field = $driver::MANUAL_FIELD;
            if ($field && Features::on($id) && Features::on('balances') && $request->exists($field)) {
                $amount = $request->input($field) ?? '';
                abort_unless(is_string($amount) && preg_match('/^(?:\d{1,12}(?:\.\d{1,2})?)?$/D', $amount), 422);
                $updates[$id.'_assist.manual_balance'] = $amount;
                $updates[$id.'_assist.manual_balance_date'] = now()->toDateTimeString();
            }
        }
        \DB::transaction(static function () use ($updates) {
            foreach ($updates as $key=>$value) {
                Option::set($key, $value);
                unset(Option::$cache[$key]);
            }
        });
    }
}
