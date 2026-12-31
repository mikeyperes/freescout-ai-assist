// AI Assist — grammar: the box above the text.
// Shows one line, or the correction with its changes marked, and the buttons that go with it.

    // One box for one editor. Buttons are { label, click, main }.
    function reviewBox() {
        const box = $('<div class="hbt-grammar-review" role="status" aria-live="polite"></div>').hide();
        const buttons = function (list) {
            return list.map(function (item) {
                return $('<button type="button" class="btn btn-sm"></button>').addClass(item.main ? 'btn-primary' : 'btn-default')
                    .text(item.label).on('click', item.click);
            });
        };
        return {
            element: box,
            // One sentence with its buttons beside it.
            say: function (sentence, list) {
                box.empty().append($('<div class="hbt-grammar-line"></div>').append($('<span></span>').text(sentence), buttons(list || []))).show();
            },
            // The whole corrected text with old words struck through and new words marked.
            show: function (title, scope, parts, list) {
                const text = $('<div class="hbt-grammar-text"></div>');
                parts.forEach(function (part) {
                    if ('same' in part) {
                        text.append(document.createTextNode(part.same));
                        return;
                    }
                    if (part.removed) text.append($('<del></del>').text(part.removed));
                    if (part.added) text.append($('<ins></ins>').text(part.added));
                });
                box.empty().append(
                    $('<div class="hbt-grammar-head"></div>').append($('<strong></strong>').text(title), $('<span class="text-muted"></span>').text(scope)),
                    text, $('<div class="hbt-grammar-line"></div>').append(buttons(list))
                ).show();
            },
            close: function () {
                box.hide().empty();
            }
        };
    }
