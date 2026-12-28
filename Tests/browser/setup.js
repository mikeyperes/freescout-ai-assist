// Emulate only host helpers and provider responses, with all requests blocked by CSP.
const calls = [];
window.onerror = message => { document.body.dataset.error = String(message); };
window.getGlobalAttr = () => 1;
window.showFloatingAlert = () => {};
jQuery.ajax = options => {
    calls.push([options.type, new URL(options.url).pathname, options.data.provider, options.data.model]);
    options.success({status:'success', _email:'Example reply', _tokens:{in:2,out:2}, _cost:0});
};
