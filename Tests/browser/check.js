// Check real layout and provider selection at both sides of the native breakpoint.
jQuery(function () {
    const panel = document.getElementById('hbt-ai-wrap');
    const input = panel.querySelector('.hbt-compose-input');
    const provider = panel.querySelector('.hbt-provider-btn');
    const config = JSON.parse(document.getElementById('hbt-ai-config').textContent);
    // Resolve system colors and theme aliases through the browser.
    function compare(element, property, tone) {
        const sample = document.createElement('span');
        panel.appendChild(sample);
        sample.style.color = 'var(--hc-' + tone + ')';
        const expected = getComputedStyle(sample).color;
        sample.remove();
        if (getComputedStyle(element)[property] !== expected) throw Error(property + ' ' + tone);
    }
    try {
        for (const [theme, styles] of Object.entries(palettes)) {
            document.getElementById('theme').textContent = styles;
            for (const mode of ['light','dark']) {
                document.documentElement.dataset.htMode = mode;
                document.documentElement.style.colorScheme = mode;
                const padding = window.innerWidth > 1100 ? '280px' : '0px';
                if (getComputedStyle(panel).paddingRight !== padding) throw Error('sidebar');
                if (panel.parentNode.id !== 'conv-layout' || !input.getBoundingClientRect().width) throw Error('position');
                compare(panel, 'backgroundColor', 'surface');
                compare(input, 'color', 'text');
                compare(input, 'backgroundColor', 'surface');
                compare(provider, 'backgroundColor', 'accent');
                compare(provider, 'color', 'on-accent');
                compare(panel.querySelector('.hbt-template-extra'), 'color', 'text');
                compare(panel.querySelector('.hbt-polish-output'), 'backgroundColor', 'surface');
                compare(panel.querySelector('.hbt-compose-btn'), 'color', 'on-accent');
                compare(document.querySelector('#hbt-qp-output'), 'color', 'text');
                document.body.setAttribute('data-' + theme + '-' + mode, 'ok');
            }
        }
        jQuery('[data-provider="gpt"]').trigger('click');
        if (!jQuery('.hbt-model-gpt').is(':visible') || jQuery('.hbt-model-claude').is(':visible')) throw Error('provider toggle');
        jQuery('.hbt-compose-input').val('Answer').trigger('input');
        jQuery('.hbt-compose-btn').trigger('click');
        jQuery('[data-action="templates"]').trigger('click');
        jQuery('.hbt-template-select').val('1').trigger('change');
        jQuery('.hbt-template-btn').trigger('click');
        jQuery('[data-provider="claude"]').trigger('click');
        jQuery('[data-action="polish"]').trigger('click');
        jQuery('.hbt-polish-btn').trigger('click');
        if (calls.length !== 3) throw Error('request count');
        ['compose','template','polish'].forEach((action,index) => {
            const [method,path,id,model] = calls[index];
            if (method !== 'POST' || path !== '/hexaweb/ai/' + action ||
                id !== (index === 2 ? 'claude' : 'gpt') || model !== config.models[id]) throw Error(action);
        });
        if (jQuery('.hbt-polish-output').val() !== 'Example reply') throw Error('result');
        document.body.dataset.actions = 'ok';
        // An error should appear in the panel without replacing the draft.
        const hint = 'The AI account is out of credits. Contact an administrator.';
        const originalDraft = jQuery('#body').val();
        jQuery.ajax = options => options.success({status:'error', msg:hint});
        jQuery('[data-action="compose"]').trigger('click');
        jQuery('.hbt-compose-btn').trigger('click');
        const log = jQuery('.hbt-request-log');
        if (!log.is(':visible') || !log.text().includes(hint) || jQuery('#body').val() !== originalDraft) {
            throw Error('staff hint');
        }
        document.body.dataset.hint = 'ok';
    } catch (error) {
        document.body.dataset.error = error.message;
    }
});
