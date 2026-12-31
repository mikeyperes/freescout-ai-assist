// FreeScout's own toolbar list, an offline answer for every request, and a place for the results.
var fs_conv_editor_toolbar = [
    ['style', ['bold', 'italic', 'underline', 'link', 'codeview']],
    ['actions', ['undo']],
];
const results = [];
const requests = [];
let offline = {};
window.onerror = function (message) { report('script error ' + message, false); };

// Keep one line for each check, readable from the finished page.
function report(name, ok) {
    results.push(ok);
    const row = document.createElement('li');
    row.dataset.ok = ok ? 'yes' : 'no';
    row.textContent = name;
    document.getElementById('results').appendChild(row);
}

// Answer the two grammar addresses the way the server does.
jQuery.ajax = function (request) {
    requests.push(request);
    const reply = jQuery.Deferred();
    reply.abort = function () { reply.reject({ status: 0, statusText: 'abort' }); };
    if (request.type !== 'POST') {
        reply.resolve(offline.status || { available: true, max_length: 20000, msg: '', styles: [
            { id: 'fix', label: 'Fix grammar' }, { id: 'clearer', label: 'Make it clearer' }, { id: 'shorter', label: 'Make it shorter' },
            { id: 'friendlier', label: 'Make it friendlier' }, { id: 'formal', label: 'Make it more formal' }
        ] });
    } else if (offline.failure) {
        reply.reject(offline.failure);
    } else if (!offline.wait) {
        reply.resolve(offline.answer);
    }
    offline.reply = reply;
    return reply;
};
