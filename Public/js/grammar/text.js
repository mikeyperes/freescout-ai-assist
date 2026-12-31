// AI Assist — grammar: the words in the editor.
// Reads what a person wrote and remembers where each word sits, so a correction replaces words and nothing around them:
// bold, links, lists, pictures and recordings stay as they are.

    // Not the person's own words: the signature, recordings and anything locked.
    const LEFT_ALONE = '#hbt-signature-block, .voice-note-link, [contenteditable="false"], audio, video, script, style';
    const BLOCK = /^(ADDRESS|BLOCKQUOTE|DD|DIV|DL|DT|H[1-6]|HR|LI|OL|P|PRE|SECTION|TABLE|TBODY|TD|TFOOT|TH|THEAD|TR|UL)$/;
    const HOLDS_SOMETHING = 'img, br, hr, audio, video, iframe, input, ' + LEFT_ALONE;

    // Read the selection, or everything when there is none. Null means there are no words in it.
    function readText(editable, range) {
        const pieces = [];
        let text = '';
        // A line end is a <br>, or the edge of a paragraph, which has no node of its own.
        const endLine = function (node) {
            pieces.push({ line: true, node: node, at: text.length, length: 1 });
            text += '\n';
        };
        const closeBlock = function () {
            if (text && !text.endsWith('\n')) endLine(null);
        };
        const walk = function (parent) {
            parent.childNodes.forEach(function (node) {
                if (range && !range.intersectsNode(node)) return;
                if (node.nodeType === Node.TEXT_NODE) {
                    const from = range && node === range.startContainer ? range.startOffset : 0;
                    const to = range && node === range.endContainer ? range.endOffset : node.length;
                    // One space for one character, so every position in the text is also a position in the page.
                    const words = node.data.slice(from, to).replace(/\s/g, ' ');
                    const betweenBlocks = !words.trim() && (!text || text.endsWith('\n'));
                    if (!words || betweenBlocks) return;
                    pieces.push({ node: node, from: from, at: text.length, length: words.length, left: words.length });
                    text += words;
                    return;
                }
                if (node.nodeType !== Node.ELEMENT_NODE || node.matches(LEFT_ALONE)) return;
                if (node.nodeName === 'BR') {
                    endLine(node);
                    return;
                }
                const block = BLOCK.test(node.nodeName);
                if (block) closeBlock();
                walk(node);
                if (block) closeBlock();
            });
        };
        walk(editable);
        const start = text.search(/\S/);
        return start < 0 ? null : { text: text.slice(start).trimEnd(), start: start, pieces: pieces };
    }

    // Put the changed words in place. The last change goes first, so earlier positions stay right.
    function writeText(editable, read, changes) {
        changes.slice().reverse().forEach(function (change) {
            const start = read.start + change.at;
            const end = start + change.removed.length;
            const place = placeFor(read.pieces, start, end);
            read.pieces.filter(function (piece) {
                return piece.at < end && piece.at + piece.length > start;
            }).reverse().forEach(function (piece) {
                if (piece.line) {
                    piece.gone = true;
                    return;
                }
                const from = Math.max(start, piece.at);
                const count = Math.min(end, piece.at + piece.length) - from;
                piece.node.deleteData(piece.from + from - piece.at, count);
                piece.left -= count;
            });
            if (change.added && place) {
                insertWords(place.piece.node, place.offset, change.added);
                place.piece.left += change.added.length;
            }
        });
        joinLines(editable, read.pieces);
        read.pieces.forEach(function (piece) {
            if (piece.line ? piece.gone && piece.node : piece.left <= 0) removeEmpty(piece.node, editable);
        });
    }

    // New words go where the old ones began, else after the word before them, else before the word that follows.
    function placeFor(pieces, start, end) {
        const words = pieces.filter(function (piece) { return !piece.line; });
        const replaced = words.find(function (piece) { return piece.at < end && piece.at + piece.length > start; });
        const before = words.find(function (piece) { return piece.at < start && piece.at + piece.length === start; })
            || words.find(function (piece) { return piece.at < start && piece.at + piece.length > start; });
        const piece = replaced || before || words.find(function (item) { return item.at >= start; }) || words[words.length - 1];
        return piece && { piece: piece, offset: piece.from + Math.min(Math.max(start - piece.at, 0), piece.length) };
    }

    // Write words into one text node. A new line inside them becomes a line break.
    function insertWords(node, offset, words) {
        const lines = words.split('\n');
        if (lines.length === 1) {
            node.insertData(offset, words);
            return;
        }
        const rest = node.splitText(offset);
        node.appendData(lines.shift());
        lines.forEach(function (line) {
            rest.before(document.createElement('br'), line);
        });
    }

    // A paragraph edge that was taken out joins the two paragraphs, unless another line end still stands between them.
    function joinLines(editable, pieces) {
        const nearest = function (index, step) {
            for (let i = index + step; pieces[i]; i += step) {
                if (pieces[i].line && !pieces[i].gone) return null;
                if (!pieces[i].line && pieces[i].left > 0) return pieces[i].node;
            }
            return null;
        };
        const blockOf = function (node) {
            let parent = node && node.parentNode;
            while (parent && parent !== editable && !BLOCK.test(parent.nodeName)) parent = parent.parentNode;
            return parent;
        };
        pieces.forEach(function (piece, index) {
            if (!piece.gone || piece.node) return;
            const before = blockOf(nearest(index, -1));
            const after = blockOf(nearest(index, 1));
            if (!before || !after || after === editable || before.contains(after) || after.contains(before)) return;
            while (after.firstChild) before.appendChild(after.firstChild);
            after.remove();
        });
    }

    // Take out what no longer holds anything, and the paragraph or list row that only held that.
    function removeEmpty(node, editable) {
        let parent = node.parentNode;
        node.remove();
        while (parent && parent !== editable && !parent.textContent && !parent.querySelector(HOLDS_SOMETHING)) {
            const outer = parent.parentNode;
            parent.remove();
            parent = outer;
        }
    }
