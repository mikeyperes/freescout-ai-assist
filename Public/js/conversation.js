// Handle request history controls without inline click attributes.
(function () {
    var history = document.getElementById('hbt-conv-logs');
    if (!history) return;

    // Preserve clipboard support on browsers without the async API.
    function fallbackCopy(el) {
        el.style.cssText = 'position:fixed;left:0;top:0;';
        el.select();
        try { document.execCommand('copy'); } finally { el.style.cssText = 'position:absolute;left:-9999px;'; }
    }

    // Toggle the details of the selected request only.
    history.addEventListener('click', function (event) {
        var button = event.target.closest('[data-hbt-detail]');
        var copy = event.target.closest('[data-hbt-copy]');
        if (button) {
            var row = document.getElementById('hbt-clog-det-' + button.dataset.hbtDetail);
            var open = row.style.display !== 'none';
            row.style.display = open ? 'none' : 'table-row';
            button.querySelector('i').className = open ? 'glyphicon glyphicon-expand' : 'glyphicon glyphicon-collapse-up';
        } else if (copy) {
            var el = document.getElementById('hbt-clog-clip-' + copy.dataset.hbtCopy);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(el.value).then(function () { showFloatingAlert('success', 'Copied.'); })
                    .catch(function () { fallbackCopy(el); });
            } else {
                fallbackCopy(el);
            }
        } else if (event.target.closest('#hbt-conv-logs-header') && !event.target.closest('[data-hbt-links]')) {
            var body = document.getElementById('hbt-conv-logs-body');
            var hidden = body.style.display === 'none';
            body.style.display = hidden ? 'block' : 'none';
            document.getElementById('hbt-conv-logs-chevron').style.transform = hidden ? 'rotate(180deg)' : 'rotate(0deg)';
        }
    });
    history.addEventListener('keydown', function (event) {
        if (event.target.id === 'hbt-conv-logs-header' && ['Enter',' '].includes(event.key)) {
            event.preventDefault();
            event.target.click();
        }
    });
})();
