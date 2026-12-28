// AI Assist — templates.
    // ── Template preview on select ──
    jQuery(document).on('change', '.hbt-template-select', function() {
        var id = parseInt(jQuery(this).val(), 10);
        var $preview = jQuery('.hbt-tpl-preview');
        if (id && !_hbtCfg.templates[id]) {
            $preview.hide();
            jQuery.getJSON(_hbtCfg.detailUrl + '/' + id).done(function (item) {
                _hbtCfg.templates[id] = item;
                var selection = jQuery('.hbt-template-select');
                if (Number(selection.val()) === id) selection.trigger('change');
            }).fail(function () {
                showFloatingAlert('error', 'Template preview unavailable.');
            });
            return;
        }
        if (id && _hbtCfg.templates[id]) {
            var tpl = _hbtCfg.templates[id];
            jQuery('.hbt-tpl-preview-text').text(tpl.prompt || '');
            if (tpl.instructions) {
                jQuery('.hbt-tpl-preview-instructions-text').text(tpl.instructions);
                jQuery('.hbt-tpl-preview-instructions').show();
            } else {
                jQuery('.hbt-tpl-preview-instructions').hide();
            }
            $preview.show();
        } else {
            $preview.hide();
        }
    });
