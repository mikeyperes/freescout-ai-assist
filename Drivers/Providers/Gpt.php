<?php
/** Adapt GPT messages and usage to the shared model service. */
namespace Modules\HexawebAIAssist\Drivers\Providers;

use Modules\HexawebAIAssist\Drivers\Provider;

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
}
