<?php
/** Declare AI capabilities once and preserve the switches of an existing desk. */
namespace Modules\HexawebAIAssist\Settings;

use Modules\HexaCore\Core\Core;
use App\Option;
use Modules\HexawebAIAssist\Drivers\Dispatcher;
use Modules\HexawebAIAssist\Drivers\Catalog;

/** Declare AI capabilities once and preserve the switches of an existing desk. */
final class Features
{
    public const ID = 'hexawebaiassist';
    public const OPTION = 'hexacore_settings_'.self::ID;
    public const CUTOVER = 'hexawebaiassist_vault';

    /** Register providers as independent switches under a single model service. */
    public function register(): void
    {
        $parts = ['panel'=>'Reply panel', 'compose'=>'Compose', 'templates'=>'Templates',
            'polish'=>'Polish and grammar', 'logs'=>'Request history', 'model'=>'Model requests',
            'balances'=>'Usage and balances'];
        $keys = [];
        $fields = ['daily_limit'=>'Ticket analysis requests per UTC day (0 disables requests)',
            'rates'=>'Optional JSON model rates in USD per million tokens, [input, output]',
            'analysis_provider'=>'Analysis provider ID (blank uses the default)',
            'analysis_model'=>'Analysis model ID (blank uses the provider default)'];
        foreach (Catalog::all() as $id => $driver) {
            $parts[$id] = $driver::LABEL;
            $keys[$id] = $driver::LABEL.' API key';
            $fields[$id.'_model'] = $driver::LABEL.' default model';
            $fields[$id.'_models'] = $driver::LABEL.' models (comma-separated IDs)';
        }
        Core::register([
            'id'=>self::ID, 'title'=>'AI Assist', 'section'=>'Reply tools and ticket analysis',
            'requires'=>['hexacore'], 'fields'=>$fields, 'keys'=>$keys,
            'instructions'=>'One request per changed ticket supplies priority and summary. The daily limit includes failed requests. Zero or blank stops requests. Background analysis shares this limit.',
            'parts'=>$parts + ['rank'=>'Priority rank', 'summary'=>'One-line summary', 'background'=>'Background analysis'],
            'dependencies'=>array_fill_keys(['rank','summary','background'], ['masterinbox']),
            'events'=>['answered'=>'Reply prepared', 'analyzed'=>'Ticket analyzed', 'failed'=>'Analysis failed'],
            'handler'=>Validation::class, 'ai'=>['class'=>Dispatcher::class, 'part'=>'model'],
        ]);
        // Preserve an existing installation without writing options during application boot.
        // A saved Core choice (including disabled) always takes precedence.
        if (Option::get(self::OPTION, null) === null && self::legacy()) {
            $active = array_fill_keys(array_keys($parts), true);
            foreach (Catalog::all() as $id => $driver) {
                $active[$id] = Catalog::legacyEnabled($id);
            }
            Option::$cache[self::OPTION] = ['enabled'=>true, 'parts'=>$active];
        }
    }

    /** A new installation has no active legacy providers and starts entirely off. */
    public static function legacy(): bool
    {
        if (!Option::get(self::CUTOVER, false)) {
            foreach (Catalog::all() as $id=>$driver) {
                if (Catalog::legacyEnabled($id)) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Keep the switches authoritative even for direct HTTP requests. */
    public static function on(string $part): bool
    {
        return Core::enabled(self::ID, $part);
    }
}
