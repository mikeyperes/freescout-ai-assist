<?php

namespace Modules\HexawebAIAssist\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AIAssistController extends Controller
{
    // ─── AI Assist Settings ──────────────────────────────────────────

    public function settings()
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $claudeKeySet = (bool)\Option::get('claude_assist.api_key_encrypted', '');
        $gptKeySet    = (bool)\Option::get('gpt_assist.api_key_encrypted', '');

        return view('hexawebaiassist::settings', [
            'format_instructions' => \Option::get('ai_assist.format_instructions', ''),
            'default_provider'    => \Option::get('ai_assist.default_provider', 'claude'),
            'claude_key_set'      => $claudeKeySet,
            'gpt_key_set'         => $gptKeySet,
        ]);
    }

    public function settingsSave(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        \Option::set('ai_assist.format_instructions', $request->input('format_instructions', ''));
        $provider = in_array($request->input('default_provider'), ['claude', 'gpt'])
            ? $request->input('default_provider') : 'claude';
        \Option::set('ai_assist.default_provider', $provider);
        \Session::flash('flash_success_floating', 'AI Assist settings saved.');
        return redirect()->route('hexaweb.ai.settings');
    }

    // ─── Templates Manager ──────────────────────────────────────────

    public function templates()
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $templates = \DB::table('ai_assist_templates')
            ->orderBy('is_builtin', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('hexawebaiassist::templates_manager', compact('templates'));
    }

    public function templateSave(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $name            = trim($request->input('name') ?? '');
        $prompt          = trim($request->input('prompt') ?? '');
        $desc            = trim($request->input('description') ?? '');
        $instructions    = trim($request->input('instructions') ?? '');
        $subjectTemplate = trim($request->input('subject_template') ?? '');
        $scope           = in_array($request->input('scope'), ['all', 'admin']) ? $request->input('scope') : 'all';
        $id              = (int)$request->input('id', 0);

        if (!$name || !$prompt) {
            \Session::flash('flash_error_floating', 'Name and prompt are required.');
            return redirect()->route('hexaweb.ai.templates');
        }

        $data = [
            'name'             => $name,
            'description'      => $desc ?: null,
            'prompt'           => $prompt,
            'instructions'     => $instructions ?: null,
            'subject_template' => $subjectTemplate ?: null,
            'provider'         => 'any',
            'scope'            => $scope,
            'updated_at'       => now(),
        ];

        if ($id) {
            $tpl = \DB::table('ai_assist_templates')->where('id', $id)->first();
            if (!$tpl || $tpl->is_builtin) {
                if ($request->ajax()) {
                    return response()->json(['status' => 'error', 'msg' => 'Cannot edit built-in templates.']);
                }
                \Session::flash('flash_error_floating', 'Cannot edit built-in templates.');
                return redirect()->route('hexaweb.ai.templates');
            }
            \DB::table('ai_assist_templates')->where('id', $id)->update($data);
            if ($request->ajax()) {
                return response()->json(['status' => 'success']);
            }
            \Session::flash('flash_success_floating', 'Template updated.');
        } else {
            $data['is_builtin'] = 0;
            $data['sort_order'] = 99;
            $data['created_by'] = $user->id;
            $data['created_at'] = now();
            \DB::table('ai_assist_templates')->insert($data);
            if ($request->ajax()) {
                return response()->json(['status' => 'success']);
            }
            \Session::flash('flash_success_floating', 'Template created.');
        }

        return redirect()->route('hexaweb.ai.templates');
    }

    public function templateDelete(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $id  = (int)$request->input('id', 0);
        $tpl = \DB::table('ai_assist_templates')->where('id', $id)->first();

        if (!$tpl || $tpl->is_builtin) {
            \Session::flash('flash_error_floating', 'Cannot delete built-in templates.');
            return redirect()->route('hexaweb.ai.templates');
        }

        \DB::table('ai_assist_templates')->where('id', $id)->delete();
        \Session::flash('flash_success_floating', 'Template deleted.');
        return redirect()->route('hexaweb.ai.templates');
    }

    // ─── Logs ────────────────────────────────────────────────────────

    public function logs(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $query = \DB::table('ai_request_logs')->orderBy('id', 'desc');

        if ($request->input('provider')) {
            $query->where('provider', $request->input('provider'));
        }
        if ($request->input('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->input('action')) {
            $query->where('action', $request->input('action'));
        }

        $logs = $query->limit(200)->get();

        return view('hexawebaiassist::logs', compact('logs'));
    }

    public function logsClear(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        \DB::table('ai_request_logs')->truncate();
        \Session::flash('flash_success_floating', 'AI request logs cleared.');
        return redirect()->route('hexaweb.ai.logs');
    }

    // ─── AI Actions ─────────────────────────────────────────────────

    public function compose(Request $request)
    {
        $prompt = trim($request->input('prompt', ''));
        if (!$prompt) {
            return response()->json(['status' => 'error', 'msg' => 'Please enter instructions.']);
        }

        $provider = $request->input('provider', 'claude');
        [$apiKey, $model, $maxTokens, $systemPrompt] = $this->getProviderConfig($provider, $request);

        if (!$apiKey) {
            return response()->json(['status' => 'error', 'msg' => 'API key not configured. Go to ' . ucfirst($provider) . ' settings.']);
        }

        $sections    = [];
        $sections[]  = "=== TASK ===\nWrite a customer support email reply.\n" . trim($prompt ?? '');
        $bodyContent = trim(strip_tags((string) $request->input('email_body', '')));
        if ($bodyContent) {
            $sections[] = "=== CURRENT EMAIL DRAFT ===\n" . $bodyContent;
        }
        $contextMode = $request->input('context_mode', 'off');
        if ($contextMode === 'threads' && $request->input('conversation_id')) {
            $ctx = $this->buildContext((int)$request->input('conversation_id'));
            if ($ctx) $sections[] = "=== CONVERSATION CONTEXT ===\n" . $ctx;
        } elseif ($contextMode === 'body_only' && $bodyContent) {
            // body already included above
        }
        $fullPrompt = $this->appendFormatInstructions(implode("\n\n", $sections));

        $result  = $this->callAI($provider, $fullPrompt, $model, $apiKey, $maxTokens, $systemPrompt);
        $parsed  = $this->parseStructuredResponse($result['text'] ?? '');
        $this->writeLog($provider, 'compose', $model, $request, $result);
        $meta    = $this->buildResponseMeta($result);

        if (!empty($result['success'])) {
            return response()->json(array_merge(['status' => 'success', 'text' => $parsed['email'], '_email' => $parsed['email'], '_commentary' => $parsed['commentary'], '_subject' => $parsed['subject'], '_to' => $parsed['to']], $meta));
        }
        return response()->json(array_merge(['status' => 'error', 'msg' => $result['error'] ?? 'AI request failed.'], $meta));
    }

    public function template(Request $request)
    {
        $templateId = (int)$request->input('template_id', 0);
        $tpl = \DB::table('ai_assist_templates')->where('id', $templateId)->first();
        if (!$tpl) {
            return response()->json(['status' => 'error', 'msg' => 'Template not found.']);
        }

        $provider = $request->input('provider', 'claude');
        [$apiKey, $model, $maxTokens, $systemPrompt] = $this->getProviderConfig($provider, $request);

        if (!$apiKey) {
            return response()->json(['status' => 'error', 'msg' => 'API key not configured for ' . ucfirst($provider) . '.']);
        }

        $sections        = [];
        $tplInstructions = trim($tpl->instructions ?? '');
        $extra           = trim($request->input('extra') ?? '');

        $subjectTemplate = trim($tpl->subject_template ?? '');

        $sections[] = "=== TASK ===\nWrite a customer support email reply." . ($tpl->prompt ? "\n" . $tpl->prompt : '');
        if ($tplInstructions)  $sections[] = "=== TEMPLATE BASELINE INSTRUCTIONS (lower precedence) ===\n" . $tplInstructions;
        if ($extra)            $sections[] = "=== EMAIL-SPECIFIC OVERRIDE (higher precedence) ===\n" . $extra;

        $bodyContent = trim(strip_tags((string) $request->input('email_body', '')));
        if ($bodyContent) $sections[] = "=== CURRENT EMAIL DRAFT ===\n" . $bodyContent;

        if ($subjectTemplate) $sections[] = "=== SUBJECT TEMPLATE ===\nResolve all {shortcodes} in this subject using context: " . $subjectTemplate;

        $contextMode = $request->input('context_mode', 'off');
        if ($contextMode === 'threads' && $request->input('conversation_id')) {
            $ctx = $this->buildContext((int)$request->input('conversation_id'));
            if ($ctx) $sections[] = "=== CONVERSATION CONTEXT ===\n" . $ctx;
        }

        $prompt = $this->appendFormatInstructions(implode("\n\n", $sections));

        $result  = $this->callAI($provider, $prompt, $model, $apiKey, $maxTokens, $systemPrompt);
        $parsed  = $this->parseStructuredResponse($result['text'] ?? '');
        $this->writeLog($provider, 'template', $model, $request, $result);
        $meta    = $this->buildResponseMeta($result);

        if (!empty($result['success'])) {
            return response()->json(array_merge(['status' => 'success', 'text' => $parsed['email'], '_email' => $parsed['email'], '_commentary' => $parsed['commentary'], '_subject' => $parsed['subject'], '_to' => $parsed['to']], $meta));
        }
        return response()->json(array_merge(['status' => 'error', 'msg' => $result['error'] ?? 'AI request failed.'], $meta));
    }

    public function polish(Request $request)
    {
        $text = trim($request->input('text') ?? '');
        if (!$text) {
            return response()->json(['status' => 'error', 'msg' => 'Reply body is empty — nothing to polish.']);
        }

        $provider = $request->input('provider', 'claude');
        [$apiKey, $model, $maxTokens, $systemPrompt] = $this->getProviderConfig($provider, $request);

        if (!$apiKey) {
            return response()->json(['status' => 'error', 'msg' => 'API key not configured for ' . ucfirst($provider) . '.']);
        }

        $prompt = "Polish and improve the grammar, tone, and clarity of the following customer support email reply. "
                . "Preserve the original meaning and intent. Keep the same approximate length. "
                . "Return only the improved text — no commentary, no explanation, no quotes:\n\n"
                . $text;

        $result  = $this->callAI($provider, $prompt, $model, $apiKey, $maxTokens, $systemPrompt);
        $parsed  = $this->parseStructuredResponse($result['text'] ?? '');
        $this->writeLog($provider, 'polish', $model, $request, $result);
        $meta    = $this->buildResponseMeta($result);

        if (!empty($result['success'])) {
            return response()->json(array_merge(['status' => 'success', 'text' => $parsed['email'], '_email' => $parsed['email'], '_commentary' => $parsed['commentary']], $meta));
        }
        return response()->json(array_merge(['status' => 'error', 'msg' => $result['error'] ?? 'AI request failed.'], $meta));
    }

    public function previewPrompt(Request $request)
    {
        $action = $request->input('action', 'compose');
        $prompt = '';

        if ($action === 'template') {
            $templateId = (int)$request->input('template_id', 0);
            $tpl = \DB::table('ai_assist_templates')->where('id', $templateId)->first();
            if (!$tpl) {
                return response()->json(['status' => 'error', 'msg' => 'Template not found.']);
            }
            $sections        = [];
            $tplInstructions = trim($tpl->instructions ?? '');
            $extra           = trim($request->input('extra') ?? '');
            if ($tpl->prompt)     $sections[] = "=== TEMPLATE TASK ===\n" . $tpl->prompt;
            if ($tplInstructions) $sections[] = "=== TEMPLATE BASELINE INSTRUCTIONS (lower precedence) ===\n" . $tplInstructions;
            if ($extra)           $sections[] = "=== EMAIL-SPECIFIC INSTRUCTIONS — OVERRIDE (higher precedence) ===\n" . $extra;
            $prompt = implode("\n\n", $sections);
        } else {
            $prompt = trim($request->input('prompt', ''));
            if (!$prompt) {
                return response()->json(['status' => 'error', 'msg' => 'No instructions entered yet.']);
            }
        }

        $hasContext  = false;
        $contextMode = $request->input('context_mode', 'off');
        if ($contextMode === 'threads' && $request->input('conversation_id')) {
            $ctx = $this->buildContext((int)$request->input('conversation_id'));
            if ($ctx) {
                $hasContext = true;
                $prompt = $prompt . "\n\n" . $ctx;
            }
        } elseif ($contextMode === 'body_only') {
            $bodyContent = trim(strip_tags((string) $request->input('email_body', '')));
            if ($bodyContent) {
                $hasContext = true;
                $draftCtx   = "--- Current email draft ---\n" . $bodyContent . "\n--- End draft ---\n\n";
                if ($action === 'compose') {
                    $prompt = $draftCtx . "Instructions: " . $prompt;
                } else {
                    $prompt = $draftCtx . $prompt;
                }
            }
        }

        $formatInstructions = trim(\Option::get('ai_assist.format_instructions', '') ?? '');
        $prompt = $this->appendFormatInstructions($prompt);

        return response()->json([
            'status'                   => 'success',
            'prompt'                   => $prompt,
            'has_context'              => $hasContext,
            'has_format_instructions'  => !empty($formatInstructions),
        ]);
    }

    // ─── Structured output helpers ───────────────────────────────────

    private const RESPONSE_FORMAT = <<<'EOT'
Return your response using the following XML tags:

<email>Your complete email reply.</email>

<subject>Resolved subject line — only include if a SUBJECT TEMPLATE section was provided. Replace all {shortcodes} with real values inferred from the conversation context or customer data.</subject>

<to>Recipient email address — only include if you can confidently identify one from the conversation context or customer data. Must be a valid email address.</to>

<commentary>Optional. Brief reasoning or notes. Place before <email> if used.</commentary>
EOT;

    private function appendFormatInstructions(string $prompt): string
    {
        $sections = [$prompt];
        $rules = trim(\Option::get('ai_assist.format_instructions', '') ?? '');
        if ($rules) {
            $sections[] = "=== FORMAT RULES ===\n" . $rules;
        }
        $sections[] = "=== RESPONSE FORMAT ===\n" . self::RESPONSE_FORMAT;
        return implode("\n\n", $sections);
    }

    private function parseStructuredResponse(string $text): array
    {
        $email      = $text;
        $commentary = '';
        $subject    = '';
        $to         = '';

        if (preg_match('/<email>([\s\S]*?)<\/email>/i', $text, $m)) {
            $email = trim($m[1]);
        } elseif (preg_match('/<email>([\s\S]+)/i', $text, $m)) {
            $email = trim(preg_replace('/<\/email>.*/i', '', $m[1]));
        }

        if (preg_match('/<commentary>([\s\S]*?)<\/commentary>/i', $text, $m)) {
            $commentary = trim($m[1]);
        }

        if (preg_match('/<subject>([\s\S]*?)<\/subject>/i', $text, $m)) {
            $subject = trim($m[1]);
        }

        if (preg_match('/<to>([\s\S]*?)<\/to>/i', $text, $m)) {
            $candidate = trim($m[1]);
            // Only keep if it looks like a valid email address
            if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                $to = $candidate;
            }
        }

        return ['email' => $email, 'commentary' => $commentary, 'subject' => $subject, 'to' => $to];
    }

    private function buildResponseMeta(array $result): array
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

    // ─── Helpers ────────────────────────────────────────────────────

    private function getProviderConfig(string $provider, Request $request): array
    {
        if ($provider === 'claude') {
            return [
                $this->getApiKey('claude_assist.api_key_encrypted'),
                $request->input('model') ?: (\Option::get('claude_assist.model') ?: 'claude-sonnet-4-6'),
                (int)(\Option::get('claude_assist.max_tokens') ?: 1024),
                \Option::get('claude_assist.system_prompt', '') ?? '',
            ];
        }
        return [
            $this->getApiKey('gpt_assist.api_key_encrypted'),
            $request->input('model') ?: (\Option::get('gpt_assist.model') ?: 'gpt-4o'),
            (int)(\Option::get('gpt_assist.max_tokens') ?: 1024),
            \Option::get('gpt_assist.system_prompt', '') ?? '',
        ];
    }

    private function getApiKey(string $optionKey): ?string
    {
        $encrypted = \Option::get($optionKey, '');
        if (!$encrypted) {
            return null;
        }
        try {
            $key = \Crypt::decryptString($encrypted);
            return $key ?: null;
        } catch (\Exception $e) {
            return null;
        }
    }

    // Pricing per million tokens [input, output] in USD
    private static $PRICING = [
        // Claude
        'claude-opus-4-6'            => [15.00, 75.00],
        'claude-sonnet-4-6'          => [3.00,  15.00],
        'claude-haiku-4-5-20251001'  => [0.80,  4.00],
        'claude-3-7-sonnet-20250219' => [3.00,  15.00],
        'claude-3-5-sonnet-20241022' => [3.00,  15.00],
        'claude-3-5-haiku-20241022'  => [0.80,  4.00],
        'claude-3-opus-20240229'     => [15.00, 75.00],
        // GPT
        'gpt-4o'        => [2.50,  10.00],
        'gpt-4o-mini'   => [0.15,  0.60],
        'gpt-4-turbo'   => [10.00, 30.00],
        'gpt-4'         => [30.00, 60.00],
        'gpt-3.5-turbo' => [0.50,  1.50],
    ];

    private function calcCost(string $model, int $inputTokens, int $outputTokens): float
    {
        $rates = self::$PRICING[$model] ?? [3.00, 15.00];
        return round(($inputTokens * $rates[0] + $outputTokens * $rates[1]) / 1_000_000, 6);
    }

    private function callAI(string $provider, string $prompt, string $model, string $apiKey, int $maxTokens, string $systemPrompt): array
    {
        return $provider === 'claude'
            ? $this->callClaude($prompt, $model, $apiKey, $maxTokens, $systemPrompt)
            : $this->callGpt($prompt, $model, $apiKey, $maxTokens, $systemPrompt);
    }

    private function callClaude(string $prompt, string $model, string $apiKey, int $maxTokens, string $systemPrompt): array
    {
        $payload = [
            'model'      => $model,
            'max_tokens' => $maxTokens,
            'messages'   => [['role' => 'user', 'content' => $prompt]],
        ];
        if ($systemPrompt) {
            $payload['system'] = $systemPrompt;
        }

        $payloadJson = json_encode($payload, JSON_PRETTY_PRINT);

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nx-api-key: {$apiKey}\r\nanthropic-version: 2023-06-01",
                'content'       => json_encode($payload),
                'timeout'       => 30,
                'ignore_errors' => true,
            ],
        ]);

        $apiUrl   = 'https://api.anthropic.com/v1/messages';
        $start    = microtime(true);
        $raw      = @file_get_contents($apiUrl, false, $ctx);
        $duration = (int)((microtime(true) - $start) * 1000);

        if ($raw === false) {
            return ['success' => false, 'error' => 'Failed to connect to Anthropic API (file_get_contents returned false).', 'raw' => '', 'api_url' => $apiUrl, 'request_json' => $payloadJson, 'duration_ms' => $duration, 'input_tokens' => 0, 'output_tokens' => 0, 'cost_usd' => 0];
        }

        $data        = json_decode($raw, true);
        $inputTok    = (int)($data['usage']['input_tokens']  ?? 0);
        $outputTok   = (int)($data['usage']['output_tokens'] ?? 0);
        $cost        = $this->calcCost($model, $inputTok, $outputTok);

        if (!empty($data['content'][0]['text'])) {
            return ['success' => true, 'text' => trim($data['content'][0]['text']), 'raw' => $raw, 'api_url' => $apiUrl, 'request_json' => $payloadJson, 'duration_ms' => $duration, 'input_tokens' => $inputTok, 'output_tokens' => $outputTok, 'cost_usd' => $cost];
        }

        $errMsg = 'Anthropic error: ' . ($data['error']['message'] ?? $raw);
        return ['success' => false, 'error' => $errMsg, 'raw' => $raw, 'api_url' => $apiUrl, 'request_json' => $payloadJson, 'duration_ms' => $duration, 'input_tokens' => $inputTok, 'output_tokens' => $outputTok, 'cost_usd' => $cost];
    }

    private function callGpt(string $prompt, string $model, string $apiKey, int $maxTokens, string $systemPrompt): array
    {
        $messages = [];
        if ($systemPrompt) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $payload     = ['model' => $model, 'max_tokens' => $maxTokens, 'messages' => $messages];
        $payloadJson = json_encode($payload, JSON_PRETTY_PRINT);

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nAuthorization: Bearer {$apiKey}",
                'content'       => json_encode($payload),
                'timeout'       => 30,
                'ignore_errors' => true,
            ],
        ]);

        $apiUrl   = 'https://api.openai.com/v1/chat/completions';
        $start    = microtime(true);
        $raw      = @file_get_contents($apiUrl, false, $ctx);
        $duration = (int)((microtime(true) - $start) * 1000);

        if ($raw === false) {
            return ['success' => false, 'error' => 'Failed to connect to OpenAI API (file_get_contents returned false).', 'raw' => '', 'api_url' => $apiUrl, 'request_json' => $payloadJson, 'duration_ms' => $duration, 'input_tokens' => 0, 'output_tokens' => 0, 'cost_usd' => 0];
        }

        $data      = json_decode($raw, true);
        $inputTok  = (int)($data['usage']['prompt_tokens']     ?? 0);
        $outputTok = (int)($data['usage']['completion_tokens'] ?? 0);
        $cost      = $this->calcCost($model, $inputTok, $outputTok);

        if (!empty($data['choices'][0]['message']['content'])) {
            return ['success' => true, 'text' => trim($data['choices'][0]['message']['content']), 'raw' => $raw, 'api_url' => $apiUrl, 'request_json' => $payloadJson, 'duration_ms' => $duration, 'input_tokens' => $inputTok, 'output_tokens' => $outputTok, 'cost_usd' => $cost];
        }

        $errMsg = 'OpenAI error: ' . ($data['error']['message'] ?? $raw);
        return ['success' => false, 'error' => $errMsg, 'raw' => $raw, 'api_url' => $apiUrl, 'request_json' => $payloadJson, 'duration_ms' => $duration, 'input_tokens' => $inputTok, 'output_tokens' => $outputTok, 'cost_usd' => $cost];
    }

    private function buildContext(int $conversationId): string
    {
        try {
            $threads = \DB::table('threads')
                ->where('conversation_id', $conversationId)
                ->whereIn('type', [1, 2])
                ->orderBy('id', 'desc')
                ->limit(10)
                ->get();

            if ($threads->isEmpty()) {
                return '';
            }

            $parts = [];
            foreach ($threads->reverse() as $thread) {
                $role = $thread->type == 1 ? 'Customer' : 'Agent';
                $body = substr(trim(strip_tags($thread->body ?? '')), 0, 2000);
                if ($body) {
                    $parts[] = $role . ': ' . $body;
                }
            }

            if (empty($parts)) {
                return '';
            }

            return "--- Conversation context ---\n" . implode("\n\n", $parts) . "\n--- End context ---\n\n";
        } catch (\Exception $e) {
            return '';
        }
    }

    private function writeLog(string $provider, string $action, string $model, Request $request, array $result): void
    {
        try {
            $user = auth()->user();
            \DB::table('ai_request_logs')->insert([
                'user_id'         => $user ? $user->id : null,
                'user_email'      => $user ? $user->email : null,
                'provider'        => $provider,
                'model'           => $model,
                'action'          => $action,
                'conversation_id' => $request->input('conversation_id') ?: null,
                'page_url'        => $request->input('page_url', $request->header('Referer', '')),
                'client_ip'       => $request->ip(),
                'api_url'         => $result['api_url'] ?? '',
                'request_json'    => $result['request_json'] ?? '',
                'response_json'   => $result['raw'] ?? '',
                'status'          => $result['success'] ? 'success' : 'error',
                'error_message'   => $result['success'] ? null : ($result['error'] ?? ''),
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
