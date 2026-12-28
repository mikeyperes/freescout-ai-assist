// AI Assist — editor.
// ── HexawebAIAssist ──
    if (window._hbtAiBound) return;
    window._hbtAiBound = true;

    var _hbtCfgEl = document.getElementById('hbt-ai-config');
    if (!_hbtCfgEl) return; // panel not present on this page
    var _hbtCfg = JSON.parse(_hbtCfgEl.textContent || _hbtCfgEl.innerHTML || '{}');
    var _hbtProvider = _hbtCfg.defaultProvider;
    var _hbtToken = jQuery('meta[name="csrf-token"]').attr('content');


    // Helper: get/set reply body (FreeScout uses Summernote on #body)
    // Get Body.
    function hbtGetBody() {
        var $b = jQuery('#body');
        if ($b.length && $b.data('summernote')) {
            return $b.summernote('code') || '';
        }
        return $b.val() || '';
    }
    // Set Body.
    function hbtSetBody(text, mode) {
        var $b = jQuery('#body');
        // Convert plain text to HTML (preserve newlines)
        var html = '<p>' + text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n\n/g,'</p><p>').replace(/\n/g,'<br>') + '</p>';
        if ($b.length && $b.data('summernote')) {
            if (mode === 'replace') {
                // Keep signature block if present, put AI text before it
                var current = $b.summernote('code') || '';
                var sigMatch = current.match(/(<(?:div|p)[^>]*id=["']hbt-signature-block["'][^>]*>[\s\S]*$)/i);
                if (sigMatch) {
                    $b.summernote('code', html + sigMatch[1]);
                } else {
                    $b.summernote('code', html);
                }
            } else {
                var existing = $b.summernote('code') || '';
                var sigMatch2 = existing.match(/([\s\S]*?)(<(?:div|p)[^>]*id=["']hbt-signature-block["'][^>]*>[\s\S]*$)/i);
                if (sigMatch2) {
                    $b.summernote('code', sigMatch2[1] + html + sigMatch2[2]);
                } else {
                    $b.summernote('code', existing + html);
                }
            }
        } else {
            if (mode === 'replace') {
                $b.val(text);
            } else {
                var cur = $b.val();
                $b.val(cur ? cur + '\n\n' + text : text);
            }
            $b.trigger('change');
        }
        showFloatingAlert('success', 'Imported to reply.');
    }

    // Update provider button styles and model selectors
    // Change only the active model selector and pressed state.
    // Update Provider.
    function hbtUpdateProvider() {
        jQuery('.hbt-provider-btn').each(function() {
            jQuery(this).attr('aria-pressed', String(jQuery(this).data('provider') === _hbtProvider));
        });
        jQuery('[data-model-for]').each(function() {
            jQuery(this).toggle(jQuery(this).data('model-for') === _hbtProvider);
        });
    }

    // Provider switch
    jQuery(document).on('click', '.hbt-provider-btn', function() {
        _hbtProvider = jQuery(this).data('provider');
        hbtUpdateProvider();
    });

    // Action tab switch — active tab: white bg, dark text; inactive: grey bg, muted text
    // Set Active Tab.
    function hbtSetActiveTab(action) {
        jQuery('.hbt-action-tab').each(function() {
            var isActive = jQuery(this).data('action') === action;
            jQuery(this).css({ background: isActive ? 'var(--hc-surface)' : 'var(--hc-surface-alt)', color: isActive ? 'var(--hc-text)' : 'var(--hc-muted)', fontWeight: isActive ? '700' : '600' });
        });
        jQuery('#hbt-panel-compose, #hbt-panel-templates, #hbt-panel-polish, #hbt-panel-instructions').hide();
        jQuery('#hbt-panel-' + action).show();
    }
    // Set initial active tab
    hbtSetActiveTab(jQuery('.hbt-action-tab').first().data('action'));

    jQuery(document).on('click', '.hbt-action-tab', function() {
        hbtSetActiveTab(jQuery(this).data('action'));
    });

    // Read the provider selector shared by the editor tabs.
    // Get Model.
    function hbtGetModel() {
        return jQuery('.hbt-model-' + _hbtProvider).val() || _hbtCfg.models[_hbtProvider];
    }
