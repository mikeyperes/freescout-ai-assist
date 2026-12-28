<?php
/** Adapt GPT messages and usage to the shared model service. */
namespace Modules\HexawebAIAssist\Drivers\Providers;

use App\Option;
use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Drivers\Provider;
use Modules\HexawebAIAssist\Drivers\ProviderError;

/** Adapt GPT messages and usage to the shared model service. */
final class Gpt implements Provider
{
    public const ID = 'gpt';
    public const LABEL = 'GPT';
    public const ENDPOINT = 'https://api.openai.com/v1/chat/completions';
    public const DEFAULT_MODEL = 'gpt-4o';
    public const MODELS = [
                'gpt-4o'        => 'GPT-4o',
                'gpt-4o-mini'   => 'GPT-4o Mini',
                'gpt-4-turbo'   => 'GPT-4 Turbo',
                'gpt-4'         => 'GPT-4',
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
    ];

    public const RATES = [
        'gpt-4o'        => [2.50,  10.00],
        'gpt-4o-mini'   => [0.15,  0.60],
        'gpt-4-turbo'   => [10.00, 30.00],
        'gpt-4'         => [30.00, 60.00],
        'gpt-3.5-turbo' => [0.50,  1.50],
    ];
    public const SYMBOL = '■';
    public const ICON = 'comment';
    public const DESCRIPTION = 'OpenAI. Fast and broad.';
    public const LEGACY_SETTINGS = '/hexaweb/gpt-assist/settings';
    public const REFRESHABLE = true;
    public const BILLING_LINKS = [
        'Billing'=>'https://platform.openai.com/account/billing/overview',
        'History'=>'https://platform.openai.com/account/billing/history',
    ];
    private const CACHE = self::ID.'_assist.balance_cache';

    /** Read the last valid credit response without contacting billing. */
    public function balance(): array
    {
        // Summary: retain legacy GPT credit information on all displays.
        // Issue: FreeScout may already decode the option, so decoding it twice hides the balance.
        // Solution: accept the native array and decode only a raw string, keeping its original storage.
        // Test: TransferTest checks the cached amount after successful and denied refreshes.
        $saved = Option::get(self::CACHE, '');
        $credit = is_array($saved) ? $saved : json_decode((string) $saved, true);
        return ['amount'=>(string) ($credit['available'] ?? ''), 'date'=>(string) ($credit['fetched_at'] ?? ''),
            'granted'=>(string) ($credit['granted'] ?? ''), 'used'=>(string) ($credit['used'] ?? '')];
    }

    /** Keep the last valid balance when a project key cannot access billing. */
    public function refresh(#[\SensitiveParameter] string $key): bool
    {
        $result = Core::network()->request(Features::ID, self::ID, 'GET',
            'https://api.openai.com/v1/dashboard/billing/credit_grants', $this->headers($key));
        $data = json_decode((string) $result->response->getBody(), true);
        if (!is_numeric($data['total_available'] ?? null)) {
            return false;
        }
        Option::set(self::CACHE, json_encode([
            'available'=>number_format((float) $data['total_available'], 2),
            'used'=>number_format((float) ($data['total_used'] ?? 0), 2),
            'granted'=>number_format((float) ($data['total_granted'] ?? 0), 2),
            'fetched_at'=>now()->toDateTimeString(),
        ]));
        unset(Option::$cache[self::CACHE]);
        return true;
    }

    /** Keep authentication separate from logged request data. */
    public function headers(#[\SensitiveParameter] string $key): array
    {
        return ['Authorization'=>'Bearer '.$key];
    }

    /** Preserve the existing system prompt and token budget. */
    public function payload(string $model, string $prompt, string $system, int $limit): array
    {
        $messages = [];
        if ($system) {
            $messages[] = ['role' => 'system', 'content' => $system];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        return ['model'=>$model, 'max_tokens'=>$limit, 'messages'=>$messages];
    }

    /** Normalize the service-specific response. */
    public function answer(array $data): array
    {
        return [$data['choices'][0]['message']['content'] ?? '', $data['usage']['prompt_tokens'] ?? 0, $data['usage']['completion_tokens'] ?? 0];
    }

    /** Map the GPT error fields before applying generic HTTP fallbacks. */
    public function failure(int $status, #[\SensitiveParameter] array $data, #[\SensitiveParameter] string $key): ProviderError
    {
        $error = is_array($data['error'] ?? null) ? $data['error'] : [];
        $type = $error['type'] ?? null;
        $code = $error['code'] ?? null;
        $kind = [$code, $type];
        $hint = match (true) {
            in_array('insufficient_quota', $kind, true), in_array('billing_hard_limit_reached', $kind, true) => ProviderError::CREDITS,
            in_array('invalid_api_key', $kind, true), in_array('authentication_error', $kind, true) => ProviderError::KEY,
            in_array('rate_limit_exceeded', $kind, true), in_array('rate_limit_error', $kind, true) => ProviderError::RATE,
            in_array('timeout', $kind, true), in_array('request_timeout', $kind, true) => ProviderError::TIMEOUT,
            default => null,
        };
        return ProviderError::from($status, $key, $hint, $type, $error['message'] ?? null, $code);
    }
}
