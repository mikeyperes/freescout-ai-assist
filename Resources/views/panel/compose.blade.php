{{-- panel compose presentation. --}}
  <!-- Panel: Compose -->
  <div id="hbt-panel-compose" class="hbt-ai-panel hbt-layout-panel" style="border:1px solid var(--hc-border);border-radius:0 4px 4px 4px;background:var(--hc-surface);">
    <div class="hbt-panel-inner">

      <!-- INPUT SECTION -->
      <div class="hbt-input-section">
        <div style="padding:12px 16px;border-bottom:1px solid var(--hc-border);">
          <textarea class="form-control hbt-compose-input" rows="12"
            placeholder="Tell the AI what to write — e.g. &quot;Write a friendly reply letting the customer know we need 2 more business days.&quot;"
            style="font-size:14px;resize:vertical;border-color:var(--hc-muted);min-height:160px;"></textarea>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid var(--hc-border);background:var(--hc-surface);">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:7px;">Context</div>
          <div style="display:flex;flex-direction:column;gap:5px;">
            <label style="margin:0;cursor:pointer;color:var(--hc-text);display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-compose" class="hbt-context-mode" value="off" style="margin:0;">
              <span>None</span>
            </label>
            <label style="margin:0;cursor:pointer;color:var(--hc-text);display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-compose" class="hbt-context-mode" value="body_only" style="margin:0;">
              <span>Email body only</span>
            </label>
            <label style="margin:0;cursor:pointer;color:var(--hc-text);display:flex;align-items:center;gap:7px;font-size:12px;">
              <input type="radio" name="hbt-context-compose" class="hbt-context-mode" value="threads" checked style="margin:0;">
              <span>Last 10 messages</span>
            </label>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--hc-border);">
          <button type="button" class="btn btn-primary hbt-compose-btn" style="padding:7px 22px;font-size:13px;font-weight:600;">
            &#9889; Generate Reply
          </button>
          <div class="hbt-request-log" style="display:none;margin-top:10px;"></div>
        </div>
        <div style="padding:10px 16px;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;display:flex;justify-content:space-between;align-items:center;">
            <span>Request sent to AI</span>
            <span class="hbt-lp-chars-compose" style="font-weight:400;color:var(--hc-muted);font-size:10px;"></span>
          </div>
          <textarea class="hbt-lp-compose form-control" readonly rows="24" style="font-family:monospace;font-size:11px;background:var(--hc-surface-alt);color:var(--hc-muted);border:none;border-radius:4px;resize:vertical;min-height:320px;"></textarea>
        </div>
      </div>

      <!-- OUTPUT SECTION (always visible) -->
      <div class="hbt-output-section hbt-output-wrap">
        <div class="hbt-output-placeholder" style="padding:40px 20px;text-align:center;color:var(--hc-muted);height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <i class="glyphicon glyphicon-flash" style="font-size:32px;color:var(--hc-muted);display:block;margin-bottom:12px;"></i>
          <p style="margin:0;font-size:13px;color:var(--hc-muted);">Click <strong>Generate Reply</strong> to see the result here.</p>
        </div>
        <div class="hbt-output-result" style="display:none;padding:12px 16px;">
          <div class="hbt-commentary-wrap" style="display:none;margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea class="form-control hbt-commentary" rows="3" readonly style="font-size:13px;background:var(--hc-surface);color:var(--hc-muted);resize:vertical;border-color:var(--hc-muted);"></textarea>
          </div>
          <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Email Content <span style="font-weight:400;font-style:italic;text-transform:none;color:var(--hc-muted);">(editable)</span></div>
            <textarea class="form-control hbt-output" rows="10" style="font-size:14px;background:var(--hc-surface);border-color:var(--hc-muted);"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm hbt-import-btn" data-mode="replace" style="font-weight:600;">&#8595; Use as Reply</button>
            <button type="button" class="btn btn-default btn-sm hbt-import-btn" data-mode="append">&#8595; Append</button>
            <button type="button" class="btn btn-link btn-sm hbt-clear-btn" style="color:var(--hc-muted);font-size:12px;">&#10005; Clear</button>
          </div>
        </div>
      </div>

    </div>
  </div>
