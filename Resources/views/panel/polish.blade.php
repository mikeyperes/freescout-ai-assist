{{-- panel polish presentation. --}}
  <!-- Panel: Polish -->
  <div id="hbt-panel-polish" class="hbt-ai-panel hbt-layout-panel" style="display:none;border:1px solid var(--hc-border);border-radius:0 4px 4px 4px;background:var(--hc-surface);">
    <div class="hbt-panel-inner">

      <!-- INPUT SECTION -->
      <div class="hbt-input-section">
        <div style="padding:12px 16px;border-bottom:1px solid var(--hc-border);background:var(--hc-surface-alt);">
          <div style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;background:var(--hc-border);border:1px solid var(--hc-border);border-radius:4px;">
            <span style="font-size:16px;line-height:1;">&#9997;</span>
            <div style="font-size:13px;color:var(--hc-text);line-height:1.5;">
              Type your reply in the <strong>reply editor below</strong>. Polish will read whatever is there and return an improved version.<br>
              <span style="font-size:12px;color:var(--hc-muted);">No draft yet? Use the <strong>Compose</strong> tab instead.</span>
            </div>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--hc-border);">
          <p style="margin:0 0 10px;font-size:13px;color:var(--hc-text);">The AI improves grammar, tone, and clarity while keeping your original meaning.</p>
          <button type="button" class="btn btn-primary hbt-polish-btn" style="padding:7px 22px;font-size:13px;font-weight:600;">
            &#10024; Polish Reply
          </button>
          <div class="hbt-request-log-polish" style="display:none;margin-top:10px;"></div>
        </div>
        <div style="padding:10px 16px;">
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;display:flex;justify-content:space-between;align-items:center;">
            <span>Request sent to AI</span>
            <span class="hbt-lp-chars-polish" style="font-weight:400;color:var(--hc-muted);font-size:10px;"></span>
          </div>
          <textarea class="hbt-lp-polish form-control" readonly rows="24" style="font-family:monospace;font-size:11px;background:var(--hc-surface-alt);color:var(--hc-muted);border:none;border-radius:4px;resize:vertical;min-height:320px;"></textarea>
        </div>
      </div>

      <!-- OUTPUT SECTION (always visible) -->
      <div class="hbt-output-section hbt-polish-output-wrap">
        <div class="hbt-polish-output-placeholder" style="padding:40px 20px;text-align:center;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <i class="glyphicon glyphicon-star" style="font-size:32px;color:var(--hc-muted);display:block;margin-bottom:12px;"></i>
          <p style="margin:0;font-size:13px;color:var(--hc-muted);">Click <strong>Polish Reply</strong> to see the result here.</p>
        </div>
        <div class="hbt-polish-output-result" style="display:none;padding:12px 16px;">
          <div class="hbt-commentary-polish-wrap" style="display:none;margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea class="form-control hbt-commentary-polish" rows="3" readonly style="font-size:13px;background:var(--hc-surface);color:var(--hc-muted);resize:vertical;border-color:var(--hc-muted);"></textarea>
          </div>
          <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Polished Email <span style="font-weight:400;font-style:italic;text-transform:none;color:var(--hc-muted);">(editable)</span></div>
            <textarea class="form-control hbt-polish-output" rows="10" style="font-size:14px;background:var(--hc-surface);border-color:var(--hc-muted);"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm hbt-polish-replace-btn" style="font-weight:600;">&#8595; Use as Reply</button>
            <button type="button" class="btn btn-default btn-sm hbt-polish-append-btn">&#8595; Append</button>
            <button type="button" class="btn btn-link btn-sm hbt-polish-clear-btn" style="color:var(--hc-muted);font-size:12px;">&#10005; Clear</button>
          </div>
        </div>
      </div>

    </div>
  </div>
