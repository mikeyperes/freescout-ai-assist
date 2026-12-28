<?php
/** Reject invalid limits, unknown providers and unsafe model identifiers. */
namespace Modules\HexawebAIAssist\Settings;

use Modules\HexaCore\Core\Core;
use Modules\HexaCore\Core\Contracts\SectionHandler;
use Modules\HexawebAIAssist\Drivers\Catalog;

/** Reject invalid limits, unknown providers and unsafe model identifiers. */
final class Validation extends SectionHandler
{
    /** Blank fields inherit defaults, while zero always turns analysis off. */
    public function validate(string $scope, ?int $owner, array $values): bool
    {
        $fields = $values['fields'] ?? [];
        if (!preg_match('/^\d{0,9}$/D', $fields['daily_limit'] ?? '')) {
            return false;
        }
        if (!empty($fields['analysis_provider']) && !isset(Catalog::all()[$fields['analysis_provider']])) {
            return false;
        }
        if (trim((string) ($fields['rates'] ?? '')) !== '') {
            $rates = json_decode($fields['rates'], true);
            if (!is_array($rates)) {
                return false;
            }
            foreach ($rates as $model => $pair) {
                if (!Catalog::valid((string) $model) || !is_array($pair) || array_keys($pair) !== [0,1]) {
                    return false;
                }
                foreach ($pair as $rate) {
                    if (!is_numeric($rate) || $rate < 0 || !is_finite((float) $rate)) {
                        return false;
                    }
                }
            }
        }
        foreach ($fields as $key => $value) {
            if ($value !== null && $value !== '' && preg_match('/_models?$/', $key)) {
                $models = str_ends_with($key, '_models') ? explode(',', $value) : [$value];
                foreach ($models as $model) {
                    if (!Catalog::valid(trim($model))) {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    /** Bind optional scheduled work to the administrator who enabled it. */
    public function saved(string $scope, ?int $owner, array $values): void
    {
        if ($scope === 'admin' && !empty($values['parts']['background'])) {
            Core::access()->requireAdmin();
            \App\Option::set('hexawebaiassist_background_owner', auth()->id());
        }
    }

    /** Explain which screen currently owns provider credentials. */
    public function status(string $scope, ?int $owner): string
    {
        return Features::legacy() ? 'Existing provider modules still supply the keys.' : 'Core manages the provider keys.';
    }
}
