// AI Assist — grammar: the button in the editor's bar.
// Added through Summernote's own plugin list, so every editor that uses FreeScout's conversation bar has it: replies,
// notes, forwards, new conversations and a note being changed, on whichever page shows that editor.

    const NAME = 'grammar';
    let styles = null;

    // Ask for the styles once, when a menu is first opened. A failed look is asked again the next time.
    function loadStyles() {
        styles = styles || $.ajax({ url: options.url, dataType: 'json' }).fail(function () { styles = null; });
        return styles;
    }

    // Say in plain words why no answer came.
    function reasonFor(failure) {
        if (failure.status === 429) return 'Too many corrections in a short time. Wait a minute and try again.';
        if (failure.status === 401 || failure.status === 419) return 'Your session has ended. Copy your text and reload the page.';
        if (failure.status === 403) return 'Grammar correction is switched off.';
        return 'The help desk could not be reached. Nothing was changed.';
    }

    // One editor's button, menu and box.
    function GrammarPlugin(context) {
        const layout = context.layoutInfo;
        const box = reviewBox();
        const group = $('<div class="note-btn-group btn-group hbt-grammar"></div>');
        let request = null;
        let current = null;

        // What the person selected in this editor, if anything.
        const selected = function () {
            const selection = window.getSelection();
            const range = selection.rangeCount ? selection.getRangeAt(0) : null;
            return range && !range.collapsed && layout.editable[0].contains(range.commonAncestorContainer) ? range.cloneRange() : null;
        };

        const close = function () {
            if (request) request.abort();
            request = current = null;
            box.close();
        };

        // The correction still belongs to the text on the page.
        const fits = function () {
            return layout.editable[0].innerHTML === current.html && layout.editable[0].contains(current.read.pieces[0].node);
        };

        // Do one change the way the editor does its own, so Ctrl+Z, the draft and the reply all follow.
        const edit = function (stage, change) {
            context.invoke('editor.beforeCommand');
            // The editor notes a step as a key goes down, so the last thing typed is not in its undo list yet.
            context.invoke('editor.afterCommand', true);
            change();
            current.stage = stage;
            current.html = layout.editable[0].innerHTML;
            context.invoke('editor.afterCommand');
        };

        const again = function () { run(current.style, current.range); };

        const outdated = function () {
            if (!readText(layout.editable[0], null)) {
                close();
                return;
            }
            current.stage = 'outdated';
            box.say('You changed the text, so this correction no longer fits.', [{ label: 'Correct again', click: again, main: true }, { label: 'Close', click: close }]);
        };

        // Put the earlier text back exactly as it was.
        const undo = function () {
            const html = current.before;
            edit('undone', function () { layout.editable[0].innerHTML = html; });
            close();
        };

        const use = function () {
            if (!fits()) {
                outdated();
                return;
            }
            current.before = current.html;
            edit('done', function () { writeText(layout.editable[0], current.read, changesIn(current.parts)); });
            box.say('The corrected text is in place.', [{ label: 'Undo', click: undo }, { label: 'Close', click: close }]);
        };

        const answered = function (answer) {
            request = null;
            if (answer.status !== 'success') {
                current.stage = 'said';
                box.say(answer.msg, [{ label: 'Try again', click: again }, { label: 'Close', click: close }]);
                return;
            }
            if (!fits()) {
                outdated();
                return;
            }
            current.parts = compareTexts(current.read.text, answer.text.replace(/\r\n?/g, '\n'));
            if (!answer.changed || !changesIn(current.parts).length) {
                current.stage = 'said';
                box.say('Nothing to fix.', [{ label: 'Close', click: close }]);
                return;
            }
            current.stage = 'review';
            box.show(current.style.label, current.range ? 'Selected text' : 'The whole text', current.parts,
                [{ label: 'Use this', click: use, main: true }, { label: 'Keep mine', click: close }]);
        };

        // Send the words, never the page around them, and wait for one answer.
        function run(style, range) {
            close();
            const read = readText(layout.editable[0], range);
            if (!read) {
                box.say('Write something first.', [{ label: 'Close', click: close }]);
                return;
            }
            current = { style: style, range: range, read: read, html: layout.editable[0].innerHTML, stage: 'asking' };
            box.say(style.label + '…', [{ label: 'Cancel', click: close }]);
            request = $.ajax({ url: options.url, type: 'POST', dataType: 'json', data: { _token: options.token, text: read.text, style: style.id } })
                .done(answered)
                .fail(function (failure) {
                    if (failure.statusText !== 'abort') answered({ status: 'error', msg: reasonFor(failure) });
                });
        }

        // Fill the menu as it opens: what will be corrected, then the styles this help desk offers.
        const fill = function (menu, range) {
            const line = function (words) { return $('<li class="dropdown-header"></li>').text(words); };
            menu.empty().append(line('One moment…'));
            loadStyles().done(function (status) {
                menu.empty();
                if (!status.available) {
                    menu.append(line(status.msg));
                    return;
                }
                menu.append(line(range ? 'Only the selected text.' : 'The whole text. Select a part to correct only that part.'));
                status.styles.forEach(function (style) {
                    menu.append($('<li></li>').append($('<a href="#"></a>').text(style.label).on('click', function (event) {
                        event.preventDefault();
                        run(style, range);
                    })));
                });
            }).fail(function (failure) {
                menu.empty().append(line(reasonFor(failure)));
            });
        };

        context.memo('button.' + NAME, function () {
            const button = $('<button type="button" class="note-btn btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>')
                .append('<i class="glyphicon glyphicon-text-background"></i> Grammar <span class="note-icon-caret"></span>');
            const menu = $('<ul class="dropdown-menu"></ul>');
            // A press on the button would otherwise drop the selection it is about to use.
            group.append(button, menu).on('mousedown', function (event) { event.preventDefault(); })
                .on('show.bs.dropdown', function () { fill(menu, selected()); });
            return group;
        });

        // Place the box between the bar and the text once the editor stands.
        this.initialize = function () {
            layout.toolbar.toggleClass('hbt-grammar-bar', group.children().length > 0);
            layout.editingArea.before(box.element);
            context.$note.on('summernote.change.hbtGrammar', function () {
                if (!current || current.stage === 'asking' || layout.editable[0].innerHTML === current.html) return;
                if (current.stage === 'review') outdated();
                else if (current.stage !== 'outdated' || !readText(layout.editable[0], null)) close();
            });
        };

        this.destroy = function () {
            close();
            context.$note.off('.hbtGrammar');
            box.element.remove();
        };
    }

    $.summernote.plugins = $.extend($.summernote.plugins || {}, { hbtGrammar: GrammarPlugin });

    // FreeScout builds every conversation editor from this one list; the button stands in a group of its own after the
    // formatting group, wherever other modules put theirs.
    if (typeof fs_conv_editor_toolbar !== 'undefined' && !fs_conv_editor_toolbar.some(function (part) { return part[0] === NAME; })) {
        const actions = fs_conv_editor_toolbar.findIndex(function (part) { return part[0] === 'actions'; });
        fs_conv_editor_toolbar.splice(actions < 0 ? fs_conv_editor_toolbar.length : actions, 0, [NAME, [NAME]]);
        $('<link rel="stylesheet">').attr('href', options.css).appendTo('head');
    }
