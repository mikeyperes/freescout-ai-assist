<?php
/** Adapt Claude messages and usage to the shared model service. */
namespace Modules\HexawebAIAssist\Drivers\Providers;

use Modules\HexawebAIAssist\Drivers\Provider;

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
}
