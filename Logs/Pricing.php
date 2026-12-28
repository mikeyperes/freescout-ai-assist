<?php
/** Estimate token costs using the existing rates and optional desk overrides. */
namespace Modules\HexawebAIAssist\Logs;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Settings\Features;

/** Estimate token costs using the existing rates and optional desk overrides. */
final class Pricing
{
    // Pricing per million tokens [input, output] in USD
    private const RATES = [
        // Claude
        'claude-opus-4-6'            => [15.00, 75.00],
        'claude-sonnet-4-6'          => [3.00,  15.00],
        'claude-haiku-4-5-20251001'  => [0.80,  4.00],
        'claude-3-7-sonnet-20250219' => [3.00,  15.00],
        'claude-3-5-sonnet-20241022' => [3.00,  15.00],
        'claude-3-5-haiku-20241022'  => [0.80,  4.00],
        'claude-3-opus-20240229'     => [15.00, 75.00],
        // GPT
        'gpt-4o'        => [2.50,  10.00],
        'gpt-4o-mini'   => [0.15,  0.60],
        'gpt-4-turbo'   => [10.00, 30.00],
        'gpt-4'         => [30.00, 60.00],
        'gpt-3.5-turbo' => [0.50,  1.50],
    ];

    /** Unknown models have no estimate unless the administrator supplies rates. */
    public static function cost(string $model, int $input, int $output): float
    {
        $custom = json_decode(Core::setting(Features::ID, 'rates'), true);
        $rates = $custom[$model] ?? self::RATES[$model] ?? [0,0];
        return round(($input * $rates[0] + $output * $rates[1]) / 1000000, 6);
    }
}
