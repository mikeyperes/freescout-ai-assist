<?php
/** Format history rows once for the ticket, log page and clipboard. */
namespace Modules\HexawebAIAssist\Logs;

use Modules\HexawebAIAssist\Drivers\Catalog;

/** Format history rows once for the ticket, log page and clipboard. */
final class Details
{
    /** Use the help desk time zone and keep raw content escaped by the view. */
    public static function prepare(object $log): object
    {
        $driver = Catalog::all()[$log->provider] ?? null;
        $log->providerLabel = $driver ? $driver::LABEL : $log->provider;
        $isErr = $log->status === 'error';
        $dt = $log->created_at
            ? (new \DateTime($log->created_at, new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone(config('app.timezone', 'UTC')))->format('Y-m-d H:i:s T')
            : '—';
        $clipText = "=== AI Request Log #{$log->id} ===\n"
            . "Time:         {$dt}\n"
            . "User:         {$log->user_email} (ID: {$log->user_id})\n"
            . "Provider:     {$log->providerLabel}\n"
            . "Model:        {$log->model}\n"
            . "Action:       {$log->action}\n"
            . "Status:       {$log->status}\n"
            . "Duration:     {$log->duration_ms}ms\n"
            . "IP:           {$log->client_ip}\n"
            . "API Endpoint: {$log->api_url}\n"
            . "Page URL:     {$log->page_url}\n";
        if ($isErr) {
            $clipText .= "\nERROR MESSAGE:\n{$log->error_message}\n";
        }
        $responseFormatted = $log->response_json
            ? json_encode(json_decode($log->response_json), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '(empty)';
        $clipText .= "\n--- REQUEST PAYLOAD ---\n{$log->request_json}\n\n--- RESPONSE JSON ---\n{$responseFormatted}";
        $log->isError = $isErr;
        $log->time = $dt;
        $log->clipText = $clipText;
        $log->responseFormatted = $responseFormatted;
        $log->conversationUrl = $log->conversation_id ? url('/conversation/'.$log->conversation_id) : null;
        $log->page = $log->page_url ? basename((string) parse_url($log->page_url, PHP_URL_PATH)) : '—';
        return $log;
    }
}
