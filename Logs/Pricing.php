<?php
/** Estimate token costs using the existing rates and optional desk overrides. */
namespace Modules\HexawebAIAssist\Logs;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Settings\Features;

/** Estimate token costs using the existing rates and optional desk overrides. */
final class Pricing
{
    /** Unknown models have no estimate unless the administrator supplies rates. */
    public static function cost(string $model, int $input, int $output, array $defaults = []): float
    {
        $custom = json_decode(Core::setting(Features::ID, 'rates'), true);
        $rates = $custom[$model] ?? $defaults[$model] ?? [0,0];
        return round(($input * $rates[0] + $output * $rates[1]) / 1000000, 6);
    }
}
