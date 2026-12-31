// AI Assist — import.
    // ── Import buttons ──
    jQuery(document).on('click', '.hbt-import-btn', function() {
        hbtSetBody(jQuery('.hbt-output').val(), jQuery(this).data('mode'));
    });
    jQuery(document).on('click', '.hbt-import-tpl-btn', function() {
        hbtSetBody(jQuery('.hbt-output-tpl').val(), jQuery(this).data('mode'));
    });

    // ── Clear buttons ──
    jQuery(document).on('click', '.hbt-clear-btn', function() {
        jQuery('.hbt-output').val('');
        jQuery('#hbt-panel-compose .hbt-output-result').hide();
        jQuery('#hbt-panel-compose .hbt-output-placeholder').show();
    });
    jQuery(document).on('click', '.hbt-clear-tpl-btn', function() {
        jQuery('.hbt-output-tpl').val('');
        jQuery('#hbt-panel-templates .hbt-output-tpl-result').hide();
        jQuery('#hbt-panel-templates .hbt-output-tpl-placeholder').show();
    });
