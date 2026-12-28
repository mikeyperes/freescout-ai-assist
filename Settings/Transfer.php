<?php
/** Verify both provider credentials and phone reads before retiring old storage. */
namespace Modules\HexawebAIAssist\Settings;

use Modules\HexaCore\Core\Core;
use App\Module;
use App\Option;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Drivers\Credentials;
use Modules\HexawebAIAssist\Drivers\PhoneKeys;
use Modules\HexaCoreApi\Tickets\Writing\HostAiKeys;

/** Verify both provider credentials and phone reads before retiring old storage. */
final class Transfer
{
    /** Execute one explicit console phase, leaving existing provider modules under operator control. */
    public function run(string $phase): int
    {
        abort_unless(app()->runningInConsole() && in_array($phase,['activate','verify','retire'],true), 403);
        return DB::transaction(function () use ($phase) {
            $active = (bool) Option::get(Features::CUTOVER, false);
            if (!$active && $phase !== 'activate') {
                throw new \LogicException('Activate before verification.');
            }
            if ($phase === 'retire' && (Module::isActive('hexawebclaudeassist') || Module::isActive('hexawebgptassist'))) {
                throw new \LogicException('Original provider modules are still active.');
            }
            $values = Core::values(Features::ID);
            $keys = [];
            foreach (PhoneKeys::SERVICES as $id=>$service) {
                $old = Option::where('name', Credentials::name($id))->lockForUpdate()->value('value');
                if (!$old) {
                    if (!$active || $phase === 'retire') {
                        throw new \LogicException('Missing original credential.');
                    }
                    $keys[$id] = Core::key(Features::ID, $id);
                } else {
                    $keys[$id] = app('encrypter')->decryptString($old);
                }
                if ($phase === 'activate' && !$active) {
                    Core::importKey(Features::ID, $id, $keys[$id]);
                }
                $this->same($keys[$id], Core::key(Features::ID, $id));
            }
            if (!$active) {
                Option::set(Features::OPTION, $values);
                Option::set(Features::CUTOVER, 1);
                unset(Option::$cache[Features::OPTION], Option::$cache[Features::CUTOVER]);
            }
            $this->verify($keys);
            if ($phase === 'retire') {
                foreach (array_keys($keys) as $id) {
                    Option::remove(Credentials::name($id));
                    unset(Option::$cache[Credentials::name($id)]);
                }
                $this->verify($keys);
            }
            return count($keys);
        });
    }

    /** Exercise the actual phone fallback, including its original decryptString reader. */
    private function verify(#[\SensitiveParameter] array $keys): void
    {
        (new PhoneKeys())->prime();
        foreach (PhoneKeys::SERVICES as $id=>$service) {
            $this->same($keys[$id], Credentials::read($id));
            $this->same($keys[$id], app('encrypter')->decryptString(Option::get(Credentials::name($id))));
            if (Module::isActive('hexacoreapi')) {
                $this->same($keys[$id], HostAiKeys::for($service));
            }
        }
    }

    /** Fail the entire transaction on empty, unreadable or conflicting values. */
    private function same(#[\SensitiveParameter] ?string $old, #[\SensitiveParameter] ?string $new): void
    {
        if (!$old || !$new || !hash_equals($old, $new)) {
            throw new \LogicException('Credential mismatch.');
        }
    }
}
