<?php
/** Authorize editor requests and preserve the existing response fields. */
namespace Modules\HexawebAIAssist\Compose;

use Modules\HexaCore\Core\Core;
use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Drivers\Dispatcher;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Logs\History;

/** Authorize editor requests and preserve the existing response fields. */
final class Reply
{
    /** Bind the one dispatcher registered with the Core service. */
    public function __construct(private Dispatcher $dispatcher) {}

    /** Reject unknown inputs before fetching templates or ticket data. */
    public function run(string $action, Request $request, bool $preview = false): array
    {
        Core::access()->requireWrite();
        abort_unless(in_array($action, ['compose','template','polish'], true), 422);
        abort_unless(Features::on('panel') && Features::on($action === 'template' ? 'templates' : $action), 403);
        foreach (['prompt','text','email_body','provider','model','context_mode','extra','page_url'] as $field) {
            $value = $request->input($field);
            abort_if($value !== null && (!is_string($value) || strlen($value) > 1000000), 422);
        }
        $id = $request->input('conversation_id');
        abort_unless($id === null || is_string($id) || is_int($id), 422);
        if ($id !== null && $id !== '' && (string) $id !== '0') {
            abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]), 422);
            Core::access()->ticket((int) $id, true);
        }
        abort_unless(in_array($request->input('context_mode', 'off'), ['off','threads','body_only'], true), 422);
        if ($action === 'template') {
            abort_unless(filter_var($request->input('template_id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]), 422);
        }
        [$prompt, $context] = Draft::build($action, $request);
        if ($preview) {
            return ['status'=>'success', 'prompt'=>$prompt, 'has_context'=>$context,
                'has_format_instructions'=>trim((string) \Option::get('ai_assist.format_instructions', '')) !== ''];
        }
        $available = Catalog::available();
        $provider = $request->input('provider') ?: Catalog::preferred($available);
        abort_unless(Features::on('model') && isset($available[$provider]), 403);
        $model = $request->input('model') ?: Catalog::model($provider);
        abort_unless(isset(Catalog::choices($provider)[$model]), 422);
        $result = $this->dispatcher->complete($provider, $model, $prompt);
        History::record($provider, $action, $model, $request, $result);
        $meta = $this->metadata($result);
        if (!$result['success']) {
            return ['status'=>'error', 'msg'=>$result['error']] + $meta;
        }
        Core::log(Features::ID, 'answered', $id ? (int) $id : null);
        $parsed = Format::parse($result['text']);
        return ['status'=>'success', 'text'=>$parsed['email'], '_email'=>$parsed['email'],
            '_commentary'=>$parsed['commentary'], '_subject'=>$parsed['subject'], '_to'=>$parsed['to']] + $meta;
    }

    /** Preserve token and cost details for the inline history. */
    private function metadata(array $result): array
    {
        return [
            '_raw' => $result['raw'] ?? '',
            '_cost' => (float)($result['cost_usd'] ?? 0),
            '_tokens' => [
                'in' => (int)($result['input_tokens'] ?? 0),
                'out' => (int)($result['output_tokens'] ?? 0),
            ],
        ];
    }
}
