<?php
/** Resolve registered provider classes and configured model choices. */
namespace Modules\HexawebAIAssist\Drivers;

use Modules\HexaCore\Core\Core;
use App\Module;
use App\Option;
use Modules\HexawebAIAssist\Settings\Features;

/** Resolve registered provider classes and configured model choices. */
final class Catalog
{
    /** Discover only local classes implementing the provider contract. */
    public static function all(): array
    {
        static $drivers;
        if ($drivers === null) {
            $drivers = [];
            foreach (glob(__DIR__.'/Providers/*.php') as $file) {
                $class = __NAMESPACE__.'\\Providers\\'.basename($file, '.php');
                if (is_subclass_of($class, Provider::class)) {
                    $drivers[$class::ID] = $class;
                }
            }
        }
        return $drivers;
    }

    /** Only pre-existing installations inherit their active provider switches. */
    public static function legacyEnabled(string $id): bool
    {
        return in_array($id, ['claude','gpt'], true) && Module::isActive('hexaweb'.$id.'assist')
            && (string) Option::get($id.'_assist.enabled', '') === '1';
    }

    /** Allow a bounded model ID, never a URL or arbitrary markup. */
    public static function valid(string $model): bool
    {
        return preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,99}$/D', $model) === 1;
    }

    /** Preserve the old provider setting until the administrator chooses a Core override. */
    public static function model(string $id): string
    {
        $driver = self::all()[$id] ?? throw new \InvalidArgumentException('Unknown provider.');
        $saved = trim(Core::setting(Features::ID, $id.'_model'));
        $model = $saved !== '' ? $saved : (string) Option::get($id.'_assist.model', '');
        return self::valid($model) ? $model : $driver::DEFAULT_MODEL;
    }

    /** Keep the current model selectable even if the administrator has customized the list. */
    public static function choices(string $id): array
    {
        $model = self::model($id);
        $ids = trim(Core::setting(Features::ID, $id.'_models'));
        $options = $ids === '' ? self::all()[$id]::MODELS : [];
        foreach (explode(',', $ids) as $choice) {
            if (self::valid(trim($choice))) {
                $options[trim($choice)] = trim($choice);
            }
        }
        return $options + [$model=>$model];
    }

    /** Select an enabled provider without exposing credentials in a view. */
    public static function available(): array
    {
        $available = [];
        foreach (self::all() as $id => $driver) {
            if (Features::on($id) && Credentials::read($id) !== null) {
                $available[$id] = $driver::LABEL;
            }
        }
        return $available;
    }

    /** Resolve the saved default against the current set of usable drivers. */
    public static function preferred(array $available): string
    {
        $saved = Option::get('ai_assist.default_provider', '');
        return isset($available[$saved]) ? $saved : (string) array_key_first($available);
    }
}
