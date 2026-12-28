// AI Assist — compose.
    // ── Inject subject / To from any AI response ──
    // Inject Subject To.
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
