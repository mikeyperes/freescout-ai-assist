<?php
/** Demonstrate a third provider using one class in the isolated fixture catalog. */
namespace Modules\HexawebAIAssist\Tests\Providers;

use Modules\HexawebAIAssist\Drivers\Provider;
use Modules\HexawebAIAssist\Drivers\ProviderError;

/** Use a distinct request format, model, token counts and local credit balance. */
final class Example implements Provider
{
    public const ID = 'example';
    public const LABEL = 'Example Engine';
    public const SYMBOL = '◆';
    public const DESCRIPTION = 'Offline test engine.';
    public const ENDPOINT = 'https://example.invalid/answer';
    public const DEFAULT_MODEL = 'example-small';
    public const MODELS = [self::DEFAULT_MODEL=>'Example Small'];
    public const RATES = [self::DEFAULT_MODEL=>[2, 5]];

    /** Authenticate only on the mocked wire. */
    public function headers(#[\SensitiveParameter] string $key): array
    {
        return ['X-Example'=>$key];
    }

    /** Use field names unknown to the editor. */
    public function payload(string $model, string $prompt, string $system, int $limit): array
    {
        return ['engine'=>$model, 'question'=>$prompt, 'instruction'=>$system, 'budget'=>$limit];
    }

    /** Decode a response unique to this implementation. */
    public function answer(array $data): array
    {
        return [$data['answer'] ?? '', $data['read'] ?? 0, $data['written'] ?? 0];
    }

    /** Provide a known amount for settings and conversation displays. */
    public function balance(): array
    {
        return ['amount'=>'17.25', 'date'=>''];
    }

    /** This provider only reports local credit. */
    public function refresh(#[\SensitiveParameter] string $key): bool
    {
        return false;
    }

    /** Map the Example error fields before applying generic HTTP fallbacks. */
    public function failure(int $status, #[\SensitiveParameter] array $data, #[\SensitiveParameter] string $key): ProviderError
    {
        return ProviderError::from($status, $key, null, $data['problem'] ?? '', $data['description'] ?? '');
    }
}
