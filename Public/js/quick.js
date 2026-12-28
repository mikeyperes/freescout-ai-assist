// AI Assist — quick.
    // ── Quick Polish button next to Send Reply ──
    // Inject Polish Btn.
    function hbtInjectPolishBtn() {
        if (!_hbtCfg.tabs.polish || jQuery('.btn-hbt-quick-polish').length) return;
        var $group = jQuery('.btn-group-send');
        if (!$group.length) return;
        var $btn = jQuery('<button type="button" class="btn btn-default btn-hbt-quick-polish hc-ui" style="margin-right:6px;border-color:var(--hc-muted);color:var(--hc-accent);" title="Polish email with AI">&#10024; Polish</button>');
        $group.before($btn);
    }
    jQuery(document).ready(function() {
        hbtInjectPolishBtn();
        setTimeout(hbtInjectPolishBtn, 600);
        setTimeout(hbtInjectPolishBtn, 2000);
    });

    // Run Quick Polish.
    function hbtRunQuickPolish(text) {
        var provider = _hbtCfg.defaultProvider;
        var model = jQuery('.hbt-model-' + provider).val() || _hbtCfg.models[provider];
        var provColor = 'var(--hc-accent)';
        jQuery('#hbt-qp-provider-badge').html(
            '<span style="background:' + provColor + ';color:var(--hc-on-accent);padding:1px 7px;border-radius:3px;font-weight:700;font-size:11px;">'
            + provider.toUpperCase() + '</span> ' + hbtEscape(model)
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
