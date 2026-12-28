<?php
/** Adapt Claude messages and usage to the shared model service. */
namespace Modules\HexawebAIAssist\Drivers\Providers;

use App\Option;
use Modules\HexawebAIAssist\Drivers\Provider;
use Modules\HexawebAIAssist\Drivers\ProviderError;

/** Adapt Claude messages and usage to the shared model service. */
final class Claude implements Provider
{
    public const ID = 'claude';
    public const LABEL = 'Claude';
    public const ENDPOINT = 'https://api.anthropic.com/v1/messages';
    public const DEFAULT_MODEL = 'claude-sonnet-4-6';
    public const MODELS = [
                'claude-opus-4-6'            => 'Claude Opus 4.6',
                'claude-sonnet-4-6'          => 'Claude Sonnet 4.6',
                'claude-haiku-4-5-20251001'  => 'Claude Haiku 4.5',
                'claude-3-7-sonnet-20250219' => 'Claude 3.7 Sonnet',
                'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet',
                'claude-3-5-haiku-20241022'  => 'Claude 3.5 Haiku',
    ];

    public const RATES = [
        'claude-opus-4-6'            => [15.00, 75.00],
        'claude-sonnet-4-6'          => [3.00,  15.00],
        'claude-haiku-4-5-20251001'  => [0.80,  4.00],
        'claude-3-7-sonnet-20250219' => [3.00,  15.00],
        'claude-3-5-sonnet-20241022' => [3.00,  15.00],
        'claude-3-5-haiku-20241022'  => [0.80,  4.00],
        'claude-3-opus-20240229'     => [15.00, 75.00],
    ];
    public const SYMBOL = '⚡';
    public const ICON = 'flash';
    public const DESCRIPTION = 'Anthropic. Best for nuanced, context-aware replies.';
    public const LEGACY_SETTINGS = '/hexaweb/claude-assist/settings';
    public const MANUAL_FIELD = 'manual_balance';
    public const BILLING_LINKS = ['Claude billing'=>'https://console.anthropic.com/settings/billing'];

    /** Read the existing manually maintained amount and date. */
    public function balance(): array
    {
        return ['amount'=>(string) Option::get(self::ID.'_assist.manual_balance', ''),
            'date'=>(string) Option::get(self::ID.'_assist.manual_balance_date', '')];
    }

    /** The credit amount is maintained manually. */
    public function refresh(#[\SensitiveParameter] string $key): bool
    {
        return false;
    }

    /** Keep authentication separate from logged request data. */
    public function headers(#[\SensitiveParameter] string $key): array
    {
        return ['x-api-key'=>$key, 'anthropic-version'=>'2023-06-01'];
    }

    /** Preserve the existing system prompt and token budget. */
    public function payload(string $model, string $prompt, string $system, int $limit): array
    {
        $payload = [
            'model'      => $model,
            'max_tokens' => $limit,
            'messages'   => [['role' => 'user', 'content' => $prompt]],
        ];
        if ($system) {
            $payload['system'] = $system;
        }
        return $payload;
    }

    /** Normalize the service-specific response. */
    public function answer(array $data): array
    {
        return [$data['content'][0]['text'] ?? '', $data['usage']['input_tokens'] ?? 0, $data['usage']['output_tokens'] ?? 0];
    }

    /** Map the Claude error fields before applying generic HTTP fallbacks. */
    public function failure(int $status, #[\SensitiveParameter] array $data, #[\SensitiveParameter] string $key): ProviderError
    {
        $error = is_array($data['error'] ?? null) ? $data['error'] : [];
        $type = $error['type'] ?? null;
        $message = $error['message'] ?? null;
        $hint = match (true) {
            $type === 'billing_error' || (is_string($message) && preg_match('/credit balance is too low|insufficient credits|out of credits/i', $message)) => ProviderError::CREDITS,
            $type === 'authentication_error' => ProviderError::KEY,
            $type === 'rate_limit_error' => ProviderError::RATE,
            $type === 'overloaded_error' => ProviderError::UNREACHABLE,
            $type === 'timeout_error' => ProviderError::TIMEOUT,
            default => null,
        };
        return ProviderError::from($status, $key, $hint, $type, $message);
    }
}
