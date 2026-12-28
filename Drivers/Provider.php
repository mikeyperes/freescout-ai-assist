<?php
/** Define the provider-specific pieces of one model request. */
namespace Modules\HexawebAIAssist\Drivers;

/** Define the provider-specific pieces of one model request. */
interface Provider
{
    /** Build authentication headers exclusively for the transport. */
    public function headers(#[\SensitiveParameter] string $key): array;

    /** Build the provider's ordered message list. */
    public function payload(string $model, string $prompt, string $system, int $limit): array;

    /** Return text and input and output token counts. */
    public function answer(array $data): array;
}
