// AI Assist — polish.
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
