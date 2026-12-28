<?php
/** Define the provider-specific pieces of one model request. */
namespace Modules\HexawebAIAssist\Drivers;

/** Define the provider-specific pieces of one model request. */
interface Provider
{
    // Summary: keep provider presentation, pricing and credit behavior with its transport.
    // Issue: adding a driver used to require changes across the panel, billing and logs.
    // Solution: shared screens consume these capabilities from the same discovered class.
    // Test: ProviderTest exercises a single additional class through the whole workflow.
    public const SYMBOL = '•';
    public const ICON = 'flash';
    public const DESCRIPTION = '';
    public const LEGACY_SETTINGS = null;
    public const RATES = [];
    public const MANUAL_FIELD = null;
    public const REFRESHABLE = false;
    public const BILLING_LINKS = [];

    /** Read cached credit information without making an external request. */
    public function balance(): array;

    /** Refresh only when the administrator invokes a supported billing action. */
    public function refresh(#[\SensitiveParameter] string $key): bool;

    /** Build authentication headers exclusively for the transport. */
    public function headers(#[\SensitiveParameter] string $key): array;

    /** Build the provider's ordered message list. */
    public function payload(string $model, string $prompt, string $system, int $limit): array;

    /** Interpret the provider's error envelope and return safe staff and administrator details. */
    public function failure(int $status, #[\SensitiveParameter] array $data, #[\SensitiveParameter] string $key): ProviderError;

    /** Return text and input and output token counts. */
    public function answer(array $data): array;
}
