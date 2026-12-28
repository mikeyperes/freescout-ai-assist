// AI Assist — apply-template.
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
