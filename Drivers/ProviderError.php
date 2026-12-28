<?php
/** Separate the bounded administrator diagnostic from the public reply-editor hint. */
namespace Modules\HexawebAIAssist\Drivers;

use Modules\HexaCore\Core\Connection\Failure;

/** Keep provider prose out of staff responses and secret material out of both channels. */
final class ProviderError
{
    public const CREDITS = 'The AI account is out of credits. Contact an administrator.';
    public const KEY = 'The AI provider rejected the API key. Contact an administrator.';
    public const RATE = 'Too many AI requests. Wait a moment and try again.';
    public const UNREACHABLE = 'The AI provider is unreachable. Try again later.';
    public const TIMEOUT = 'The AI request timed out. Try again later.';
    public const UNKNOWN = 'AI request failed.';

    /** Construct a safe record without retaining the original payload or key. */
    private function __construct(public readonly string $staff, public readonly string $detail) {}

    /** Interpret only the redacted refusal attached to this Core call. */
    public static function fromFailure(Failure $failure, Provider $driver, #[\SensitiveParameter] string $key): self
    {
        // Summary: preserve staff guidance and bounded diagnostics for refused editor requests.
        // Issue: collecting failures from shared HTTP handlers also touched unrelated clients.
        // Solution: consume the Core 1.1.2 failure and pass only decoded JSON to the selected driver.
        // Test: FailureTest covers both providers, transport reasons, masked keys and truncated JSON.
        $reason = $failure->transportReason();
        if ($reason !== null) {
            return self::from($failure->status, $key, $reason === 'timeout' ? self::TIMEOUT : self::UNREACHABLE);
        }

        // Some endpoints omit the media type. Truncated or invalid JSON falls back to HTTP status.
        $type = strtolower(trim(explode(';', $failure->contentType(), 2)[0]));
        $json = $type === '' || $type === 'application/json' || str_ends_with($type, '+json');
        $data = $json ? json_decode($failure->body(), true, 24) : null;
        return $driver->failure($failure->status, is_array($data) ? $data : [], $key);
    }

    /** Keep the HTTP status even if the server returned an unrecognized error document. */
    public static function from(int $status, #[\SensitiveParameter] string $key, ?string $hint = null,
        #[\SensitiveParameter] mixed $type = '', #[\SensitiveParameter] mixed $message = '',
        #[\SensitiveParameter] mixed $code = ''): self
    {
        $hint ??= match ($status) {
            401 => self::KEY,
            408, 504 => self::TIMEOUT,
            429 => self::RATE,
            0, 502, 503 => self::UNREACHABLE,
            default => self::UNKNOWN,
        };
        $fields = [$status ? 'HTTP '.$status : 'Transport error'];
        foreach (['type'=>$type, 'code'=>$code, 'message'=>$message] as $name=>$value) {
            if (is_string($value) && trim($value) !== '') {
                $fields[] = $name.'='.self::clean($value, $key, $name === 'message' ? 400 : 80);
            }
        }
        if (count($fields) === 1) {
            $fields[] = $hint;
        }
        return new self($hint, implode(' | ', $fields));
    }

    /** Suppress raw exchanges if a provider or input accidentally echoes authentication data. */
    public static function sensitive(#[\SensitiveParameter] string $value, #[\SensitiveParameter] string $key): bool
    {
        return str_contains($value, $key) || preg_match('/\b(?:authorization|x-api-key)\b["\\\\\s]*:/i', $value) === 1;
    }

    /** Strip credentials before truncating, even when an upstream error quotes a request header. */
    private static function clean(#[\SensitiveParameter] string $value, #[\SensitiveParameter] string $key, int $limit): string
    {
        // Keep the same marker for Core's masks and for credentials stripped locally.
        $value = str_replace([$key, rawurlencode($key), urlencode($key)], '[redacted]', $value);
        $value = preg_replace('/\*{4,}/', '[redacted]', $value);
        $value = preg_replace('/(?:proxy-)?authorization\b.*|(?:x[-_])?api[-_ ]?key["\x27\s]*[:=].*|\b(?:bearer|basic)\s+\S+.*/is', '[redacted]', $value);
        $value = preg_replace('/\bsk-[a-z0-9_.*-]+|[a-z0-9_-]{36,}/i', '[redacted]', $value);
        $value = trim(preg_replace('/[\p{C}\s]+/u', ' ', $value) ?? '');
        return mb_substr(str_replace($key, '[redacted]', $value), 0, $limit);
    }
}
