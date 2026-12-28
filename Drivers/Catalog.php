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
    private static array $drivers = [];

    /** Discover implementations in the supplied local namespace before Core registration. */
    public static function discover(string $directory, string $namespace): void
    {
        foreach (glob($directory.'/*.php') as $file) {
            $class = $namespace.'\\'.basename($file, '.php');
            if (is_subclass_of($class, Provider::class)) {
                self::$drivers[$class::ID] = $class;
            }
        }
    }

    /** Load the module's providers once per application. */
    public static function all(): array
    {
        if (!self::$drivers) {
            self::discover(__DIR__.'/Providers', __NAMESPACE__.'\\Providers');
        }
        return self::$drivers;
    }

    /** Resolve display hints and settings links for all screens from a single catalog. */
    public static function presentation(): array
    {
        $result = [];
        $legacy = Features::legacy();
        foreach (self::all() as $id=>$driver) {
            $external = $legacy && $driver::LEGACY_SETTINGS;
            $result[$id] = ['label'=>$driver::LABEL, 'symbol'=>$driver::SYMBOL, 'icon'=>$driver::ICON,
                'description'=>$driver::DESCRIPTION, 'external'=>$external,
                'url'=>url($external ? $driver::LEGACY_SETTINGS : '/hexaweb/ai/settings#providers')];
        }
        return $result;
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
