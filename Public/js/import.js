// AI Assist — import.
    // ── Import buttons ──
    jQuery(document).on('click', '.hbt-import-btn', function() {
        hbtSetBody(jQuery('.hbt-output').val(), jQuery(this).data('mode'));
    });
    jQuery(document).on('click', '.hbt-import-tpl-btn', function() {
        hbtSetBody(jQuery('.hbt-output-tpl').val(), jQuery(this).data('mode'));
    });
    jQuery(document).on('click', '.hbt-polish-replace-btn', function() {
        hbtSetBody(jQuery('.hbt-polish-output').val(), 'replace');
    });
    jQuery(document).on('click', '.hbt-polish-append-btn', function() {
        hbtSetBody(jQuery('.hbt-polish-output').val(), 'append');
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
    jQuery(document).on('click', '.hbt-polish-clear-btn', function() {
        jQuery('.hbt-polish-output').val('');
        jQuery('#hbt-panel-polish .hbt-polish-output-result').hide();
        jQuery('#hbt-panel-polish .hbt-polish-output-placeholder').show();
    });
