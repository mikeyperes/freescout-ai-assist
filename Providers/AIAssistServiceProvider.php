<?php

namespace Modules\HexawebAIAssist\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AIAssistServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'hexawebaiassist');

        $this->registerMigration();
        $this->registerHooks();
        $this->registerHooksJs();
    }

    public function register()
    {
        //
    }

    private function registerMigration()
    {
        try {
            if (!Schema::hasTable('ai_assist_templates')) {
                Schema::create('ai_assist_templates', function ($table) {
                    $table->increments('id');
                    $table->string('provider', 20)->default('any');
                    $table->string('name', 255);
                    $table->string('description', 500)->nullable();
                    $table->text('prompt');
                    $table->tinyInteger('is_builtin')->default(0);
                    $table->integer('sort_order')->default(0);
                    $table->unsignedInteger('created_by')->nullable();
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                });
            }

            // Seed built-in templates if none exist with provider='any'
            $anyCount = \DB::table('ai_assist_templates')
                ->where('provider', 'any')
                ->where('is_builtin', 1)
                ->count();

            if ($anyCount === 0) {
                $now = now();
                \DB::table('ai_assist_templates')->insert([
                    ['provider' => 'any', 'name' => 'Professional Follow-Up',    'description' => 'A concise, friendly follow-up addressing the customer concern.',        'prompt' => 'Write a professional follow-up email response to the customer. Be concise, friendly, and helpful. Address their concern directly.',                                    'is_builtin' => 1, 'sort_order' => 1, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                    ['provider' => 'any', 'name' => 'Apology & Resolution',      'description' => 'Sincere apology with clear resolution or next steps.',                   'prompt' => 'Write a sincere apology email to the customer acknowledging their issue and providing a clear resolution or next steps.',                                         'is_builtin' => 1, 'sort_order' => 2, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                    ['provider' => 'any', 'name' => 'Request More Information',  'description' => 'Politely ask for details needed to resolve the issue.',                   'prompt' => 'Write a polite email asking the customer for more information needed to resolve their issue. Be specific about what is needed.',                                 'is_builtin' => 1, 'sort_order' => 3, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                    ['provider' => 'any', 'name' => 'Closing / Thank You',       'description' => 'Professional closing confirming issue has been resolved.',                'prompt' => 'Write a professional closing email thanking the customer for their patience and confirming their issue has been resolved.',                                        'is_builtin' => 1, 'sort_order' => 4, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                    ['provider' => 'any', 'name' => 'Escalation Notice',         'description' => 'Inform customer of escalation with response time expectations.',          'prompt' => 'Write an email informing the customer their issue is being escalated to a specialist. Set expectations for response time.',                                       'is_builtin' => 1, 'sort_order' => 5, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                ]);
            }
            // ai_request_logs table
            if (!Schema::hasTable('ai_request_logs')) {
                Schema::create('ai_request_logs', function ($table) {
                    $table->increments('id');
                    $table->unsignedInteger('user_id')->nullable();
                    $table->string('user_email', 255)->nullable();
                    $table->string('provider', 20)->nullable();
                    $table->string('model', 100)->nullable();
                    $table->string('action', 50)->nullable();
                    $table->unsignedInteger('conversation_id')->nullable();
                    $table->string('page_url', 1000)->nullable();
                    $table->string('client_ip', 45)->nullable();
                    $table->string('api_url', 255)->nullable();
                    $table->longText('request_json')->nullable();
                    $table->longText('response_json')->nullable();
                    $table->string('status', 20)->nullable();
                    $table->text('error_message')->nullable();
                    $table->unsignedInteger('duration_ms')->nullable();
                    $table->unsignedInteger('input_tokens')->default(0);
                    $table->unsignedInteger('output_tokens')->default(0);
                    $table->decimal('cost_usd', 10, 6)->default(0);
                    $table->timestamp('created_at')->nullable();
                });
            } else {
                // Add cost columns to existing table if missing
                if (!Schema::hasColumn('ai_request_logs', 'input_tokens')) {
                    Schema::table('ai_request_logs', function ($table) {
                        $table->unsignedInteger('input_tokens')->default(0)->after('duration_ms');
                        $table->unsignedInteger('output_tokens')->default(0)->after('input_tokens');
                        $table->decimal('cost_usd', 10, 6)->default(0)->after('output_tokens');
                    });
                }
            }

            // Add scope column to templates if missing
            if (Schema::hasTable('ai_assist_templates') && !Schema::hasColumn('ai_assist_templates', 'scope')) {
                Schema::table('ai_assist_templates', function ($table) {
                    $table->string('scope', 20)->default('all')->after('provider');
                });
            }
            // Add instructions column to templates if missing
            if (Schema::hasTable('ai_assist_templates') && !Schema::hasColumn('ai_assist_templates', 'instructions')) {
                Schema::table('ai_assist_templates', function ($table) {
                    $table->text('instructions')->nullable()->after('prompt');
                });
            }
            // Add subject_template column to templates if missing
            if (Schema::hasTable('ai_assist_templates') && !Schema::hasColumn('ai_assist_templates', 'subject_template')) {
                Schema::table('ai_assist_templates', function ($table) {
                    $table->string('subject_template', 500)->nullable()->after('instructions');
                });
            }
        } catch (\Exception $e) {
            // Silently fail during migrations
        }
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

    private function registerHooks()
    {
        // ── AI logs panel inside conversation thread ──────────────────
        \Eventy::addAction('conversation.after_threads', function ($conversation) {
            $user = auth()->user();
            if (!$user || !$user->isAdmin()) {
                return;
            }

            try {
                $logs = \DB::table('ai_request_logs')
                    ->where('conversation_id', $conversation->id)
                    ->orderBy('id', 'desc')
                    ->limit(50)
                    ->get();
            } catch (\Exception $e) {
                return;
            }

            if ($logs->isEmpty()) {
                return;
            }

            $est      = new \DateTimeZone('America/New_York');
            $logsUrl  = url('/hexaweb/ai/logs');
            $hasError = $logs->contains('status', 'error');

            // Total cost for this conversation
            $totalCost = $logs->sum('cost_usd');

            // GPT cached balance
            $gptBalanceHtml = '';
            try {
                $gptCached = \Option::get('gpt_assist.balance_cache', null);
                if ($gptCached) {
                    $gb = json_decode($gptCached, true);
                    if (isset($gb['available'])) {
                        $gbDate = isset($gb['fetched_at']) ? date('M j, g:ia', strtotime($gb['fetched_at'])) : '?';
                        $gptBalanceHtml = '<span style="font-size:11px;color:#10a37f;margin-right:8px;" title="GPT credit balance as of ' . htmlspecialchars($gbDate) . '">'
                            . '<span style="background:#10a37f;color:#fff;padding:1px 4px;border-radius:2px;font-size:10px;font-weight:700;">GPT</span>'
                            . ' $' . htmlspecialchars($gb['available']) . ' avail'
                            . ' <span style="color:#aaa;font-size:10px;">(' . htmlspecialchars($gbDate) . ')</span>'
                            . '</span>';
                    }
                }
            } catch (\Exception $e) {}

            // Claude manual balance
            $claudeBalanceHtml = '';
            try {
                $claudeBalance = \Option::get('claude_assist.manual_balance', null);
                if ($claudeBalance) {
                    $claudeBalDate = \Option::get('claude_assist.manual_balance_date', null);
                    $claudeBalDateStr = $claudeBalDate ? date('M j, g:ia', strtotime($claudeBalDate)) : null;
                    $claudeBalanceHtml = '<a href="' . url('/hexaweb/claude-assist/settings') . '" style="font-size:11px;color:#8e59c3;text-decoration:none;white-space:nowrap;" title="' . ($claudeBalDateStr ? 'Last updated ' . htmlspecialchars($claudeBalDateStr) : 'Update in Claude settings') . '">'
                        . '<span style="background:#8e59c3;color:#fff;padding:1px 4px;border-radius:2px;font-size:10px;font-weight:700;">Claude</span>'
                        . ' $' . htmlspecialchars($claudeBalance) . ' avail'
                        . ($claudeBalDateStr ? ' <span style="color:#aaa;font-size:10px;">(' . htmlspecialchars($claudeBalDateStr) . ')</span>' : '')
                        . '</a>';
                } else {
                    $claudeBalanceHtml = '<a href="' . url('/hexaweb/claude-assist/settings') . '" style="font-size:11px;color:#8e59c3;text-decoration:none;white-space:nowrap;" title="Set Claude balance in settings">'
                        . '<span style="background:#8e59c3;color:#fff;padding:1px 4px;border-radius:2px;font-size:10px;font-weight:700;">Claude</span>'
                        . ' Balance <i class="glyphicon glyphicon-new-window" style="font-size:9px;"></i>'
                        . '</a>';
                }
            } catch (\Exception $e) {}

            ?>
<div id="hbt-conv-logs" style="margin:16px 0;border:1px solid <?php echo $hasError ? '#e74c3c' : '#d0bfee'; ?>;border-radius:6px;background:#fff;overflow:hidden;">
  <div id="hbt-conv-logs-header"
       style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;cursor:pointer;background:<?php echo $hasError ? '#fff5f5' : '#faf7ff'; ?>;border-radius:6px;"
       onclick="(function(){var b=document.getElementById('hbt-conv-logs-body');var i=document.getElementById('hbt-conv-logs-chevron');var v=b.style.display==='none';b.style.display=v?'block':'none';i.style.transform=v?'rotate(180deg)':'rotate(0deg)';})()">
    <span style="font-size:12px;font-weight:700;color:<?php echo $hasError ? '#e74c3c' : '#8e59c3'; ?>;text-transform:uppercase;letter-spacing:.6px;">
      <?php echo $hasError ? '⚠ ' : ''; ?>AI Requests
      <span style="font-weight:400;color:#aaa;margin-left:6px;"><?php echo count($logs); ?> request<?php echo count($logs) === 1 ? '' : 's'; ?></span>
      <?php if ($totalCost > 0): ?>
      <span style="font-weight:400;color:#888;font-size:11px;margin-left:10px;text-transform:none;letter-spacing:0;">
        Session cost: <span style="color:#555;font-weight:600;">$<?php echo number_format($totalCost, 5); ?></span>
      </span>
      <?php endif; ?>
    </span>
    <div style="display:flex;align-items:center;gap:10px;" onclick="event.stopPropagation();">
      <?php echo $gptBalanceHtml; ?>
      <?php echo $claudeBalanceHtml; ?>
      <a href="<?php echo $logsUrl; ?>" target="_blank" style="font-size:11px;color:#aaa;">
        View All <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <i id="hbt-conv-logs-chevron" class="glyphicon glyphicon-chevron-up" style="color:#aaa;font-size:11px;transition:transform .2s;"></i>
    </div>
  </div>

  <div id="hbt-conv-logs-body" style="border-top:1px solid #eee;">
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
      <thead>
        <tr style="background:#f9f9f9;border-bottom:1px solid #eee;">
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;white-space:nowrap;">Time (EST)</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;white-space:nowrap;">User</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;">Provider</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;">Action</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;white-space:nowrap;">Model</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;">Status</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;white-space:nowrap;">Duration</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:left;">Cost</th>
          <th style="padding:6px 8px;font-weight:600;color:#888;text-align:center;">Details</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
        <?php
            $isErr = $log->status === 'error';
            $dt    = $log->created_at
                ? (new \DateTime($log->created_at, new \DateTimeZone('UTC')))->setTimezone($est)->format('M j, Y g:ia T')
                : '—';
            $rowBg = $isErr ? '#fff5f5' : '#fff';
            $clipId = 'hbt-clog-clip-' . $log->id;
            $detId  = 'hbt-clog-det-'  . $log->id;

            $clipText = "=== AI Request Log #{$log->id} ===\n"
                . "Time (EST):   {$dt}\n"
                . "User:         {$log->user_email} (ID: {$log->user_id})\n"
                . "Provider:     {$log->provider}\n"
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
        ?>
        <tr style="background:<?php echo $rowBg; ?>;border-bottom:1px solid #f0f0f0;">
          <td style="padding:7px 10px;white-space:nowrap;<?php echo $isErr ? 'color:#a94442;font-weight:600;' : 'color:#555;'; ?>"><?php echo htmlspecialchars($dt); ?></td>
          <td style="padding:7px 10px;color:#666;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($log->user_email ?? ''); ?>"><?php echo htmlspecialchars($log->user_email ?? '—'); ?></td>
          <td style="padding:7px 10px;">
            <?php if ($log->provider === 'claude'): ?>
              <span style="background:#8e59c3;color:#fff;font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">Claude</span>
            <?php elseif ($log->provider === 'gpt'): ?>
              <span style="background:#10a37f;color:#fff;font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">GPT</span>
            <?php else: echo htmlspecialchars($log->provider ?? '—'); endif; ?>
          </td>
          <td style="padding:7px 10px;color:#555;"><?php echo htmlspecialchars($log->action ?? '—'); ?></td>
          <td style="padding:7px 10px;color:#888;font-size:11px;"><?php echo htmlspecialchars($log->model ?? '—'); ?></td>
          <td style="padding:7px 10px;">
            <?php if ($isErr): ?>
              <span style="background:#e74c3c;color:#fff;font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">error</span>
            <?php else: ?>
              <span style="background:#27ae60;color:#fff;font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">ok</span>
            <?php endif; ?>
          </td>
          <td style="padding:7px 10px;color:<?php echo ($log->duration_ms ?? 0) > 10000 ? '#e67e22' : '#888'; ?>;white-space:nowrap;"><?php echo $log->duration_ms ? number_format($log->duration_ms) . 'ms' : '—'; ?></td>
          <td style="padding:7px 10px;color:#555;white-space:nowrap;font-family:monospace;font-size:11px;"><?php
            $costVal = isset($log->cost_usd) ? (float)$log->cost_usd : 0;
            echo $costVal > 0 ? '$' . number_format($costVal, 5) : '—';
            if ($costVal > 0 && isset($log->input_tokens, $log->output_tokens) && ($log->input_tokens || $log->output_tokens)):
          ?><br><span style="color:#aaa;font-size:10px;"><?php echo number_format($log->input_tokens); ?>↑ <?php echo number_format($log->output_tokens); ?>↓</span><?php endif; ?></td>
          <td style="padding:7px 10px;text-align:center;white-space:nowrap;">
            <button class="btn btn-xs btn-default"
              onclick="(function(){var d=document.getElementById('<?php echo $detId; ?>');var visible=d.style.display!=='none';d.style.display=visible?'none':'table-row';this.querySelector('i').className=visible?'glyphicon glyphicon-expand':'glyphicon glyphicon-collapse-up';}).call(this)"
              title="Expand">
              <i class="glyphicon glyphicon-expand"></i>
            </button>
            <button class="btn btn-xs btn-default" title="Copy to clipboard"
              onclick="(function(){var t=document.getElementById('<?php echo $clipId; ?>');if(!t)return;if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t.value).then(function(){showFloatingAlert('success','Copied to clipboard.');});}else{t.style.cssText='position:fixed;left:0;top:0;';t.select();try{document.execCommand('copy');showFloatingAlert('success','Copied.');}catch(e){}t.style.cssText='position:absolute;left:-9999px;';}}).call(this)">
              <i class="glyphicon glyphicon-copy"></i>
            </button>
            <textarea id="<?php echo $clipId; ?>" style="position:absolute;left:-9999px;"><?php echo htmlspecialchars($clipText); ?></textarea>
          </td>
        </tr>
        <?php if ($isErr && $log->error_message): ?>
        <tr style="background:#fff0f0;border-bottom:1px solid #f0e0e0;">
          <td colspan="9" style="padding:4px 10px 6px 28px;color:#a94442;font-size:12px;">
            <i class="glyphicon glyphicon-exclamation-sign" style="margin-right:4px;"></i>
            <strong>Error:</strong> <?php echo htmlspecialchars($log->error_message); ?>
          </td>
        </tr>
        <?php endif; ?>
        <tr id="<?php echo $detId; ?>" style="display:none;">
          <td colspan="9" style="padding:0;background:#fafafa;">
            <div style="padding:12px 14px;border-top:2px solid <?php echo $isErr ? '#e74c3c' : '#8e59c3'; ?>;">
              <div style="font-size:11px;color:#888;margin-bottom:8px;">
                <strong>IP:</strong> <?php echo htmlspecialchars($log->client_ip ?? '—'); ?> &nbsp;·&nbsp;
                <strong>API:</strong> <code style="font-size:11px;"><?php echo htmlspecialchars($log->api_url ?? '—'); ?></code> &nbsp;·&nbsp;
                <strong>Page:</strong> <span style="word-break:break-all;"><?php echo htmlspecialchars($log->page_url ?? '—'); ?></span>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                  <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#888;margin-bottom:4px;">Request Payload</div>
                  <pre style="background:#1e1e1e;color:#d4d4d4;padding:10px;border-radius:4px;font-size:11px;max-height:250px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;"><?php echo htmlspecialchars($log->request_json ?: '(empty)'); ?></pre>
                </div>
                <div>
                  <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:<?php echo $isErr ? '#e74c3c' : '#888'; ?>;margin-bottom:4px;">Response JSON <?php echo $isErr ? '⚠ ERROR' : ''; ?></div>
                  <pre style="background:#1e1e1e;color:<?php echo $isErr ? '#ff8080' : '#d4d4d4'; ?>;padding:10px;border-radius:4px;font-size:11px;max-height:250px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;"><?php echo htmlspecialchars($responseFormatted); ?></pre>
                </div>
              </div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
            <?php
        }, 20, 1);

        // ── AI Settings link in Manage menu ──────────────────────────
        \Eventy::addAction('menu.manage.append', function () {
            $user = auth()->user();
            if (!$user || !$user->isAdmin()) {
                return;
            }
            $active = request()->is('hexaweb/ai*') ? ' active' : '';
            echo '
<li class="dropdown-submenu' . $active . '">
    <a href="' . url('/hexaweb/ai/settings') . '"><i class="glyphicon glyphicon-flash" style="margin-right:4px;color:#8e59c3;"></i> AI Assist</a>
    <ul class="dropdown-menu">
        <li' . (request()->is('hexaweb/ai/settings') ? ' class="active"' : '') . '>
            <a href="' . url('/hexaweb/ai/settings') . '"><i class="glyphicon glyphicon-cog" style="margin-right:4px;color:#999;"></i> Settings</a>
        </li>
        <li' . (request()->is('hexaweb/ai/templates*') ? ' class="active"' : '') . '>
            <a href="' . url('/hexaweb/ai/templates') . '"><i class="glyphicon glyphicon-list-alt" style="margin-right:4px;color:#999;"></i> Templates</a>
        </li>
        <li' . (request()->is('hexaweb/ai/logs*') ? ' class="active"' : '') . '>
            <a href="' . url('/hexaweb/ai/logs') . '"><i class="glyphicon glyphicon-time" style="margin-right:4px;color:#999;"></i> Logs</a>
        </li>
    </ul>
</li>';
        }, 22);

        // Dropdown-submenu CSS (injected once via javascript hook to stay CSP-safe via nonce)
        \Eventy::addAction('javascript', function () {
            ?>
            if (!document.getElementById('hbt-submenu-style')) {
                var s = document.createElement('style');
                s.id = 'hbt-submenu-style';
                s.textContent = '.dropdown-submenu{position:relative!important;}'
                    + '.dropdown-submenu>.dropdown-menu{top:0;left:100%;margin-top:-6px;border-radius:4px;display:none;}'
                    + '.dropdown-submenu:hover>.dropdown-menu{display:block;}'
                    + '.dropdown-submenu>a:after{content:"\\25B6";float:right;margin-top:1px;font-size:10px;color:#aaa;}';
                document.head.appendChild(s);
            }
            <?php
        }, 19);

        // ── Unified AI panel in reply form ────────────────────────────
        \Eventy::addAction('new_conversation_form.after', function ($conversation) {
            $this->renderAIPanel($conversation);
        }, 20, 1);

        \Eventy::addAction('reply_form.after', function ($conversation) { $this->renderAIPanel($conversation); }, 20, 1);
    }

    private function renderAIPanel($conversation) {
            $claudeKey = $this->getApiKey('claude_assist.api_key_encrypted');
            $gptKey    = $this->getApiKey('gpt_assist.api_key_encrypted');

            // No keys at all — show setup notice
            if (!$claudeKey && !$gptKey) {
                echo '<div style="margin-top:10px;padding:8px 12px;background:#fff8e1;border:1px solid #ffe082;border-radius:4px;font-size:13px;color:#795548;">'
                    . '<i class="glyphicon glyphicon-info-sign"></i> AI Assist not configured. '
                    . 'Set up <a href="' . url('/hexaweb/claude-assist/settings') . '">Claude</a>'
                    . ' or <a href="' . url('/hexaweb/gpt-assist/settings') . '">GPT</a> API key to get started.'
                    . '</div>';
                return;
            }

            // Format rules configured?
            $formatConfigured = !empty(trim(\Option::get('ai_assist.format_instructions', '') ?? ''));

            // Claude model options
            $claudeModel   = \Option::get('claude_assist.model', 'claude-sonnet-4-6');
            $claudeModels  = [
                'claude-opus-4-6'            => 'Claude Opus 4.6',
                'claude-sonnet-4-6'          => 'Claude Sonnet 4.6',
                'claude-haiku-4-5-20251001'  => 'Claude Haiku 4.5',
                'claude-3-7-sonnet-20250219' => 'Claude 3.7 Sonnet',
                'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet',
                'claude-3-5-haiku-20241022'  => 'Claude 3.5 Haiku',
            ];
            $claudeOptsHtml = '';
            foreach ($claudeModels as $v => $l) {
                $claudeOptsHtml .= '<option value="' . e($v) . '"' . ($v === $claudeModel ? ' selected' : '') . '>' . e($l) . '</option>';
            }

            // GPT model options
            $gptModel   = \Option::get('gpt_assist.model', 'gpt-4o');
            $gptModels  = [
                'gpt-4o'        => 'GPT-4o',
                'gpt-4o-mini'   => 'GPT-4o Mini',
                'gpt-4-turbo'   => 'GPT-4 Turbo',
                'gpt-4'         => 'GPT-4',
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
            ];
            $gptOptsHtml = '';
            foreach ($gptModels as $v => $l) {
                $gptOptsHtml .= '<option value="' . e($v) . '"' . ($v === $gptModel ? ' selected' : '') . '>' . e($l) . '</option>';
            }

            // Template options (shared across providers)
            // Non-admins only see templates scoped to 'all'
            $isAdmin   = auth()->user() && auth()->user()->isAdmin();
            $templates = collect();
            try {
                $tplQuery = \DB::table('ai_assist_templates')
                    ->orderBy('is_builtin', 'desc')
                    ->orderBy('sort_order')
                    ->orderBy('name');
                if (!$isAdmin) {
                    $tplQuery->where(function ($q) {
                        $q->where('scope', 'all')->orWhereNull('scope');
                    });
                }
                $templates = $tplQuery->get()->unique('name');
            } catch (\Exception $e) {
            }

            $tplOptsHtml    = '<option value="">— Select template —</option>';
            $builtinGroup   = '';
            $customGroup    = '';
            foreach ($templates as $tpl) {
                $opt = '<option value="' . (int)$tpl->id . '">' . e($tpl->name) . '</option>';
                if ($tpl->is_builtin) {
                    $builtinGroup .= $opt;
                } else {
                    $customGroup .= $opt;
                }
            }
            if ($builtinGroup) {
                $tplOptsHtml .= '<optgroup label="Built-in">' . $builtinGroup . '</optgroup>';
            }
            if ($customGroup) {
                $tplOptsHtml .= '<optgroup label="Custom">' . $customGroup . '</optgroup>';
            }

            $savedDefault    = \Option::get('ai_assist.default_provider', 'claude');
            $defaultProvider = ($savedDefault === 'gpt' && $gptKey) ? 'gpt'
                             : ($claudeKey ? 'claude' : 'gpt');
            $panelBg         = ['claude' => '#fafeff', 'gpt' => '#fffef5'];

            ?>
<style>
.hbt-panel-inner{display:flex;flex-direction:column;}
.hbt-input-section,.hbt-output-section{min-width:0;}
/* Layout A: two-column */
#hbt-ai-wrap.hbt-layout-a .hbt-layout-panel .hbt-panel-inner{flex-direction:row;align-items:stretch;}
#hbt-ai-wrap.hbt-layout-a .hbt-layout-panel .hbt-input-section{width:50%;border-right:1px solid #e8e0f5;}
#hbt-ai-wrap.hbt-layout-a .hbt-layout-panel .hbt-output-section{width:50%;}
/* Layout B: result pinned to top */
#hbt-ai-wrap.hbt-layout-b .hbt-layout-panel .hbt-output-section{order:-1;border-bottom:2px solid #d4edda;}
/* Position fix: keep AI panel clear of the 280px customer sidebar.
   On conversation view pages, reply_form.after renders inside #conv-layout
   but outside #conv-layout-main, so it lacks the padding-right:280px that
   #conv-layout-main has. This padding prevents the sidebar from overlapping.
   On new-conversation pages the panel is outside #conv-layout entirely so
   the sidebar (absolutely positioned inside #conv-layout) cannot overlap. */
#conv-layout > #hbt-ai-wrap{padding-right:280px;}
@media(max-width:1100px){#conv-layout > #hbt-ai-wrap{padding-right:0;}}
</style>
<div id="hbt-ai-wrap" style="margin-top:20px;border-top:2px solid #e8e0f5;overflow:hidden;clear:both;">

  <!-- AI Assistant header -->
  <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0 6px;flex-wrap:wrap;gap:6px;">
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
      <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#8e59c3;">
        &#9889; AI Assistant
      </span>
      <!-- Provider toggle -->
      <div style="display:flex;border:1px solid #d0bfee;border-radius:4px;overflow:hidden;">
        <?php if ($claudeKey): ?>
        <button type="button" class="hbt-provider-btn" data-provider="claude"
          style="border:none;padding:3px 10px;font-size:11px;font-weight:600;cursor:pointer;background:<?php echo $defaultProvider === 'claude' ? '#8e59c3' : '#f5f0fc'; ?>;color:<?php echo $defaultProvider === 'claude' ? '#fff' : '#8e59c3'; ?>;">
          &#9889; Claude
        </button>
        <?php endif; ?>
        <?php if ($gptKey): ?>
        <button type="button" class="hbt-provider-btn" data-provider="gpt"
          style="border:none;<?php echo $claudeKey ? 'border-left:1px solid #d0bfee;' : ''; ?>padding:3px 10px;font-size:11px;font-weight:600;cursor:pointer;background:<?php echo $defaultProvider === 'gpt' ? '#10a37f' : '#f0fdf9'; ?>;color:<?php echo $defaultProvider === 'gpt' ? '#fff' : '#10a37f'; ?>;">
          &#9632; GPT
        </button>
        <?php endif; ?>
      </div>
      <!-- Model selector -->
      <select class="hbt-model-claude" style="font-size:11px;border:1px solid #d0bfee;border-radius:4px;padding:2px 4px;color:#555;<?php echo $defaultProvider !== 'claude' ? 'display:none;' : ''; ?>">
        <?php echo $claudeOptsHtml; ?>
      </select>
      <select class="hbt-model-gpt" style="font-size:11px;border:1px solid #b2dfdb;border-radius:4px;padding:2px 4px;color:#555;<?php echo $defaultProvider !== 'gpt' ? 'display:none;' : ''; ?>">
        <?php echo $gptOptsHtml; ?>
      </select>
    </div>
    <!-- Settings links -->
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
      <?php if ($claudeKey): ?>
      <a href="<?php echo url('/hexaweb/claude-assist/settings'); ?>" target="_blank" style="font-size:11px;color:#8e59c3;text-decoration:none;white-space:nowrap;">
        Claude <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <?php endif; ?>
      <?php if ($gptKey): ?>
      <a href="<?php echo url('/hexaweb/gpt-assist/settings'); ?>" target="_blank" style="font-size:11px;color:#10a37f;text-decoration:none;white-space:nowrap;">
        GPT <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <?php endif; ?>
      <a href="<?php echo url('/hexaweb/ai/templates'); ?>" target="_blank" style="font-size:11px;color:#888;text-decoration:none;white-space:nowrap;">
        Templates <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <a href="<?php echo url('/hexaweb/ai/settings'); ?>" target="_blank" style="font-size:11px;color:#888;text-decoration:none;white-space:nowrap;">
        Format Rules <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <!-- Layout toggle -->
      <div style="display:flex;border:1px solid #ddd;border-radius:4px;overflow:hidden;margin-left:6px;" title="Switch layout">
        <button type="button" class="hbt-layout-btn" data-layout="" style="border:none;padding:2px 7px;font-size:11px;cursor:pointer;background:#f0f0f0;color:#555;" title="Classic">≡</button>
        <button type="button" class="hbt-layout-btn" data-layout="a" style="border:none;border-left:1px solid #ddd;padding:2px 7px;font-size:11px;cursor:pointer;background:#f0f0f0;color:#555;" title="Two-column">&#8868;</button>
        <button type="button" class="hbt-layout-btn" data-layout="b" style="border:none;border-left:1px solid #ddd;padding:2px 7px;font-size:11px;cursor:pointer;background:#f0f0f0;color:#555;" title="Result first">&#8679;</button>
      </div>
    </div>
  </div>

  <?php if (!$formatConfigured): ?>
  <!-- Warning: no format rules configured -->
  <div style="margin-bottom:8px;padding:6px 12px;background:#fff8e1;border:1px solid #ffe082;border-radius:4px;font-size:12px;color:#795548;display:flex;align-items:center;gap:8px;">
    <i class="glyphicon glyphicon-warning-sign" style="color:#f59e0b;flex-shrink:0;"></i>
    <span><strong>Format rules not configured</strong> — AI responses will be plain text with no split commentary/email.
    <a href="<?php echo url('/hexaweb/ai/settings'); ?>" target="_blank" style="color:#8e59c3;margin-left:4px;">Configure structured output &#8599;</a></span>
  </div>
  <?php endif; ?>

  <!-- Action tabs -->
  <div style="display:flex;gap:2px;margin-bottom:-1px;">
    <button type="button" class="hbt-action-tab" data-action="compose"
      style="border:1px solid #ddd;border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:#fff;color:#555;">
      <i class="glyphicon glyphicon-pencil" style="margin-right:4px;font-size:11px;"></i>Compose
    </button>
    <button type="button" class="hbt-action-tab" data-action="templates"
      style="border:1px solid #ddd;border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:#f7f7f7;color:#999;">
      <i class="glyphicon glyphicon-list-alt" style="margin-right:4px;font-size:11px;"></i>Templates
    </button>
    <button type="button" class="hbt-action-tab" data-action="polish"
      style="border:1px solid #ddd;border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:#f7f7f7;color:#999;">
      <i class="glyphicon glyphicon-star" style="margin-right:4px;font-size:11px;"></i>Polish
    </button>
    <button type="button" class="hbt-action-tab" data-action="instructions"
      style="border:1px solid #ddd;border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:#f7f7f7;color:#999;">
      <i class="glyphicon glyphicon-info-sign" style="margin-right:4px;font-size:11px;"></i>Instructions
    </button>
  </div>

  <!-- Panel: Compose -->
  <div id="hbt-panel-compose" class="hbt-ai-panel hbt-layout-panel" style="border:1px solid #ddd;border-radius:0 4px 4px 4px;background:#fff;">
    <div class="hbt-panel-inner">

      <!-- INPUT SECTION -->
      <div class="hbt-input-section">
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;">
          <textarea class="form-control hbt-compose-input" rows="12"
            placeholder="Tell the AI what to write — e.g. &quot;Write a friendly reply letting the customer know we need 2 more business days.&quot;"
            style="font-size:14px;resize:vertical;border-color:#e0e0e0;min-height:160px;"></textarea>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;background:#fafafa;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:7px;">Context</div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="margin:0;cursor:pointer;color:#555;display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-compose" class="hbt-context-mode" value="off" style="margin:0;">
              <span>None</span>
            </label>
            <label style="margin:0;cursor:pointer;color:#555;display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-compose" class="hbt-context-mode" value="body_only" style="margin:0;">
              <span>Email body only</span>
            </label>
            <label style="margin:0;cursor:pointer;color:#555;display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-compose" class="hbt-context-mode" value="threads" checked style="margin:0;">
              <span>Last 10 messages</span>
            </label>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;">
          <button type="button" class="btn btn-primary hbt-compose-btn" style="padding:7px 22px;font-size:13px;font-weight:600;">
            &#9889; Generate Reply
          </button>
          <div class="hbt-request-log" style="display:none;margin-top:10px;"></div>
        </div>
        <div style="padding:10px 16px;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;display:flex;justify-content:space-between;align-items:center;">
            <span>Request sent to AI</span>
            <span class="hbt-lp-chars-compose" style="font-weight:400;color:#bbb;font-size:10px;"></span>
          </div>
          <textarea class="hbt-lp-compose form-control" readonly rows="24" style="font-family:monospace;font-size:11px;background:#1e1e1e;color:#d4d4d4;border:none;border-radius:4px;resize:vertical;min-height:320px;"></textarea>
        </div>
      </div>

      <!-- OUTPUT SECTION (always visible) -->
      <div class="hbt-output-section hbt-output-wrap">
        <div class="hbt-output-placeholder" style="padding:40px 20px;text-align:center;color:#ccc;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <i class="glyphicon glyphicon-flash" style="font-size:32px;color:#d0bfee;display:block;margin-bottom:12px;"></i>
          <p style="margin:0;font-size:13px;color:#aaa;">Click <strong>Generate Reply</strong> to see the result here.</p>
        </div>
        <div class="hbt-output-result" style="display:none;padding:12px 16px;">
          <div class="hbt-commentary-wrap" style="display:none;margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea class="form-control hbt-commentary" rows="3" readonly style="font-size:13px;background:#f9f9f9;color:#777;resize:vertical;border-color:#e8e8e8;"></textarea>
          </div>
          <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#28a745;margin-bottom:4px;">Email Content <span style="font-weight:400;font-style:italic;text-transform:none;color:#aaa;">(editable)</span></div>
            <textarea class="form-control hbt-output" rows="10" style="font-size:14px;background:#fff;border-color:#c3e6cb;"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm hbt-import-btn" data-mode="replace" style="font-weight:600;">&#8595; Use as Reply</button>
            <button type="button" class="btn btn-default btn-sm hbt-import-btn" data-mode="append">&#8595; Append</button>
            <button type="button" class="btn btn-link btn-sm hbt-clear-btn" style="color:#aaa;font-size:12px;">&#10005; Clear</button>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Panel: Templates -->
  <div id="hbt-panel-templates" class="hbt-ai-panel hbt-layout-panel" style="display:none;border:1px solid #ddd;border-radius:0 4px 4px 4px;background:#fff;">
    <div class="hbt-panel-inner">

      <!-- INPUT SECTION -->
      <div class="hbt-input-section">
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:7px;">Template</div>
          <select class="form-control hbt-template-select" style="font-size:13px;border-color:#e0e0e0;">
            <?php echo $tplOptsHtml; ?>
          </select>
          <p style="margin:5px 0 0;font-size:12px;color:#aaa;">Select a template to preview its prompt. <a href="<?php echo url('/hexaweb/ai/templates'); ?>" target="_blank" style="color:#8e59c3;">Manage &#8599;</a></p>
          <div class="hbt-tpl-preview" style="display:none;margin-top:8px;border:1px solid #d0bfee;border-radius:4px;overflow:visible;">
            <div style="padding:8px 10px;background:#f8f5ff;border-radius:4px 4px 0 0;">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#8e59c3;margin-bottom:4px;">Template Prompt</div>
              <pre class="hbt-tpl-preview-text" style="margin:0;font-size:12px;white-space:pre-wrap;word-break:break-word;color:#555;background:transparent;border:none;padding:0;overflow:visible;"></pre>
            </div>
            <div class="hbt-tpl-preview-instructions" style="display:none;padding:8px 10px;background:#fff9ee;border-top:1px dashed #d0bfee;">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#b07d2a;margin-bottom:4px;">Template Baseline Instructions <span style="font-weight:400;color:#bbb;text-transform:none;">(lower precedence)</span></div>
              <pre class="hbt-tpl-preview-instructions-text" style="margin:0;font-size:12px;white-space:pre-wrap;word-break:break-word;color:#777;background:transparent;border:none;padding:0;overflow:visible;"></pre>
            </div>
          </div>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#c0392b;margin-bottom:4px;">Email-Specific Instructions <span style="font-weight:400;color:#bbb;text-transform:none;">(override — higher precedence)</span></div>
          <div style="font-size:11px;color:#aaa;margin-bottom:6px;">These override template instructions for this reply only.</div>
          <textarea class="form-control hbt-template-extra" rows="6"
            placeholder="e.g. Keep it under 3 sentences. Address the customer by first name. Mention the refund will take 5 days."
            style="font-size:13px;resize:vertical;border-color:#e8c3c3;"></textarea>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;background:#fafafa;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:7px;">Context</div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="margin:0;cursor:pointer;color:#555;display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-tpl" class="hbt-context-mode-tpl" value="off" style="margin:0;">
              <span>None</span>
            </label>
            <label style="margin:0;cursor:pointer;color:#555;display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-tpl" class="hbt-context-mode-tpl" value="body_only" style="margin:0;">
              <span>Email body only</span>
            </label>
            <label style="margin:0;cursor:pointer;color:#555;display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-tpl" class="hbt-context-mode-tpl" value="threads" checked style="margin:0;">
              <span>Last 10 messages</span>
            </label>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;">
          <button type="button" class="btn btn-primary hbt-template-btn" style="padding:7px 22px;font-size:13px;font-weight:600;">
            &#9889; Apply Template
          </button>
          <div class="hbt-request-log-tpl" style="display:none;margin-top:10px;"></div>
        </div>
        <div style="padding:10px 16px;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;display:flex;justify-content:space-between;align-items:center;">
            <span>Request sent to AI</span>
            <span class="hbt-lp-chars-tpl" style="font-weight:400;color:#bbb;font-size:10px;"></span>
          </div>
          <textarea class="hbt-lp-tpl form-control" readonly rows="24" style="font-family:monospace;font-size:11px;background:#1e1e1e;color:#d4d4d4;border:none;border-radius:4px;resize:vertical;min-height:320px;"></textarea>
        </div>
      </div>

      <!-- OUTPUT SECTION (always visible) -->
      <div class="hbt-output-section hbt-output-tpl-wrap">
        <div class="hbt-output-tpl-placeholder" style="padding:40px 20px;text-align:center;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <i class="glyphicon glyphicon-flash" style="font-size:32px;color:#d0bfee;display:block;margin-bottom:12px;"></i>
          <p style="margin:0;font-size:13px;color:#aaa;">Click <strong>Apply Template</strong> to see the result here.</p>
        </div>
        <div class="hbt-output-tpl-result" style="display:none;padding:12px 16px;">
          <div class="hbt-commentary-tpl-wrap" style="display:none;margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea class="form-control hbt-commentary-tpl" rows="3" readonly style="font-size:13px;background:#f9f9f9;color:#777;resize:vertical;border-color:#e8e8e8;"></textarea>
          </div>
          <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#28a745;margin-bottom:4px;">Email Content <span style="font-weight:400;font-style:italic;text-transform:none;color:#aaa;">(editable)</span></div>
            <textarea class="form-control hbt-output-tpl" rows="10" style="font-size:14px;background:#fff;border-color:#c3e6cb;"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm hbt-import-tpl-btn" data-mode="replace" style="font-weight:600;">&#8595; Use as Reply</button>
            <button type="button" class="btn btn-default btn-sm hbt-import-tpl-btn" data-mode="append">&#8595; Append</button>
            <button type="button" class="btn btn-link btn-sm hbt-clear-tpl-btn" style="color:#aaa;font-size:12px;">&#10005; Clear</button>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Panel: Polish -->
  <div id="hbt-panel-polish" class="hbt-ai-panel hbt-layout-panel" style="display:none;border:1px solid #ddd;border-radius:0 4px 4px 4px;background:#fff;">
    <div class="hbt-panel-inner">

      <!-- INPUT SECTION -->
      <div class="hbt-input-section">
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;background:#fffdf5;">
          <div style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;background:#fff8e1;border:1px solid #ffe082;border-radius:4px;">
            <span style="font-size:16px;line-height:1;">&#9997;</span>
            <div style="font-size:13px;color:#666;line-height:1.5;">
              Type your reply in the <strong>reply editor below</strong>. Polish will read whatever is there and return an improved version.<br>
              <span style="font-size:12px;color:#aaa;">No draft yet? Use the <strong>Compose</strong> tab instead.</span>
            </div>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;">
          <p style="margin:0 0 10px;font-size:13px;color:#666;">The AI improves grammar, tone, and clarity while keeping your original meaning.</p>
          <button type="button" class="btn btn-primary hbt-polish-btn" style="padding:7px 22px;font-size:13px;font-weight:600;">
            &#10024; Polish Reply
          </button>
          <div class="hbt-request-log-polish" style="display:none;margin-top:10px;"></div>
        </div>
        <div style="padding:10px 16px;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;display:flex;justify-content:space-between;align-items:center;">
            <span>Request sent to AI</span>
            <span class="hbt-lp-chars-polish" style="font-weight:400;color:#bbb;font-size:10px;"></span>
          </div>
          <textarea class="hbt-lp-polish form-control" readonly rows="24" style="font-family:monospace;font-size:11px;background:#1e1e1e;color:#d4d4d4;border:none;border-radius:4px;resize:vertical;min-height:320px;"></textarea>
        </div>
      </div>

      <!-- OUTPUT SECTION (always visible) -->
      <div class="hbt-output-section hbt-polish-output-wrap">
        <div class="hbt-polish-output-placeholder" style="padding:40px 20px;text-align:center;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <i class="glyphicon glyphicon-star" style="font-size:32px;color:#d0bfee;display:block;margin-bottom:12px;"></i>
          <p style="margin:0;font-size:13px;color:#aaa;">Click <strong>Polish Reply</strong> to see the result here.</p>
        </div>
        <div class="hbt-polish-output-result" style="display:none;padding:12px 16px;">
          <div class="hbt-commentary-polish-wrap" style="display:none;margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea class="form-control hbt-commentary-polish" rows="3" readonly style="font-size:13px;background:#f9f9f9;color:#777;resize:vertical;border-color:#e8e8e8;"></textarea>
          </div>
          <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#28a745;margin-bottom:4px;">Polished Email <span style="font-weight:400;font-style:italic;text-transform:none;color:#aaa;">(editable)</span></div>
            <textarea class="form-control hbt-polish-output" rows="10" style="font-size:14px;background:#fff;border-color:#c3e6cb;"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm hbt-polish-replace-btn" style="font-weight:600;">&#8595; Use as Reply</button>
            <button type="button" class="btn btn-default btn-sm hbt-polish-append-btn">&#8595; Append</button>
            <button type="button" class="btn btn-link btn-sm hbt-polish-clear-btn" style="color:#aaa;font-size:12px;">&#10005; Clear</button>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Panel: Instructions -->
  <div id="hbt-panel-instructions" class="hbt-ai-panel" style="display:none;border:1px solid #e8e0f5;border-radius:4px 0 4px 4px;background:#faf7ff;">

    <div style="padding:16px 18px 0;">
      <p style="margin:0 0 14px;font-size:13px;color:#666;line-height:1.6;">A quick reference for everything in the AI Assist panel.</p>
    </div>

    <!-- Provider & Model -->
    <div style="padding:0 18px 14px;border-bottom:1px solid #e8e0f5;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:13px;flex-shrink:0;">&#9889;</span>
        <span style="font-size:13px;font-weight:700;color:#333;">AI Provider &amp; Model</span>
      </div>
      <p style="margin:0 0 6px;font-size:13px;color:#555;">Use the <strong>Claude / GPT</strong> buttons at the top to pick your AI engine. The <strong>model dropdown</strong> next to it selects the specific version.</p>
      <ul style="margin:0;padding-left:20px;font-size:13px;color:#555;">
        <li style="margin-bottom:3px;"><strong>Claude</strong> — Anthropic. Best for nuanced, context-aware replies.</li>
        <li><strong>GPT</strong> — OpenAI. Fast and broad. </li>
      </ul>
      <p style="margin:6px 0 0;font-size:12px;color:#999;">Your credit balance is shown in the AI Requests log below the conversation thread.</p>
    </div>

    <!-- Compose -->
    <div style="padding:14px 18px;border-bottom:1px solid #e8e0f5;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-pencil"></i></span>
        <span style="font-size:13px;font-weight:700;color:#333;">Compose Tab — Write a reply from scratch</span>
      </div>
      <ol style="margin:0;padding-left:20px;font-size:13px;color:#555;line-height:1.8;">
        <li>Type your instructions in plain English — e.g. <em>"Politely explain we need 2 more business days."</em></li>
        <li>Check <strong>Include conversation context</strong> if the AI should read the prior messages.</li>
        <li>Click <strong>Generate Reply</strong>.</li>
        <li>Review the <strong>Email Content</strong> box, then click <strong>Use as Reply</strong> or <strong>Append</strong>.</li>
      </ol>
    </div>

    <!-- Templates -->
    <div style="padding:14px 18px;border-bottom:1px solid #e8e0f5;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-list-alt"></i></span>
        <span style="font-size:13px;font-weight:700;color:#333;">Templates Tab — Use a saved prompt</span>
      </div>
      <ol style="margin:0;padding-left:20px;font-size:13px;color:#555;line-height:1.8;">
        <li>Select a template from the dropdown — its full prompt previews below the selector.</li>
        <li>Optionally add extra instructions to fine-tune for this conversation.</li>
        <li>Click <strong>Apply Template</strong>.</li>
        <li>Review the output, then <strong>Use as Reply</strong> or <strong>Append</strong>.</li>
      </ol>
      <p style="margin:8px 0 0;font-size:12px;color:#999;">Manage your templates at <a href="<?php echo url('/hexaweb/ai/templates'); ?>" target="_blank" style="color:#8e59c3;">AI Templates &#8599;</a>. Templates marked <em>Admin only</em> are hidden from regular users.</p>
    </div>

    <!-- Polish -->
    <div style="padding:14px 18px;border-bottom:1px solid #e8e0f5;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-star"></i></span>
        <span style="font-size:13px;font-weight:700;color:#333;">Polish Tab — Improve an existing draft</span>
      </div>
      <ol style="margin:0;padding-left:20px;font-size:13px;color:#555;line-height:1.8;">
        <li>Write your reply in the <strong>main reply editor</strong> on this page first.</li>
        <li>Come back here and click <strong>Polish Reply</strong>.</li>
        <li>The AI returns an improved version — better grammar, tone, and clarity.</li>
        <li><strong>Use as Reply</strong> to replace your draft, or <strong>Append</strong> to add below.</li>
      </ol>
    </div>

    <!-- Context checkbox -->
    <div style="padding:14px 18px;border-bottom:1px solid #e8e0f5;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-comment"></i></span>
        <span style="font-size:13px;font-weight:700;color:#333;">Include Conversation Context</span>
      </div>
      <ul style="margin:0;padding-left:20px;font-size:13px;color:#555;line-height:1.8;">
        <li><strong>None</strong> — AI only sees your instructions. Best for generic replies.</li>
        <li><strong>Email body only</strong> — sends the current text in the reply editor. Useful when you've started a draft and want the AI to work from it.</li>
        <li><strong>Last 10 conversation messages</strong> — sends the full thread history. Best for contextually relevant replies.</li>
      </ul>
    </div>

    <!-- Commentary vs Email -->
    <div style="padding:14px 18px;border-bottom:1px solid #e8e0f5;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-th-list"></i></span>
        <span style="font-size:13px;font-weight:700;color:#333;">AI Commentary vs. Email Content</span>
      </div>
      <p style="margin:0 0 6px;font-size:13px;color:#555;">When structured output is enabled (see <a href="<?php echo url('/hexaweb/ai/settings'); ?>" target="_blank" style="color:#8e59c3;">Format Rules &#8599;</a>), each response is split into two sections:</p>
      <ul style="margin:0;padding-left:20px;font-size:13px;color:#555;">
        <li style="margin-bottom:3px;"><strong>AI Commentary</strong> — The AI's notes and reasoning. Read-only, greyed. Never imported into your reply.</li>
        <li><strong>Email Content</strong> — The actual email body. Editable. This is what gets imported.</li>
      </ul>
    </div>

    <!-- Signatures -->
    <div style="padding:14px 18px;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#8e59c3;color:#fff;font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-user"></i></span>
        <span style="font-size:13px;font-weight:700;color:#333;">Signatures</span>
      </div>
      <p style="margin:0;font-size:13px;color:#555;">Your email signature is auto-inserted at the bottom of the reply editor. The AI <strong>never overwrites it</strong> — all generated content is placed above the signature block. Use the signature toolbar to switch signatures.</p>
    </div>

  </div>

</div>
<?php
            // Build templates map for JS
            $tplsForJs = [];
            foreach ($templates as $tpl) {
                $tplsForJs[(int)$tpl->id] = ['name' => $tpl->name, 'prompt' => $tpl->prompt, 'instructions' => $tpl->instructions ?? '', 'desc' => $tpl->description ?? '', 'subject_template' => $tpl->subject_template ?? ''];
            }

            // Pre-load last 10 threads for live prompt assembly
            $threadsContext = '';
            try {
                $preloadThreads = \DB::table('threads')
                    ->where('conversation_id', $conversation->id)
                    ->whereIn('type', [1, 2])
                    ->orderBy('id', 'desc')
                    ->limit(10)
                    ->get();
                if (!$preloadThreads->isEmpty()) {
                    $tParts = [];
                    foreach ($preloadThreads->reverse() as $pt) {
                        $role  = $pt->type == 1 ? 'Customer' : 'Agent';
                        $tbody = substr(trim(strip_tags($pt->body ?? '')), 0, 2000);
                        if ($tbody) $tParts[] = $role . ': ' . $tbody;
                    }
                    if (!empty($tParts)) {
                        $threadsContext = "--- Conversation context ---\n" . implode("\n\n", $tParts) . "\n--- End context ---";
                    }
                }
            } catch (\Exception $e) {}

            $formatInstructions = trim(\Option::get('ai_assist.format_instructions', '') ?? '');
            $claudeSystemPrompt = trim(\Option::get('claude_assist.system_prompt', '') ?? '');
            $gptSystemPrompt    = trim(\Option::get('gpt_assist.system_prompt', '') ?? '');

            echo '<script type="text/x-hbt-data" id="hbt-ai-config">'
                . json_encode([
                    'defaultProvider'    => $defaultProvider,
                    'defaultClaudeModel' => $claudeModel,
                    'defaultGptModel'    => $gptModel,
                    'hasClaude'          => (bool)$claudeKey,
                    'hasGpt'             => (bool)$gptKey,
                    'composeUrl'         => url('/hexaweb/ai/compose'),
                    'templateUrl'        => url('/hexaweb/ai/template'),
                    'polishUrl'          => url('/hexaweb/ai/polish'),
                    'settingsUrl'        => url('/hexaweb/ai/settings'),
                    'formatConfigured'   => $formatConfigured,
                    'formatInstructions' => $formatInstructions,
                    'claudeSystemPrompt' => $claudeSystemPrompt,
                    'gptSystemPrompt'    => $gptSystemPrompt,
                    'threadsContext'     => $threadsContext,
                    'templates'          => $tplsForJs,
                ])
                . '</script>';

            // Quick Polish modal (hidden, used by button injected next to Send Reply)
            ?>
<div id="hbt-quick-polish-modal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" style="max-width:640px;width:100%;">
    <div class="modal-content">
      <div class="modal-header" style="background:#faf7ff;border-bottom:1px solid #d0bfee;">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title" style="color:#8e59c3;font-size:16px;">
          <i class="glyphicon glyphicon-education" style="margin-right:8px;"></i>Polish Email
          <span id="hbt-qp-provider-badge" style="font-size:11px;font-weight:400;color:#aaa;margin-left:8px;"></span>
        </h4>
      </div>
      <div class="modal-body">
        <div id="hbt-qp-loading" style="text-align:center;padding:30px 20px;">
          <div style="font-size:28px;color:#8e59c3;margin-bottom:10px;">&#10024;</div>
          <p style="margin:0;color:#888;font-size:13px;">Polishing your email...</p>
        </div>
        <div id="hbt-qp-result" style="display:none;">
          <div id="hbt-qp-commentary-wrap" style="display:none;margin-bottom:14px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#aaa;margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea id="hbt-qp-commentary" class="form-control" rows="3" readonly style="font-size:13px;background:#f9f9f9;color:#777;resize:vertical;border-color:#e8e8e8;"></textarea>
          </div>
          <div>
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#28a745;margin-bottom:4px;">Polished Email <span style="font-weight:400;font-style:italic;text-transform:none;color:#aaa;">(editable)</span></div>
            <textarea id="hbt-qp-output" class="form-control" rows="10" style="font-size:14px;border-color:#c3e6cb;resize:vertical;"></textarea>
          </div>
        </div>
        <div id="hbt-qp-error" class="alert alert-danger" style="display:none;margin:0;"></div>
      </div>
      <div class="modal-footer" id="hbt-qp-footer" style="display:none;background:#f5fdf5;border-top:1px solid #d4edda;">
        <button type="button" class="btn btn-success" id="hbt-qp-replace" style="font-weight:600;">&#8595; Update Email</button>
        <button type="button" class="btn btn-default" id="hbt-qp-append">&#8595; Append</button>
        <button type="button" class="btn btn-default" id="hbt-qp-retry" style="color:#8e59c3;border-color:#d0bfee;" title="Re-polish the current AI output (after your edits)">&#8635; Re-polish</button>
        <button type="button" class="btn btn-default" id="hbt-qp-respin" style="color:#555;border-color:#ccc;" title="Start over from the original email body">&#8617; Respin</button>
        <button type="button" class="btn btn-link" data-dismiss="modal" style="color:#aaa;">Cancel</button>
      </div>
    </div>
  </div>
</div>
            <?php
    }

    private function registerHooksJs()
    {
        // ── JavaScript (nonce-safe) ────────────────────────────────────
        \Eventy::addAction('javascript', function () {
            ?>
// ── HexawebAIAssist ──
(function() {
if (window._hbtAiBound) return;
window._hbtAiBound = true;

    var _hbtCfgEl = document.getElementById('hbt-ai-config');
    if (!_hbtCfgEl) return; // panel not present on this page
    var _hbtCfg = JSON.parse(_hbtCfgEl.textContent || _hbtCfgEl.innerHTML || '{}');
    var _hbtProvider = _hbtCfg.defaultProvider || 'claude';
    var _hbtToken = jQuery('meta[name="csrf-token"]').attr('content');


    // Helper: get/set reply body (FreeScout uses Summernote on #body)
    function hbtGetBody() {
        var $b = jQuery('#body');
        if ($b.length && $b.data('summernote')) {
            return $b.summernote('code') || '';
        }
        return $b.val() || '';
    }
    function hbtSetBody(text, mode) {
        var $b = jQuery('#body');
        // Convert plain text to HTML (preserve newlines)
        var html = '<p>' + text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n\n/g,'</p><p>').replace(/\n/g,'<br>') + '</p>';
        if ($b.length && $b.data('summernote')) {
            if (mode === 'replace') {
                // Keep signature block if present, put AI text before it
                var current = $b.summernote('code') || '';
                var sigMatch = current.match(/(<(?:div|p)[^>]*id=["']hbt-signature-block["'][^>]*>[\s\S]*$)/i);
                if (sigMatch) {
                    $b.summernote('code', html + sigMatch[1]);
                } else {
                    $b.summernote('code', html);
                }
            } else {
                var existing = $b.summernote('code') || '';
                var sigMatch2 = existing.match(/([\s\S]*?)(<(?:div|p)[^>]*id=["']hbt-signature-block["'][^>]*>[\s\S]*$)/i);
                if (sigMatch2) {
                    $b.summernote('code', sigMatch2[1] + html + sigMatch2[2]);
                } else {
                    $b.summernote('code', existing + html);
                }
            }
        } else {
            if (mode === 'replace') {
                $b.val(text);
            } else {
                var cur = $b.val();
                $b.val(cur ? cur + '\n\n' + text : text);
            }
            $b.trigger('change');
        }
        showFloatingAlert('success', 'Imported to reply.');
    }

    // Update provider button styles and model selectors
    function hbtUpdateProvider() {
        jQuery('.hbt-provider-btn').each(function() {
            var p = jQuery(this).data('provider');
            var active = p === _hbtProvider;
            if (p === 'claude') {
                jQuery(this).css({ background: active ? '#8e59c3' : '#f5f0fc', color: active ? '#fff' : '#8e59c3' });
            } else {
                jQuery(this).css({ background: active ? '#10a37f' : '#f0fdf9', color: active ? '#fff' : '#10a37f' });
            }
        });
        jQuery('.hbt-model-claude').toggle(_hbtProvider === 'claude');
        jQuery('.hbt-model-gpt').toggle(_hbtProvider === 'gpt');
    }

    // Provider switch
    jQuery(document).on('click', '.hbt-provider-btn', function() {
        _hbtProvider = jQuery(this).data('provider');
        hbtUpdateProvider();
    });

    // Action tab switch — active tab: white bg, dark text; inactive: grey bg, muted text
    function hbtSetActiveTab(action) {
        jQuery('.hbt-action-tab').each(function() {
            var isActive = jQuery(this).data('action') === action;
            jQuery(this).css({ background: isActive ? '#fff' : '#f7f7f7', color: isActive ? '#333' : '#999', fontWeight: isActive ? '700' : '600' });
        });
        jQuery('#hbt-panel-compose, #hbt-panel-templates, #hbt-panel-polish, #hbt-panel-instructions').hide();
        jQuery('#hbt-panel-' + action).show();
    }
    // Set initial active tab
    hbtSetActiveTab('compose');

    jQuery(document).on('click', '.hbt-action-tab', function() {
        hbtSetActiveTab(jQuery(this).data('action'));
    });

    // Helper: render a compact request log entry into a container
    function hbtShowLog(containerSel, r, durationMs, provider, model) {
        var $el = jQuery(containerSel);
        var isErr = r.status !== 'success';
        var now = new Date().toLocaleString('en-US', { timeZone: 'America/New_York', hour12: true,
            year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' EST';
        var provColor = provider === 'claude' ? '#8e59c3' : '#10a37f';
        var borderColor = isErr ? '#e74c3c' : '#27ae60';
        var bg = isErr ? '#fff5f5' : '#f6fff8';

        var costStr = '';
        if (r._cost !== undefined && r._cost !== null) {
            costStr = ' &nbsp;·&nbsp; $' + parseFloat(r._cost).toFixed(5);
        }
        var tokStr = '';
        if (r._tokens && (r._tokens.in || r._tokens.out)) {
            tokStr = ' &nbsp;·&nbsp; ' + (r._tokens.in||0) + ' in / ' + (r._tokens.out||0) + ' out';
        }

        var html = '<div style="border:1px solid ' + borderColor + ';border-radius:4px;background:' + bg + ';font-size:11px;font-family:monospace;">'
            + '<div style="display:flex;align-items:center;justify-content:space-between;padding:5px 8px;border-bottom:1px solid ' + borderColor + ';background:' + (isErr ? '#fff0f0' : '#edfff3') + ';flex-wrap:wrap;gap:4px;">'
            +   '<span style="font-weight:700;color:' + borderColor + ';">' + (isErr ? '✗ ERROR' : '✓ OK') + '</span>'
            +   '<span style="color:#888;font-size:10px;">'
            +     '<span style="background:' + provColor + ';color:#fff;padding:1px 5px;border-radius:2px;margin-right:4px;">' + provider.toUpperCase() + '</span>'
            +     model + ' &nbsp;·&nbsp; ' + durationMs + 'ms' + costStr + tokStr + ' &nbsp;·&nbsp; ' + now
            +   '</span>'
            +   '<button type="button" class="hbt-log-copy-btn" style="border:none;background:transparent;cursor:pointer;color:#aaa;font-size:11px;padding:0 4px;" title="Copy to clipboard">&#128203;</button>'
            + '</div>';

        if (isErr) {
            html += '<div style="padding:6px 8px;color:#a94442;font-weight:700;">' + hbtEscape(r.msg || 'Unknown error') + '</div>';
        }

        html += '<div class="hbt-log-detail" style="display:none;padding:6px 8px;">'
            + '<div style="margin-bottom:4px;color:#888;">Response JSON:</div>'
            + '<pre style="background:#1e1e1e;color:' + (isErr ? '#ff8080' : '#d4d4d4') + ';padding:8px;border-radius:3px;font-size:10px;max-height:180px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;">'
            + hbtEscape(r._raw || '(no raw response captured)')
            + '</pre></div>';

        html += '<div style="padding:3px 8px;border-top:1px solid ' + (isErr ? '#fac0c0' : '#c3f0cc') + ';">'
            +   '<button type="button" class="hbt-log-toggle-btn" style="border:none;background:transparent;cursor:pointer;color:#aaa;font-size:10px;padding:2px 0;">&#9660; show response JSON</button>'
            + '</div></div>';

        $el.html(html).show();

        // store for copy
        $el.data('clip', '=== AI Request ===\nTime: ' + now + '\nProvider: ' + provider + '\nModel: ' + model
            + '\nStatus: ' + (isErr ? 'ERROR' : 'OK') + '\nDuration: ' + durationMs + 'ms'
            + (r._cost !== undefined ? '\nCost: $' + parseFloat(r._cost).toFixed(6) : '')
            + (r._tokens ? '\nTokens: ' + (r._tokens.in||0) + ' in / ' + (r._tokens.out||0) + ' out' : '')
            + (isErr ? '\nError: ' + (r.msg || '') : '')
            + '\n\nResponse JSON:\n' + (r._raw || ''));
    }

    function hbtEscape(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    jQuery(document).on('click', '.hbt-log-toggle-btn', function() {
        var $detail = jQuery(this).closest('div[style*="border:1px"]').find('.hbt-log-detail');
        var shown = $detail.is(':visible');
        $detail.toggle(!shown);
        jQuery(this).text(shown ? '\u25bc show response JSON' : '\u25b2 hide response JSON');
    });

    jQuery(document).on('click', '.hbt-log-copy-btn', function() {
        var clip = jQuery(this).closest('.hbt-request-log, .hbt-request-log-tpl, .hbt-request-log-polish').data('clip') || '';
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(clip).then(function() { showFloatingAlert('success', 'Copied.'); });
        } else {
            var ta = document.createElement('textarea');
            ta.value = clip; ta.style.cssText = 'position:fixed;left:0;top:0;';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); showFloatingAlert('success', 'Copied.'); } catch(e) {}
            document.body.removeChild(ta);
        }
    });

    // Helper: get active model for current provider
    function hbtGetModel(panelId) {
        var selector = _hbtProvider === 'claude' ? '.hbt-model-claude' : '.hbt-model-gpt';
        return jQuery(panelId).find(selector).val() || '';
    }

    // ── Template preview on select ──
    jQuery(document).on('change', '.hbt-template-select', function() {
        var id = parseInt(jQuery(this).val(), 10);
        var $preview = jQuery('.hbt-tpl-preview');
        if (id && _hbtCfg.templates && _hbtCfg.templates[id]) {
            var tpl = _hbtCfg.templates[id];
            jQuery('.hbt-tpl-preview-text').text(tpl.prompt || '');
            if (tpl.instructions) {
                jQuery('.hbt-tpl-preview-instructions-text').text(tpl.instructions);
                jQuery('.hbt-tpl-preview-instructions').show();
            } else {
                jQuery('.hbt-tpl-preview-instructions').hide();
            }
            $preview.show();
        } else {
            $preview.hide();
        }
    });

    // ── Inject subject / To from any AI response ──
    function hbtInjectSubjectTo(r) {
        if (r._subject) {
            jQuery('#subject').val(r._subject);
        }
        if (r._to && jQuery('#to').length) {
            var $toSel = jQuery('#to');
            if (!$toSel.val() || $toSel.val().length === 0) {
                var sel = $toSel[0].selectize;
                if (sel) {
                    sel.addOption({ value: r._to, text: r._to });
                    sel.addItem(r._to);
                } else {
                    var opt = new Option(r._to, r._to, true, true);
                    $toSel.append(opt).trigger('change');
                }
            }
        }
    }

    // ── Compose ──
    jQuery(document).on('click', '.hbt-compose-btn', function() {
        var $btn = jQuery(this);
        var prompt = jQuery('.hbt-compose-input').val().trim();
        if (!prompt) { showFloatingAlert('error', 'Please enter instructions.'); return; }
        var model = hbtGetModel('#hbt-panel-compose');
        var convId      = getGlobalAttr('conversation_id');
        var contextMode = jQuery('input[name="hbt-context-compose"]:checked').val() || 'threads';
        var t0 = Date.now();
        $btn.prop('disabled', true).text('Generating...');
        jQuery('.hbt-request-log').hide();
        var composeData = { _token: _hbtToken, provider: _hbtProvider, prompt: prompt, model: model,
                    context_mode: contextMode, conversation_id: convId,
                    email_body: hbtGetBody(), page_url: window.location.href };
        jQuery.ajax({
            url: _hbtCfg.composeUrl, type: 'POST',
            data: composeData,
            success: function(r) {
                $btn.prop('disabled', false).html('&#9889; Generate Reply');
                hbtShowLog('.hbt-request-log', r, Date.now() - t0, _hbtProvider, model);
                if (r.status === 'success') {
                    jQuery('.hbt-output').val(r._email || r.text || '');
                    if (r._commentary) {
                        jQuery('.hbt-commentary').val(r._commentary);
                        jQuery('.hbt-commentary-wrap').show();
                    } else {
                        jQuery('.hbt-commentary-wrap').hide();
                    }
                    jQuery('#hbt-panel-compose .hbt-output-placeholder').hide();
                    jQuery('#hbt-panel-compose .hbt-output-result').show();
                    hbtInjectSubjectTo(r);
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Generate');
                hbtShowLog('.hbt-request-log', {status:'error', msg:'HTTP request failed — no response from server.'}, Date.now() - t0, _hbtProvider, model);
            }
        });
    });

    // ── Templates ──
    jQuery(document).on('click', '.hbt-template-btn', function() {
        var $btn = jQuery(this);
        var tplId = jQuery('.hbt-template-select').val();
        if (!tplId) { showFloatingAlert('error', 'Please select a template.'); return; }
        var model = hbtGetModel('#hbt-panel-templates');
        var convId         = getGlobalAttr('conversation_id');
        var contextModeTpl = jQuery('input[name="hbt-context-tpl"]:checked').val() || 'threads';
        var t0 = Date.now();
        $btn.prop('disabled', true).text('Processing...');
        jQuery('.hbt-request-log-tpl').hide();
        var tplData = { _token: _hbtToken, provider: _hbtProvider, template_id: tplId, model: model,
                    extra: jQuery('.hbt-template-extra').val().trim(),
                    context_mode: contextModeTpl, conversation_id: convId,
                    email_body: hbtGetBody(), page_url: window.location.href };
        jQuery.ajax({
            url: _hbtCfg.templateUrl, type: 'POST',
            data: tplData,
            success: function(r) {
                $btn.prop('disabled', false).html('&#9889; Apply Template');
                hbtShowLog('.hbt-request-log-tpl', r, Date.now() - t0, _hbtProvider, model);
                if (r.status === 'success') {
                    jQuery('.hbt-output-tpl').val(r._email || r.text || '');
                    if (r._commentary) {
                        jQuery('.hbt-commentary-tpl').val(r._commentary);
                        jQuery('.hbt-commentary-tpl-wrap').show();
                    } else {
                        jQuery('.hbt-commentary-tpl-wrap').hide();
                    }
                    jQuery('#hbt-panel-templates .hbt-output-tpl-placeholder').hide();
                    jQuery('#hbt-panel-templates .hbt-output-tpl-result').show();
                    hbtInjectSubjectTo(r);
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Apply Template');
                hbtShowLog('.hbt-request-log-tpl', {status:'error', msg:'HTTP request failed — no response from server.'}, Date.now() - t0, _hbtProvider, model);
            }
        });
    });

    // ── Polish ──
    jQuery(document).on('click', '.hbt-polish-btn', function() {
        var $btn = jQuery(this);
        var text = hbtGetBody();
        if (!text.trim()) { showFloatingAlert('error', 'Reply body is empty.'); return; }
        var model = hbtGetModel('#hbt-panel-polish');
        var convId = getGlobalAttr('conversation_id');
        var t0 = Date.now();
        $btn.prop('disabled', true).html('<i class="glyphicon glyphicon-education"></i> Polishing...');
        jQuery('.hbt-request-log-polish').hide();
        jQuery.ajax({
            url: _hbtCfg.polishUrl, type: 'POST',
            data: { _token: _hbtToken, provider: _hbtProvider, model: model, text: text, conversation_id: convId, page_url: window.location.href },
            success: function(r) {
                $btn.prop('disabled', false).html('<i class="glyphicon glyphicon-education"></i> Polish Reply');
                hbtShowLog('.hbt-request-log-polish', r, Date.now() - t0, _hbtProvider, model);
                if (r.status === 'success') {
                    jQuery('.hbt-polish-output').val(r._email || r.text || '');
                    if (r._commentary) {
                        jQuery('.hbt-commentary-polish').val(r._commentary);
                        jQuery('.hbt-commentary-polish-wrap').show();
                    } else {
                        jQuery('.hbt-commentary-polish-wrap').hide();
                    }
                    jQuery('#hbt-panel-polish .hbt-polish-output-placeholder').hide();
                    jQuery('#hbt-panel-polish .hbt-polish-output-result').show();
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="glyphicon glyphicon-education"></i> Polish Reply');
                hbtShowLog('.hbt-request-log-polish', {status:'error', msg:'HTTP request failed — no response from server.'}, Date.now() - t0, _hbtProvider, model);
            }
        });
    });

    // ── Import buttons ──
    jQuery(document).on('click', '.hbt-import-btn', function() {
        hbtSetBody(jQuery('.hbt-output').val(), jQuery(this).data('mode'));
    });
    jQuery(document).on('click', '.hbt-import-tpl-btn', function() {
        hbtSetBody(jQuery('.hbt-output-tpl').val(), jQuery(this).data('mode'));
    });
    jQuery(document).on('click', '.hbt-polish-replace-btn', function() {
        hbtSetBody(jQuery('.hbt-polish-output').val(), 'replace');
    });
    jQuery(document).on('click', '.hbt-polish-append-btn', function() {
        hbtSetBody(jQuery('.hbt-polish-output').val(), 'append');
    });

    // ── Clear buttons ──
    jQuery(document).on('click', '.hbt-clear-btn', function() {
        jQuery('.hbt-output').val('');
        jQuery('#hbt-panel-compose .hbt-output-result').hide();
        jQuery('#hbt-panel-compose .hbt-output-placeholder').show();
    });
    jQuery(document).on('click', '.hbt-clear-tpl-btn', function() {
        jQuery('.hbt-output-tpl').val('');
        jQuery('#hbt-panel-templates .hbt-output-tpl-result').hide();
        jQuery('#hbt-panel-templates .hbt-output-tpl-placeholder').show();
    });
    jQuery(document).on('click', '.hbt-polish-clear-btn', function() {
        jQuery('.hbt-polish-output').val('');
        jQuery('#hbt-panel-polish .hbt-polish-output-result').hide();
        jQuery('#hbt-panel-polish .hbt-polish-output-placeholder').show();
    });

    // ── Live prompt assembly ──
    function hbtBuildContextText(mode) {
        if (mode === 'threads') {
            return _hbtCfg.threadsContext || '';
        }
        if (mode === 'body_only') {
            var body = hbtGetBody();
            // strip HTML tags for plain text display
            var tmp = document.createElement('div');
            tmp.innerHTML = body;
            var plain = (tmp.textContent || tmp.innerText || '').trim();
            if (plain) return '--- Current email draft ---\n' + plain + '\n--- End draft ---';
        }
        return '';
    }

    var RESPONSE_FORMAT_INSTRUCTION = 'Return your response using the following XML tags:\n\n<email>Your complete email reply.</email>\n\n<subject>Resolved subject line — only include if a SUBJECT TEMPLATE section was provided. Replace all {shortcodes} with real values inferred from the conversation context or customer data.</subject>\n\n<to>Recipient email address — only include if you can confidently identify one from the conversation context or customer data. Must be a valid email address.</to>\n\n<commentary>Optional. Brief reasoning or notes. Place before <email> if used.</commentary>';

    function hbtGetSystemPrompt() {
        return _hbtProvider === 'claude' ? (_hbtCfg.claudeSystemPrompt || '') : (_hbtCfg.gptSystemPrompt || '');
    }

    function hbtGetBodyText() {
        var tmp = document.createElement('div');
        tmp.innerHTML = hbtGetBody();
        return (tmp.textContent || tmp.innerText || '').trim();
    }

    function hbtAssemblePrompt(action) {
        var sections = [];
        var fmt      = _hbtCfg.formatInstructions || '';
        var sysPrm   = hbtGetSystemPrompt();
        var bodyTxt  = hbtGetBodyText();

        if (sysPrm) sections.push('=== SYSTEM PROMPT ===\n' + sysPrm);

        if (action === 'compose') {
            var cMode = jQuery('input[name="hbt-context-compose"]:checked').val() || 'threads';
            var inst  = jQuery('.hbt-compose-input').val().trim();
            sections.push('=== TASK ===\nWrite a customer support email reply.' + (inst ? '\n' + inst : ''));
            if (bodyTxt) sections.push('=== CURRENT EMAIL DRAFT ===\n' + bodyTxt);
            var ctx = hbtBuildContextText(cMode);
            if (ctx) sections.push('=== CONVERSATION CONTEXT ===\n' + ctx);
        } else if (action === 'template') {
            var cModeTpl = jQuery('input[name="hbt-context-tpl"]:checked').val() || 'threads';
            var tplId    = parseInt(jQuery('.hbt-template-select').val(), 10);
            var tpl      = (tplId && _hbtCfg.templates && _hbtCfg.templates[tplId]) ? _hbtCfg.templates[tplId] : null;
            var tplTxt   = tpl ? (tpl.prompt || '') : '';
            var tplInst  = tpl ? (tpl.instructions || '') : '';
            var tplSubj  = tpl ? (tpl.subject_template || '') : '';
            var extra    = jQuery('.hbt-template-extra').val().trim();

            sections.push('=== TASK ===\nWrite a customer support email reply.' + (tplTxt ? '\n' + tplTxt : ''));
            if (tplInst) sections.push('=== TEMPLATE BASELINE INSTRUCTIONS (lower precedence) ===\n' + tplInst);
            if (extra)   sections.push('=== EMAIL-SPECIFIC OVERRIDE (higher precedence) ===\n' + extra);
            if (bodyTxt) sections.push('=== CURRENT EMAIL DRAFT ===\n' + bodyTxt);
            if (tplSubj) sections.push('=== SUBJECT TEMPLATE ===\nResolve all {shortcodes} in this subject using context: ' + tplSubj);
            var ctx = hbtBuildContextText(cModeTpl);
            if (ctx) sections.push('=== CONVERSATION CONTEXT ===\n' + ctx);
        } else if (action === 'polish') {
            if (bodyTxt) {
                sections.push('=== TASK ===\nPolish and improve the grammar, tone, and clarity of the following customer support email reply. Preserve the original meaning and intent. Keep the same approximate length. Return only the improved text — no commentary, no explanation, no quotes.');
                sections.push('=== EMAIL TO POLISH ===\n' + bodyTxt);
            }
        }

        if (fmt) sections.push('=== FORMAT RULES ===\n' + fmt);
        sections.push('=== RESPONSE FORMAT ===\n' + RESPONSE_FORMAT_INSTRUCTION);
        return sections.join('\n\n');
    }

    function hbtUpdateLive(action) {
        var prompt = hbtAssemblePrompt(action);
        if (action === 'compose') {
            jQuery('.hbt-lp-compose').val(prompt);
            jQuery('.hbt-lp-chars-compose').text(prompt.length ? prompt.length.toLocaleString() + ' chars' : '');
        } else if (action === 'template') {
            jQuery('.hbt-lp-tpl').val(prompt);
            jQuery('.hbt-lp-chars-tpl').text(prompt.length ? prompt.length.toLocaleString() + ' chars' : '');
        } else if (action === 'polish') {
            jQuery('.hbt-lp-polish').val(prompt);
            jQuery('.hbt-lp-chars-polish').text(prompt.length ? prompt.length.toLocaleString() + ' chars' : '');
        }
    }

    // Update live previews on input changes
    jQuery(document).on('input keyup', '.hbt-compose-input', function() { hbtUpdateLive('compose'); });
    jQuery(document).on('change', 'input[name="hbt-context-compose"]', function() { hbtUpdateLive('compose'); });
    jQuery(document).on('change', '.hbt-template-select', function() { hbtUpdateLive('template'); });
    jQuery(document).on('input keyup', '.hbt-template-extra', function() { hbtUpdateLive('template'); });
    jQuery(document).on('change', 'input[name="hbt-context-tpl"]', function() { hbtUpdateLive('template'); });

    // Watch reply editor (Summernote) — always update all panels when body changes
    function hbtOnBodyChange() {
        hbtUpdateLive('polish');
        hbtUpdateLive('compose');
        hbtUpdateLive('template');
    }
    jQuery('#body').on('summernote.change', hbtOnBodyChange);
    jQuery('#body').on('input keyup change', hbtOnBodyChange);

    // Update on tab switch — normalise 'templates' → 'template' to match hbtAssemblePrompt
    jQuery(document).on('click', '.hbt-action-tab', function() {
        var action = jQuery(this).data('action');
        hbtUpdateLive(action === 'templates' ? 'template' : action);
    });

    // Initial render
    hbtUpdateLive('compose');

    // ── Quick Polish button next to Send Reply ──
    function hbtInjectPolishBtn() {
        if (jQuery('.btn-hbt-quick-polish').length) return;
        var $group = jQuery('.btn-group-send');
        if (!$group.length) return;
        var $btn = jQuery('<button type="button" class="btn btn-default btn-hbt-quick-polish" style="margin-right:6px;border-color:#d0bfee;color:#8e59c3;" title="Polish email with AI">&#10024; Polish</button>');
        $group.before($btn);
    }
    jQuery(document).ready(function() {
        hbtInjectPolishBtn();
        setTimeout(hbtInjectPolishBtn, 600);
        setTimeout(hbtInjectPolishBtn, 2000);
    });

    function hbtRunQuickPolish(text) {
        var provider = _hbtCfg.defaultProvider || 'claude';
        var model = provider === 'claude'
            ? (jQuery('.hbt-model-claude').val() || _hbtCfg.defaultClaudeModel || 'claude-sonnet-4-6')
            : (jQuery('.hbt-model-gpt').val()    || _hbtCfg.defaultGptModel    || 'gpt-4o');
        var provColor = provider === 'claude' ? '#8e59c3' : '#10a37f';
        jQuery('#hbt-qp-provider-badge').html(
            '<span style="background:' + provColor + ';color:#fff;padding:1px 7px;border-radius:3px;font-weight:700;font-size:11px;">'
            + provider.toUpperCase() + '</span> ' + model
        );
        jQuery('#hbt-qp-loading').show();
        jQuery('#hbt-qp-result, #hbt-qp-error, #hbt-qp-footer').hide();
        jQuery.ajax({
            url: _hbtCfg.polishUrl, type: 'POST',
            data: { _token: _hbtToken, provider: provider, model: model, text: text,
                    conversation_id: getGlobalAttr('conversation_id'), page_url: window.location.href },
            success: function(r) {
                jQuery('#hbt-qp-loading').hide();
                if (r.status === 'success') {
                    jQuery('#hbt-qp-output').val(r._email || r.text || '');
                    if (r._commentary) {
                        jQuery('#hbt-qp-commentary').val(r._commentary);
                        jQuery('#hbt-qp-commentary-wrap').show();
                    } else {
                        jQuery('#hbt-qp-commentary-wrap').hide();
                    }
                    jQuery('#hbt-qp-result, #hbt-qp-footer').show();
                } else {
                    jQuery('#hbt-qp-error').text(r.msg || 'AI request failed.').show();
                }
            },
            error: function() {
                jQuery('#hbt-qp-loading').hide();
                jQuery('#hbt-qp-error').text('Request failed — server did not respond.').show();
            }
        });
    }
    jQuery(document).on('click', '.btn-hbt-quick-polish', function() {
        var text = hbtGetBody();
        if (!text.trim()) { showFloatingAlert('error', 'Reply is empty — write something first.'); return; }
        var $qpModal = jQuery('#hbt-quick-polish-modal');
        if (!$qpModal.parent().is('body')) { $qpModal.appendTo('body'); }
        $qpModal.modal({ backdrop: true, keyboard: true, show: true });
        hbtRunQuickPolish(text);
    });
    jQuery(document).on('click', '#hbt-qp-retry', function() {
        var text = jQuery('#hbt-qp-output').val().trim();
        if (!text) { showFloatingAlert('error', 'Nothing to re-polish — output is empty.'); return; }
        hbtRunQuickPolish(text);
    });
    jQuery(document).on('click', '#hbt-qp-respin', function() {
        var text = hbtGetBody();
        if (!text.trim()) { showFloatingAlert('error', 'Email body is empty.'); return; }
        hbtRunQuickPolish(text);
    });
    jQuery(document).on('click', '#hbt-qp-replace', function() {
        hbtSetBody(jQuery('#hbt-qp-output').val(), 'replace');
        jQuery('#hbt-quick-polish-modal').modal('hide');
    });
    jQuery(document).on('click', '#hbt-qp-append', function() {
        hbtSetBody(jQuery('#hbt-qp-output').val(), 'append');
        jQuery('#hbt-quick-polish-modal').modal('hide');
    });

    // ── Layout toggle ──
    function hbtSetLayout(layout) {
        var $wrap = jQuery('#hbt-ai-wrap');
        $wrap.removeClass('hbt-layout-a hbt-layout-b');
        if (layout) $wrap.addClass('hbt-layout-' + layout);
        jQuery('.hbt-layout-btn').each(function() {
            var isActive = (jQuery(this).data('layout') || '') === (layout || '');
            jQuery(this).css({ background: isActive ? '#8e59c3' : '#f0f0f0', color: isActive ? '#fff' : '#555' });
        });
        try { localStorage.setItem('hbt_layout', layout || ''); } catch(e) {}
    }
    jQuery(document).on('click', '.hbt-layout-btn', function() {
        hbtSetLayout(jQuery(this).data('layout') || '');
    });
    // Restore saved layout
    (function() {
        var saved = '';
        try { saved = localStorage.getItem('hbt_layout') || ''; } catch(e) {}
        hbtSetLayout(saved);
    })();

    // Keep legacy FreeScout conversation pages in classic single-column mode.
    function hbtNormalizeLegacyComposePlacement() {
        var $wrap = jQuery('#hbt-ai-wrap');
        var $main = jQuery('#conv-layout.conv-new #conv-layout-main');
        if (!$wrap.length || !$main.length) return;
        if (!$main.find('#hbt-ai-wrap').length) {
            $wrap.appendTo($main);
        }
    }
    (function() {
        if (!jQuery('#conv-layout').length) return;
        try { localStorage.removeItem('hbt_layout'); } catch(e) {}
        jQuery('.hbt-layout-btn').parent().hide();
        hbtSetLayout('');
        hbtNormalizeLegacyComposePlacement();
        setTimeout(hbtNormalizeLegacyComposePlacement, 300);
        setTimeout(hbtNormalizeLegacyComposePlacement, 1200);
    })();

    // ── Auto-height buttons on all AI panel textareas ──
    (function() {
        var style = document.createElement('style');
        style.textContent =
            '.hbt-ta-wrap{position:relative;display:block;}'
            + '.hbt-fit-btn{'
            +   'position:absolute;bottom:6px;right:8px;'
            +   'background:rgba(255,255,255,0.85);border:1px solid #ddd;border-radius:4px;'
            +   'padding:1px 6px;font-size:10px;color:#999;cursor:pointer;line-height:1.6;'
            +   'opacity:0;transition:opacity 0.15s;z-index:2;'
            +   'backdrop-filter:blur(2px);'
            + '}'
            + '.hbt-ta-wrap:hover .hbt-fit-btn{opacity:1;}'
            + '.hbt-fit-btn:hover{background:#fff;color:#555;border-color:#bbb;}'
            + '#hbt-ai-wrap textarea{transition:height 0.2s ease;}';
        document.head.appendChild(style);

        function wrapTextarea($ta) {
            if ($ta.parent().hasClass('hbt-ta-wrap')) return;
            $ta.wrap('<div class="hbt-ta-wrap"></div>');
            var $btn = jQuery('<button type="button" class="hbt-fit-btn" title="Fit to content">&#8597; fit</button>');
            $ta.parent().append($btn);
        }

        function fitHeight($ta) {
            var el = $ta[0];
            var current = $ta.height();
            $ta.css('height', 'auto');
            var target = Math.max(el.scrollHeight, 60);
            $ta.css('height', current + 'px');
            $ta.animate({ height: target + 'px' }, 200);
        }

        function initButtons() {
            jQuery('#hbt-ai-wrap textarea').each(function() {
                wrapTextarea(jQuery(this));
            });
        }

        jQuery(document).on('click', '.hbt-fit-btn', function() {
            fitHeight(jQuery(this).siblings('textarea'));
        });

        // Init after panel renders
        setTimeout(initButtons, 800);
        setTimeout(initButtons, 2500);
    })();

})();
            <?php
        }, 20);
    }
}
