<?php
/** Select the active key store without exposing either credential. */
namespace Modules\HexawebAIAssist\Drivers;

use Modules\HexaCore\Core\Core;
use App\Option;
use Modules\HexawebAIAssist\Settings\Features;

/** Select the active key store without exposing either credential. */
final class Credentials
{
    /** Retain the exact option names used by the mobile grammar extension. */
    public static function name(string $id): string
    {
        return $id.'_assist.api_key_encrypted';
    }

    /** Read legacy encrypted strings only while the original providers own them. */
    public static function read(string $id): ?string
    {
        Core::access()->requireNormal();
        if (!isset(Catalog::all()[$id]) || !Features::on($id)) {
            return null;
        }
        try {
            if (!Features::legacy() || !Catalog::all()[$id]::LEGACY_SETTINGS) {
                return Core::key(Features::ID, $id);
            }
            $cipher = Option::get(self::name($id), '');
            return Catalog::legacyEnabled($id) && $cipher ? app('encrypter')->decryptString($cipher) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
