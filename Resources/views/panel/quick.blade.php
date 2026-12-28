{{-- panel quick presentation. --}}
<div id="hbt-quick-polish-modal" class="modal fade hc-ui" tabindex="-1" role="dialog">
  <div class="modal-dialog" style="max-width:640px;width:100%;">
    <div class="modal-content">
      <div class="modal-header" style="background:var(--hc-surface-alt);border-bottom:1px solid var(--hc-border);">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title" style="color:var(--hc-accent);font-size:16px;">
          <i class="glyphicon glyphicon-education" style="margin-right:8px;"></i>Polish Email
          <span id="hbt-qp-provider-badge" style="font-size:11px;font-weight:400;color:var(--hc-muted);margin-left:8px;"></span>
        </h4>
      </div>
      <div class="modal-body">
        <div id="hbt-qp-loading" style="text-align:center;padding:30px 20px;">
          <div style="font-size:28px;color:var(--hc-accent);margin-bottom:10px;">&#10024;</div>
          <p style="margin:0;color:var(--hc-muted);font-size:13px;">Polishing your email...</p>
        </div>
        <div id="hbt-qp-result" style="display:none;">
          <div id="hbt-qp-commentary-wrap" style="display:none;margin-bottom:14px;">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;">AI Commentary <span style="font-weight:400;font-style:italic;text-transform:none;">(read-only)</span></div>
            <textarea id="hbt-qp-commentary" class="form-control" rows="3" readonly style="font-size:13px;background:var(--hc-surface);color:var(--hc-muted);resize:vertical;border-color:var(--hc-muted);"></textarea>
          </div>
          <div>
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-accent);margin-bottom:4px;">Polished Email <span style="font-weight:400;font-style:italic;text-transform:none;color:var(--hc-muted);">(editable)</span></div>
            <textarea id="hbt-qp-output" class="form-control" rows="10" style="font-size:14px;border-color:var(--hc-muted);resize:vertical;"></textarea>
          </div>
        </div>
        <div id="hbt-qp-error" class="alert alert-danger" style="display:none;margin:0;"></div>
      </div>
      <div class="modal-footer" id="hbt-qp-footer" style="display:none;background:var(--hc-surface-alt);border-top:1px solid var(--hc-border);">
        <button type="button" class="btn btn-success" id="hbt-qp-replace" style="font-weight:600;">&#8595; Update Email</button>
        <button type="button" class="btn btn-default" id="hbt-qp-append">&#8595; Append</button>
        <button type="button" class="btn btn-default" id="hbt-qp-retry" style="color:var(--hc-accent);border-color:var(--hc-muted);" title="Re-polish the current AI output (after your edits)">&#8635; Re-polish</button>
        <button type="button" class="btn btn-default" id="hbt-qp-respin" style="color:var(--hc-text);border-color:var(--hc-muted);" title="Start over from the original email body">&#8617; Respin</button>
        <button type="button" class="btn btn-link" data-dismiss="modal" style="color:var(--hc-muted);">Cancel</button>
      </div>
    </div>
  </div>
</div>
