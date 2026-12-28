<?php
/** Keep existing manual balances and refresh supported credit balances on demand. */
namespace Modules\HexawebAIAssist\Settings;

use Modules\HexaCore\Core\Core;
use App\Option;
use Modules\HexawebAIAssist\Drivers\Credentials;
use Modules\HexawebAIAssist\Drivers\Providers\Gpt;

/** Keep existing manual balances and refresh supported credit balances on demand. */
final class Balances
{
    /** A ticket read never triggers an external call. */
    public static function cached(): array
    {
        // Summary: retain legacy GPT credit information on all displays.
        // Issue: FreeScout may already decode the option, so decoding it twice hides the balance.
        // Solution: accept the native array and decode only a raw string, keeping its original storage.
        // Test: TransferTest checks the cached amount after successful and denied refreshes.
        $saved = Option::get('gpt_assist.balance_cache', '');
        $gpt = is_array($saved) ? $saved : json_decode((string) $saved, true);
        $data = [
            'claude'=>['label'=>'Claude', 'amount'=>(string) Option::get('claude_assist.manual_balance', ''),
                'date'=>(string) Option::get('claude_assist.manual_balance_date', '')],
            'gpt'=>['label'=>'GPT', 'amount'=>(string) ($gpt['available'] ?? ''), 'date'=>(string) ($gpt['fetched_at'] ?? '')],
        ];
        foreach ($data as $id => $item) {
            if (!Features::on($id)) {
                unset($data[$id]);
                continue;
            }
            $data[$id]['url'] = Features::legacy() ? url('/hexaweb/'.$id.'-assist/settings') : url('/hexaweb/ai/settings#providers');
        }
        return $data;
    }

    /** Preserve the last valid amount when a project key cannot access billing. */
    public function refresh(): bool
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('balances') && !Features::legacy() && Features::on('gpt'), 403);
        $key = Credentials::read('gpt');
        if (!$key) {
            return false;
        }
        try {
            $result = Core::network()->request(Features::ID, 'gpt', 'GET',
                'https://api.openai.com/v1/dashboard/billing/credit_grants', (new Gpt())->headers($key));
            $data = json_decode((string) $result->response->getBody(), true);
            if (!is_numeric($data['total_available'] ?? null)) {
                return false;
            }
            Option::set('gpt_assist.balance_cache', json_encode([
                'available'=>number_format((float) $data['total_available'], 2),
                'used'=>number_format((float) ($data['total_used'] ?? 0), 2),
                'granted'=>number_format((float) ($data['total_granted'] ?? 0), 2),
                'fetched_at'=>now()->toDateTimeString(),
            ]));
            unset(Option::$cache['gpt_assist.balance_cache']);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
