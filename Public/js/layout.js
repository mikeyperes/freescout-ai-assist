// AI Assist — layout.
    // ── Layout toggle ──
    // Set Layout.
    function hbtSetLayout(layout) {
        var $wrap = jQuery('#hbt-ai-wrap');
        $wrap.removeClass('hbt-layout-a hbt-layout-b');
        if (layout) $wrap.addClass('hbt-layout-' + layout);
        jQuery('.hbt-layout-btn').each(function() {
            var isActive = (jQuery(this).data('layout') || '') === (layout || '');
            jQuery(this).css({ background: isActive ? 'var(--hc-accent)' : 'var(--hc-surface-alt)', color: isActive ? 'var(--hc-on-accent)' : 'var(--hc-text)' });
        });
        try { localStorage.setItem('hbt_layout', layout || ''); } catch(e) {}
    }
    jQuery(document).on('click', '.hbt-layout-btn', function() {
        hbtSetLayout(jQuery(this).data('layout') || '');
    });
    // Restore saved layout
    (function() {
        var saved = '';
        try { saved = localStorage.getItem('hbt_layout') || ''; } catch(e) {}
        hbtSetLayout(saved);
    })();

    (function() {
        if (!jQuery('#conv-layout').length) return;
        try { localStorage.removeItem('hbt_layout'); } catch(e) {}
        jQuery('.hbt-layout-btn').parent().hide();
        hbtSetLayout('');
    })();

    // ── Auto-height buttons on all AI panel textareas ──
    (function() {
        var style = document.createElement('style');
        style.textContent =
            '.hbt-ta-wrap{position:relative;display:block;}'
            + '.hbt-fit-btn{'
            +   'position:absolute;bottom:6px;right:8px;'
            +   'background:var(--hc-surface);border:1px solid var(--hc-border);border-radius:4px;'
            +   'padding:1px 6px;font-size:10px;color:var(--hc-muted);cursor:pointer;line-height:1.6;'
            +   'opacity:0;transition:opacity 0.15s;z-index:2;'
            +   'backdrop-filter:blur(2px);'
            + '}'
            + '.hbt-ta-wrap:hover .hbt-fit-btn{opacity:1;}'
            + '.hbt-fit-btn:hover{background:var(--hc-surface);color:var(--hc-text);border-color:var(--hc-border);}'
            + '#hbt-ai-wrap textarea{transition:height 0.2s ease;}';
        document.head.appendChild(style);

        // wrap Textarea.
        function wrapTextarea($ta) {
            if ($ta.parent().hasClass('hbt-ta-wrap')) return;
            $ta.wrap('<div class="hbt-ta-wrap"></div>');
            var $btn = jQuery('<button type="button" class="hbt-fit-btn" title="Fit to content">&#8597; fit</button>');
            $ta.parent().append($btn);
        }

        // fit Height.
        function fitHeight($ta) {
            var el = $ta[0];
            var current = $ta.height();
            $ta.css('height', 'auto');
            var target = Math.max(el.scrollHeight, 60);
            $ta.css('height', current + 'px');
            $ta.animate({ height: target + 'px' }, 200);
        }

        // init Buttons.
        function initButtons() {
            jQuery('#hbt-ai-wrap textarea').each(function() {
                wrapTextarea(jQuery(this));
            });
        }

        jQuery(document).on('click', '.hbt-fit-btn', function() {
            fitHeight(jQuery(this).siblings('textarea'));
        });

        // Init after panel renders
        setTimeout(initButtons, 800);
        setTimeout(initButtons, 2500);
    })();
