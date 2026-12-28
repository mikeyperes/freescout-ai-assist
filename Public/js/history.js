// AI Assist — history.
    // Helper: render a compact request log entry into a container
    // Show Log.
    function hbtShowLog(containerSel, r, durationMs, provider, model) {
        var $el = jQuery(containerSel);
        var label = (_hbtCfg.providers || {})[provider] || provider;
        var isErr = r.status !== 'success';
        var now = new Date().toLocaleString('en-US', { timeZone: _hbtCfg.timeZone, timeZoneName: 'short', hour12: true,
            year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' });
        var provColor = 'var(--hc-accent)';
        var borderColor = isErr ? 'var(--hc-tone-highlight)' : 'var(--hc-border)';
        var bg = 'var(--hc-surface-alt)';

        var costStr = '';
        if (r._cost !== undefined && r._cost !== null) {
            costStr = ' &nbsp;·&nbsp; $' + parseFloat(r._cost).toFixed(5);
        }
        var tokStr = '';
        if (r._tokens && (r._tokens.in || r._tokens.out)) {
            tokStr = ' &nbsp;·&nbsp; ' + (r._tokens.in||0) + ' in / ' + (r._tokens.out||0) + ' out';
        }

        var html = '<div style="border:1px solid ' + borderColor + ';border-radius:4px;background:' + bg + ';font-size:11px;font-family:monospace;">'
            + '<div style="display:flex;align-items:center;justify-content:space-between;padding:5px 8px;border-bottom:1px solid ' + borderColor + ';background:' + bg + ';flex-wrap:wrap;gap:4px;">'
            +   '<span style="font-weight:700;color:var(--hc-text);">' + (isErr ? '✗ ERROR' : '✓ OK') + '</span>'
            +   '<span style="color:var(--hc-muted);font-size:10px;">'
            +     '<span style="background:' + provColor + ';color:var(--hc-on-accent);padding:1px 5px;border-radius:2px;margin-right:4px;">' + hbtEscape(label) + '</span>'
            +     hbtEscape(model) + ' &nbsp;·&nbsp; ' + durationMs + 'ms' + costStr + tokStr + ' &nbsp;·&nbsp; ' + now
            +   '</span>'
            +   '<button type="button" class="hbt-log-copy-btn" style="border:none;background:transparent;cursor:pointer;color:var(--hc-muted);font-size:11px;padding:0 4px;" title="Copy to clipboard">&#128203;</button>'
            + '</div>';

        if (isErr) {
            html += '<div style="padding:6px 8px;color:var(--hc-accent);font-weight:700;">' + hbtEscape(r.msg || 'Unknown error') + '</div>';
        }

        html += '<div class="hbt-log-detail" style="display:none;padding:6px 8px;">'
            + '<div style="margin-bottom:4px;color:var(--hc-muted);">Response JSON:</div>'
            + '<pre style="background:var(--hc-surface-alt);color:' + (isErr ? 'var(--hc-tone-highlight)' : 'var(--hc-border)') + ';padding:8px;border-radius:3px;font-size:10px;max-height:180px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;">'
            + hbtEscape(r._raw || '(no raw response captured)')
            + '</pre></div>';

        html += '<div style="padding:3px 8px;border-top:1px solid ' + 'var(--hc-border)' + ';">'
            +   '<button type="button" class="hbt-log-toggle-btn" style="border:none;background:transparent;cursor:pointer;color:var(--hc-muted);font-size:10px;padding:2px 0;">&#9660; show response JSON</button>'
            + '</div></div>';

        $el.html(html).show();

        // store for copy
        $el.data('clip', '=== AI Request ===\nTime: ' + now + '\nProvider: ' + label + '\nModel: ' + model
            + '\nStatus: ' + (isErr ? 'ERROR' : 'OK') + '\nDuration: ' + durationMs + 'ms'
            + (r._cost !== undefined ? '\nCost: $' + parseFloat(r._cost).toFixed(6) : '')
            + (r._tokens ? '\nTokens: ' + (r._tokens.in||0) + ' in / ' + (r._tokens.out||0) + ' out' : '')
            + (isErr ? '\nError: ' + (r.msg || '') : '')
            + '\n\nResponse JSON:\n' + (r._raw || ''));
    }

    // Escape.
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
