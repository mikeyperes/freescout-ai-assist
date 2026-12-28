// Manage the logs page controls.
(function() {
    if (!document.getElementById('hbt-copy-last-error')) return;
    // Find last error ID for "Copy Last Error" button
    var lastErrorId = Number(document.getElementById('hbt-copy-last-error').dataset.lastError);
    var copyBtn = document.getElementById('hbt-copy-last-error');
    if (lastErrorId && copyBtn) {
        copyBtn.style.display = 'inline-block';
        copyBtn.addEventListener('click', function() {
            copyLogToClipboard(lastErrorId);
        });
    }

    // copy Log To Clipboard.
    function copyLogToClipboard(id) {
        var el = document.querySelector('#hbt-clip-' + id + ' .hbt-clip-data');
        if (!el) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(el.value).then(function() {
                showFloatingAlert('success', 'Copied to clipboard.');
            }).catch(function() {
                fallbackCopy(el);
            });
        } else {
            fallbackCopy(el);
        }
    }

    // fallback Copy.
    function fallbackCopy(el) {
        el.style.position = 'fixed';
        el.style.left = '0';
        el.style.top = '0';
        el.select();
        try {
            document.execCommand('copy');
            showFloatingAlert('success', 'Copied to clipboard.');
        } catch(e) {
            showFloatingAlert('error', 'Copy failed — please copy manually.');
        }
        el.style.position = 'absolute';
        el.style.left = '-9999px';
    }

    // Expand/collapse detail rows
    document.addEventListener('click', function(e) {
        var expandBtn = e.target.closest('.hbt-log-expand');
        if (expandBtn) {
            var id = expandBtn.dataset.id;
            var row = document.getElementById('hbt-detail-' + id);
            if (!row) return;
            var visible = row.style.display !== 'none';
            row.style.display = visible ? 'none' : 'table-row';
            expandBtn.querySelector('i').className = visible ? 'glyphicon glyphicon-expand' : 'glyphicon glyphicon-collapse-up';
        }

        var copyBtn = e.target.closest('.hbt-log-copy');
        if (copyBtn) {
            copyLogToClipboard(copyBtn.dataset.id);
        }
    });
})();
