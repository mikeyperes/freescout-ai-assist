{{-- panel templates presentation. --}}
  <!-- Panel: Templates -->
  <div id="hbt-panel-templates" class="hbt-ai-panel hbt-layout-panel" style="display:none;border:1px solid var(--hc-border);border-radius:0 4px 4px 4px;background:var(--hc-surface);">
    <div class="hbt-panel-inner">

      <!-- INPUT SECTION -->
      <div class="hbt-input-section">
        <div style="padding:12px 16px;border-bottom:1px solid var(--hc-border);">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:7px;">Template</div>
          <select class="form-control hbt-template-select" style="font-size:13px;border-color:var(--hc-muted);">
            <option value="">— Select template —</option>
            @foreach($groups as $label => $items)
              <optgroup label="{{ $label }}">
                @foreach($items as $item)
                  <option value="{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
          <p style="margin:5px 0 0;font-size:12px;color:var(--hc-muted);">Select a template to preview its prompt. <a href="{{ url('/hexaweb/ai/templates') }}" target="_blank" style="color:var(--hc-accent);">Manage &#8599;</a></p>
          <div class="hbt-tpl-preview" style="display:none;margin-top:8px;border:1px solid var(--hc-border);border-radius:4px;overflow:visible;">
            <div style="padding:8px 10px;background:var(--hc-surface-alt);border-radius:4px 4px 0 0;">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Template Prompt</div>
              <pre class="hbt-tpl-preview-text" style="margin:0;font-size:12px;white-space:pre-wrap;word-break:break-word;color:var(--hc-text);background:transparent;border:none;padding:0;overflow:visible;"></pre>
            </div>
            <div class="hbt-tpl-preview-instructions" style="display:none;padding:8px 10px;background:var(--hc-surface-alt);border-top:1px dashed var(--hc-border);">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Template Baseline Instructions <span style="font-weight:400;color:var(--hc-muted);text-transform:none;">(lower precedence)</span></div>
              <pre class="hbt-tpl-preview-instructions-text" style="margin:0;font-size:12px;white-space:pre-wrap;word-break:break-word;color:var(--hc-muted);background:transparent;border:none;padding:0;overflow:visible;"></pre>
            </div>
          </div>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid var(--hc-border);">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Email-Specific Instructions <span style="font-weight:400;color:var(--hc-muted);text-transform:none;">(override — higher precedence)</span></div>
          <div style="font-size:11px;color:var(--hc-muted);margin-bottom:6px;">These override template instructions for this reply only.</div>
          <textarea class="form-control hbt-template-extra" rows="6"
            placeholder="e.g. Keep it under 3 sentences. Address the customer by first name. Mention the refund will take 5 days."
            style="font-size:13px;resize:vertical;border-color:var(--hc-muted);"></textarea>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid var(--hc-border);background:var(--hc-surface);">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:7px;">Context</div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="margin:0;cursor:pointer;color:var(--hc-text);display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-tpl" class="hbt-context-mode-tpl" value="off" style="margin:0;">
              <span>None</span>
            </label>
            <label style="margin:0;cursor:pointer;color:var(--hc-text);display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-tpl" class="hbt-context-mode-tpl" value="body_only" style="margin:0;">
              <span>Email body only</span>
            </label>
            <label style="margin:0;cursor:pointer;color:var(--hc-text);display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-tpl" class="hbt-context-mode-tpl" value="threads" checked style="margin:0;">
              <span>Last 10 messages</span>
            </label>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--hc-border);">
          <button type="button" class="btn btn-primary hbt-template-btn" style="padding:7px 22px;font-size:13px;font-weight:600;">
            &#9889; Apply Template
          </button>
          <div class="hbt-request-log-tpl" style="display:none;margin-top:10px;"></div>
        </div>
        <div style="padding:10px 16px;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;display:flex;justify-content:space-between;align-items:center;">
            <span>Request sent to AI</span>
            <span class="hbt-lp-chars-tpl" style="font-weight:400;color:var(--hc-muted);font-size:10px;"></span>
          </div>
          <textarea class="hbt-lp-tpl form-control" readonly rows="24" style="font-family:monospace;font-size:11px;background:var(--hc-surface-alt);color:var(--hc-muted);border:none;border-radius:4px;resize:vertical;min-height:320px;"></textarea>
        </div>
      </div>

      <!-- OUTPUT SECTION (always visible) -->
      <div class="hbt-output-section hbt-output-tpl-wrap">
        <div class="hbt-output-tpl-placeholder" style="padding:40px 20px;text-align:center;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <i class="glyphicon glyphicon-flash" style="font-size:32px;color:var(--hc-muted);display:block;margin-bottom:12px;"></i>
          <p style="margin:0;font-size:13px;color:var(--hc-muted);">Click <strong>Apply Template</strong> to see the result here.</p>
        </div>
        <div class="hbt-output-tpl-result" style="display:none;padding:12px 16px;">
          <div class="hbt-commentary-tpl-wrap" style="display:none;margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea class="form-control hbt-commentary-tpl" rows="3" readonly style="font-size:13px;background:var(--hc-surface);color:var(--hc-muted);resize:vertical;border-color:var(--hc-muted);"></textarea>
          </div>
          <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Email Content <span style="font-weight:400;font-style:italic;text-transform:none;color:var(--hc-muted);">(editable)</span></div>
            <textarea class="form-control hbt-output-tpl" rows="10" style="font-size:14px;background:var(--hc-surface);border-color:var(--hc-muted);"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm hbt-import-tpl-btn" data-mode="replace" style="font-weight:600;">&#8595; Use as Reply</button>
            <button type="button" class="btn btn-default btn-sm hbt-import-tpl-btn" data-mode="append">&#8595; Append</button>
            <button type="button" class="btn btn-link btn-sm hbt-clear-tpl-btn" style="color:var(--hc-muted);font-size:12px;">&#10005; Clear</button>
          </div>
        </div>
      </div>

    </div>
  </div>
