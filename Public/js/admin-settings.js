// Manage the settings page controls.
(function () {
if (!document.getElementById('hbt-load-default')) return;
var _hbtDefaultFormat = 'Respond using the following XML format — do not deviate:\n\n<response>\n  <commentary>Your notes, observations, or explanation about your response. Can be empty.</commentary>\n  <email>The email body text only. No subject line. No sign-off unless it is already in the instructions.</email>\n</response>\n\nReturn only the XML block. No text before or after it.';

document.getElementById('hbt-load-default').addEventListener('click', function() {
    document.getElementById('hbt-format-instructions').value = _hbtDefaultFormat;
});

var clearBtn = document.getElementById('hbt-clear-instructions');
if (clearBtn) {
    clearBtn.addEventListener('click', function() {
        document.getElementById('hbt-format-instructions').value = '';
    });
}
})();
