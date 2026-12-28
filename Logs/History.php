<?php
/** Store usage and sanitized exchanges in the existing request log. */
namespace Modules\HexawebAIAssist\Logs;

use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Settings\Features;

/** Store usage and sanitized exchanges in the existing request log. */
final class History
{
    /** Never let an unavailable history table discard a staff draft. */
    public static function record(string $provider, string $action, string $model, Request $request, array $result): void
    {
        if (!Features::on('logs')) {
            return;
        }
        try {
            $user = auth()->user();
            \DB::table('ai_request_logs')->insert([
                'user_id'         => $user ? $user->id : null,
                'user_email'      => $user ? $user->email : null,
                'provider'        => $provider,
                'model'           => $model,
                'action'          => $action,
                'conversation_id' => $request->input('conversation_id') ?: null,
                'page_url'        => substr((string) parse_url($request->input('page_url') ?: $request->header('Referer', ''), PHP_URL_PATH), 0, 1000),
                'client_ip'       => $request->ip(),
                'api_url'         => $result['api_url'] ?? '',
                'request_json'    => $result['request_json'] ?? '',
                'response_json'   => $result['raw'] ?? '',
                'status'          => $result['success'] ? 'success' : 'error',
                'error_message'   => $result['success'] ? null : ($result['diagnostic'] ?? $result['error'] ?? ''),
                'duration_ms'     => $result['duration_ms'] ?? 0,
                'input_tokens'    => $result['input_tokens'] ?? 0,
                'output_tokens'   => $result['output_tokens'] ?? 0,
                'cost_usd'        => $result['cost_usd'] ?? 0,
                'created_at'      => now(),
            ]);
        } catch (\Exception $e) {
            // Silent — never break a user-facing request over logging
        }
    }
}
