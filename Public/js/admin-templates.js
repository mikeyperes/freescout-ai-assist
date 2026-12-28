// Manage the templates page controls.
// Open Edit.
function hbtOpenEdit(id) {
    jQuery('[id^="tpl-edit-"]').hide();
    jQuery('[id^="tpl-success-"]').hide();
    jQuery('#tpl-edit-' + id).show();
    jQuery('#hbt-add-new-panel').hide();
    var url = new URL(window.location.href);
    url.searchParams.set('edit', id);
    history.pushState(null, '', url);
}

// Close Edit.
function hbtCloseEdit(id) {
    jQuery('#tpl-edit-' + id).hide();
    jQuery('#hbt-add-new-panel').show();
    var url = new URL(window.location.href);
    url.searchParams.delete('edit');
    history.pushState(null, '', url);
}

jQuery(document).on('click', '.hbt-edit-btn', function() {
    hbtOpenEdit(jQuery(this).data('id'));
});

jQuery(document).on('click', '.hbt-cancel-btn', function() {
    hbtCloseEdit(jQuery(this).data('id'));
});

// Restore edit state on load/refresh
(function() {
    var params = new URLSearchParams(window.location.search);
    var editId = parseInt(params.get('edit'), 10);
    if (editId && jQuery('#tpl-edit-' + editId).length) {
        hbtOpenEdit(editId);
        setTimeout(function() {
            var $row = jQuery('#tpl-edit-' + editId);
            if ($row.length) {
                jQuery('html, body').animate({ scrollTop: $row.offset().top - 80 }, 300);
            }
        }, 100);
    }
})();

jQuery(document).on('click', '.hbt-create-new-btn', function() {
    jQuery('[id^="tpl-edit-"]').hide();
    jQuery('#hbt-add-new-panel').show();
    var url = new URL(window.location.href);
    url.searchParams.delete('edit');
    history.pushState(null, '', url);
    jQuery('html, body').animate({ scrollTop: jQuery('#hbt-add-new-panel').offset().top - 20 }, 200);
});

jQuery(document).on('submit', '.hbt-edit-form', function(e) {
    e.preventDefault();
    var $form = jQuery(this);
    var id = $form.data('id');
    var $btn = $form.find('button[type="submit"]');
    var $success = jQuery('#tpl-success-' + id);
    $btn.prop('disabled', true).text('Saving...');
    $success.hide();
    jQuery.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: $form.serialize(),
        success: function() {
            $success.show();
            $btn.prop('disabled', false).text('Save');
            setTimeout(function() { $success.fadeOut(); }, 4000);
        },
        error: function() {
            $btn.prop('disabled', false).text('Save');
            alert('Save failed. Please try again.');
        }
    });
});
