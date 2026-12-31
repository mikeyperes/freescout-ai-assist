<?php
/** Supply legacy encrypted option reads to the mobile grammar extension after migration. */
namespace Modules\HexawebAIAssist\Drivers;

use App\Option;
use Illuminate\Routing\Events\RouteMatched;
use Modules\HexawebAIAssist\Settings\Features;

/** Supply legacy encrypted option reads to the mobile grammar extension after migration. */
final class PhoneKeys
{
    public const SERVICES = ['claude'=>'anthropic','gpt'=>'openai'];

    /** Resolve only on the two registered phone grammar routes after explicit cutover. */
    public function matched(RouteMatched $event): void
    {
        if ($event->route->getName() === 'hexa-api.call'
            && in_array(trim((string) $event->route->parameter('path'), '/'), ['m/grammar-fix','m/grammar-fix/fix'], true)) {
            $this->lend();
        }
    }

    /** Lend the keys to the grammar calls, whether the phone or the website makes them, once Core holds the keys. */
    public function lend(): void
    {
        if (Option::get(Features::CUTOVER, false)) {
            $this->prime();
        }
    }

    /** Use request-local encrypted aliases, never a second persisted key. */
    public function prime(): void
    {
        foreach (self::SERVICES as $id=>$service) {
            $value = Credentials::read($id);
            Option::$cache[Credentials::name($id)] = $value === null ? '' : app('encrypter')->encryptString($value);
        }
    }
}
