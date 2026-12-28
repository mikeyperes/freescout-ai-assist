// AI Assist — preview.
    // ── Live prompt assembly ──
    // Build Context Text.
    function hbtBuildContextText(mode) {
        if (mode === 'threads') {
            return _hbtCfg.threadsContext || '';
        }
        if (mode === 'body_only') {
            var body = hbtGetBody();
            // strip HTML tags for plain text display
            var tmp = document.createElement('div');
            tmp.innerHTML = body;
            var plain = (tmp.textContent || tmp.innerText || '').trim();
            if (plain) return '--- Current email draft ---\n' + plain + '\n--- End draft ---';
        }
        return '';
    }

    var RESPONSE_FORMAT_INSTRUCTION = _hbtCfg.formatSchema;

    // Get System Prompt.
    function hbtGetSystemPrompt() {
        return _hbtCfg.systems[_hbtProvider] || "";
    }

    // Get Body Text.
    function hbtGetBodyText() {
        var tmp = document.createElement('div');
        tmp.innerHTML = hbtGetBody();
        return (tmp.textContent || tmp.innerText || '').trim();
    }

    // Assemble Prompt.
    function hbtAssemblePrompt(action) {
        var sections = [];
        var fmt      = _hbtCfg.formatInstructions || '';
        var sysPrm   = hbtGetSystemPrompt();
        var bodyTxt  = hbtGetBodyText();

        if (sysPrm) sections.push('=== SYSTEM PROMPT ===\n' + sysPrm);

        if (action === 'compose') {
            var cMode = jQuery('input[name="hbt-context-compose"]:checked').val() || 'threads';
            var inst  = (jQuery('.hbt-compose-input').val() || '').trim();
            sections.push('=== TASK ===\nWrite a customer support email reply.' + (inst ? '\n' + inst : ''));
            if (bodyTxt) sections.push('=== CURRENT EMAIL DRAFT ===\n' + bodyTxt);
            var ctx = hbtBuildContextText(cMode);
            if (ctx) sections.push('=== CONVERSATION CONTEXT ===\n' + ctx);
        } else if (action === 'template') {
            var cModeTpl = jQuery('input[name="hbt-context-tpl"]:checked').val() || 'threads';
            var tplId    = parseInt(jQuery('.hbt-template-select').val(), 10);
            var tpl      = (tplId && _hbtCfg.templates && _hbtCfg.templates[tplId]) ? _hbtCfg.templates[tplId] : null;
            var tplTxt   = tpl ? (tpl.prompt || '') : '';
            var tplInst  = tpl ? (tpl.instructions || '') : '';
            var tplSubj  = tpl ? (tpl.subject_template || '') : '';
            var extra    = (jQuery('.hbt-template-extra').val() || '').trim();

            sections.push('=== TASK ===\nWrite a customer support email reply.' + (tplTxt ? '\n' + tplTxt : ''));
            if (tplInst) sections.push('=== TEMPLATE BASELINE INSTRUCTIONS (lower precedence) ===\n' + tplInst);
            if (extra)   sections.push('=== EMAIL-SPECIFIC OVERRIDE (higher precedence) ===\n' + extra);
            if (bodyTxt) sections.push('=== CURRENT EMAIL DRAFT ===\n' + bodyTxt);
            if (tplSubj) sections.push('=== SUBJECT TEMPLATE ===\nResolve all {shortcodes} in this subject using context: ' + tplSubj);
            var ctx = hbtBuildContextText(cModeTpl);
            if (ctx) sections.push('=== CONVERSATION CONTEXT ===\n' + ctx);
        } else if (action === 'polish') {
            if (bodyTxt) {
                sections.push('=== TASK ===\nPolish and improve the grammar, tone, and clarity of the following customer support email reply. Preserve the original meaning and intent. Keep the same approximate length. Return only the improved text — no commentary, no explanation, no quotes.');
                sections.push('=== EMAIL TO POLISH ===\n' + bodyTxt);
            }
        }

        if (fmt) sections.push('=== FORMAT RULES ===\n' + fmt);
        sections.push('=== RESPONSE FORMAT ===\n' + RESPONSE_FORMAT_INSTRUCTION);
        return sections.join('\n\n');
    }

    // Update Live.
    function hbtUpdateLive(action) {
        var prompt = hbtAssemblePrompt(action);
        if (action === 'compose') {
            jQuery('.hbt-lp-compose').val(prompt);
            jQuery('.hbt-lp-chars-compose').text(prompt.length ? prompt.length.toLocaleString() + ' chars' : '');
        } else if (action === 'template') {
            jQuery('.hbt-lp-tpl').val(prompt);
            jQuery('.hbt-lp-chars-tpl').text(prompt.length ? prompt.length.toLocaleString() + ' chars' : '');
        } else if (action === 'polish') {
            jQuery('.hbt-lp-polish').val(prompt);
            jQuery('.hbt-lp-chars-polish').text(prompt.length ? prompt.length.toLocaleString() + ' chars' : '');
        }
    }

    // Update live previews on input changes
    jQuery(document).on('input keyup', '.hbt-compose-input', function() { hbtUpdateLive('compose'); });
    jQuery(document).on('change', 'input[name="hbt-context-compose"]', function() { hbtUpdateLive('compose'); });
    jQuery(document).on('change', '.hbt-template-select', function() { hbtUpdateLive('template'); });
    jQuery(document).on('input keyup', '.hbt-template-extra', function() { hbtUpdateLive('template'); });
    jQuery(document).on('change', 'input[name="hbt-context-tpl"]', function() { hbtUpdateLive('template'); });

    // Watch reply editor (Summernote) — always update all panels when body changes
    // On Body Change.
    function hbtOnBodyChange() {
        hbtUpdateLive('polish');
        hbtUpdateLive('compose');
        hbtUpdateLive('template');
    }
    jQuery('#body').on('summernote.change', hbtOnBodyChange);
    jQuery('#body').on('input keyup change', hbtOnBodyChange);

    // Update on tab switch — normalise 'templates' → 'template' to match hbtAssemblePrompt
    jQuery(document).on('click', '.hbt-action-tab', function() {
        var action = jQuery(this).data('action');
        hbtUpdateLive(action === 'templates' ? 'template' : action);
    });

    // Initial render
    hbtUpdateLive('compose');
