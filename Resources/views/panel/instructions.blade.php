{{-- panel instructions presentation. --}}
  <!-- Panel: Instructions -->
  <div id="hbt-panel-instructions" class="hbt-ai-panel" style="display:none;border:1px solid var(--hc-border);border-radius:4px 0 4px 4px;background:var(--hc-surface-alt);">

    <div style="padding:16px 18px 0;">
      <p style="margin:0 0 14px;font-size:13px;color:var(--hc-text);line-height:1.6;">A quick reference for everything in the AI Assist panel.</p>
    </div>

    <!-- Provider & Model -->
    <div style="padding:0 18px 14px;border-bottom:1px solid var(--hc-border);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:13px;flex-shrink:0;">&#9889;</span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">AI Provider &amp; Model</span>
      </div>
      <p style="margin:0 0 6px;font-size:13px;color:var(--hc-text);">Use the <strong>{{ implode(' / ', $providers) }}</strong> buttons at the top to pick your AI engine. The <strong>model dropdown</strong> next to it selects the specific version.</p>
      <ul style="margin:0;padding-left:20px;font-size:13px;color:var(--hc-text);">
        @foreach($providers as $key => $label)
          <li style="margin-bottom:3px;"><strong>{{ $label }}</strong> — {{ $display[$key]['description'] }}</li>
        @endforeach
      </ul>
      <p style="margin:6px 0 0;font-size:12px;color:var(--hc-muted);">Your credit balance is shown in the AI Requests log below the conversation thread.</p>
    </div>

    <!-- Compose -->
    <div style="padding:14px 18px;border-bottom:1px solid var(--hc-border);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-pencil"></i></span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">Compose Tab — Write a reply from scratch</span>
      </div>
      <ol style="margin:0;padding-left:20px;font-size:13px;color:var(--hc-text);line-height:1.8;">
        <li>Type your instructions in plain English — e.g. <em>"Politely explain we need 2 more business days."</em></li>
        <li>Check <strong>Include conversation context</strong> if the AI should read the prior messages.</li>
        <li>Click <strong>Generate Reply</strong>.</li>
        <li>Review the <strong>Email Content</strong> box, then click <strong>Use as Reply</strong> or <strong>Append</strong>.</li>
      </ol>
    </div>

    <!-- Templates -->
    <div style="padding:14px 18px;border-bottom:1px solid var(--hc-border);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-list-alt"></i></span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">Templates Tab — Use a saved prompt</span>
      </div>
      <ol style="margin:0;padding-left:20px;font-size:13px;color:var(--hc-text);line-height:1.8;">
        <li>Select a template from the dropdown — its full prompt previews below the selector.</li>
        <li>Optionally add extra instructions to fine-tune for this conversation.</li>
        <li>Click <strong>Apply Template</strong>.</li>
        <li>Review the output, then <strong>Use as Reply</strong> or <strong>Append</strong>.</li>
      </ol>
      <p style="margin:8px 0 0;font-size:12px;color:var(--hc-muted);">Manage your templates at <a href="{{ url('/hexaweb/ai/templates') }}" target="_blank" style="color:var(--hc-accent);">AI Templates &#8599;</a>. Templates marked <em>Admin only</em> are hidden from regular users.</p>
    </div>

    <!-- Grammar -->
    <div style="padding:14px 18px;border-bottom:1px solid var(--hc-border);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-text-background"></i></span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">Grammar button — Correct what you wrote</span>
      </div>
      <ol style="margin:0;padding-left:20px;font-size:13px;color:var(--hc-text);line-height:1.8;">
        <li>Write in the <strong>reply editor</strong>. Select a part to correct only that part.</li>
        <li>Click <strong>Grammar</strong> in the editor's bar and choose a style.</li>
        <li>Look at the marked changes, then <strong>Use this</strong> or <strong>Keep mine</strong>.</li>
        <li><strong>Undo</strong> puts your own words back.</li>
      </ol>
    </div>

    <!-- Context checkbox -->
    <div style="padding:14px 18px;border-bottom:1px solid var(--hc-border);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-comment"></i></span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">Include Conversation Context</span>
      </div>
      <ul style="margin:0;padding-left:20px;font-size:13px;color:var(--hc-text);line-height:1.8;">
        <li><strong>None</strong> — AI only sees your instructions. Best for generic replies.</li>
        <li><strong>Email body only</strong> — sends the current text in the reply editor. Useful when you've started a draft and want the AI to work from it.</li>
        <li><strong>Last 10 conversation messages</strong> — sends the full thread history. Best for contextually relevant replies.</li>
      </ul>
    </div>

    <!-- Commentary vs Email -->
    <div style="padding:14px 18px;border-bottom:1px solid var(--hc-border);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-th-list"></i></span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">AI Commentary vs. Email Content</span>
      </div>
      <p style="margin:0 0 6px;font-size:13px;color:var(--hc-text);">When structured output is enabled (see <a href="{{ url('/hexaweb/ai/settings') }}" target="_blank" style="color:var(--hc-accent);">Format Rules &#8599;</a>), each response is split into two sections:</p>
      <ul style="margin:0;padding-left:20px;font-size:13px;color:var(--hc-text);">
        <li style="margin-bottom:3px;"><strong>AI Commentary</strong> — The AI's notes and reasoning. Read-only, greyed. Never imported into your reply.</li>
        <li><strong>Email Content</strong> — The actual email body. Editable. This is what gets imported.</li>
      </ul>
    </div>

    <!-- Signatures -->
    <div style="padding:14px 18px;">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
        <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--hc-accent);color:var(--hc-on-accent);font-size:12px;flex-shrink:0;"><i class="glyphicon glyphicon-user"></i></span>
        <span style="font-size:13px;font-weight:700;color:var(--hc-text);">Signatures</span>
      </div>
      <p style="margin:0;font-size:13px;color:var(--hc-text);">Your email signature is auto-inserted at the bottom of the reply editor. The AI <strong>never overwrites it</strong> — all generated content is placed above the signature block. Use the signature toolbar to switch signatures.</p>
    </div>

  </div>
