<?php
/** Present provider credits and authorize explicit balance updates. */
namespace Modules\HexawebAIAssist\Settings;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Drivers\Credentials;

/** Keep billing reads local and delegate billing protocols to their owners. */
final class Balances
{
    /** A ticket read never triggers an external call. */
    public static function cached(): array
    {
        $data = [];
        $display = Catalog::presentation();
        foreach (Catalog::all() as $id=>$driver) {
            if (Features::on($id)) {
                $data[$id] = $display[$id] + ['manual'=>$driver::MANUAL_FIELD, 'refresh'=>$driver::REFRESHABLE,
                    'links'=>$driver::BILLING_LINKS] + (new $driver())->balance() + ['amount'=>'', 'date'=>''];
            }
        }
        return $data;
    }

    /** Old forms can omit the provider only if exactly one driver supports refresh. */
    public function refresh(?string $id = null): bool
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('balances'), 403);
        $supported = array_filter(Catalog::all(), static fn ($driver) =>
            $driver::REFRESHABLE && Features::on($driver::ID) && !(Features::legacy() && $driver::LEGACY_SETTINGS));
        if ($id === null && count($supported) === 1) {
            $id = array_key_first($supported);
        }
        abort_unless(isset($supported[$id]), 403);
        $key = Credentials::read($id);
        if (!$key) {
            return false;
        }
        try {
            $driver = $supported[$id];
            return (new $driver())->refresh($key);
        } catch (\Throwable) {
            return false;
        }
    }
}
