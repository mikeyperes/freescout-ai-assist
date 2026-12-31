// AI Assist — grammar: what changed.
// Compares two texts word by word. The same list draws the preview and tells the editor what to replace.

    // Beyond this many word pairs a comparison would stall the page; the differing middle then counts as one change.
    const MOST_PAIRS = 9000000;

    // Words, spaces, line ends and punctuation marks, each on its own.
    function splitWords(text) {
        return text.match(/\n|[^\S\n]+|[\p{L}\p{N}_]+(?:['’][\p{L}\p{N}]+)*|./gu) || [];
    }

    // The parts of both texts in order: { same } or { removed, added }.
    function compareTexts(before, after) {
        const parts = [];
        const keep = function (words) {
            const last = parts[parts.length - 1];
            if (last && 'same' in last) last.same += words;
            else if (words) parts.push({ same: words });
        };
        const change = function (removed, added) {
            const last = parts[parts.length - 1];
            if (last && 'removed' in last) {
                last.removed += removed;
                last.added += added;
            } else if (removed || added) parts.push({ removed: removed, added: added });
        };
        const oldLines = before.split('\n');
        const newLines = after.split('\n');
        // Paragraph by paragraph when there are as many as before; otherwise the text as a whole.
        if (oldLines.length === newLines.length) {
            oldLines.forEach(function (line, index) {
                if (index) keep('\n');
                compareWords(splitWords(line), splitWords(newLines[index]), keep, change);
            });
        } else {
            compareWords(splitWords(before), splitWords(after), keep, change);
        }
        return joinAcrossSpaces(parts);
    }

    // Longest common run of words, after setting aside the equal start and end.
    function compareWords(a, b, keep, change) {
        let start = 0;
        let end = 0;
        while (start < a.length && start < b.length && a[start] === b[start]) start++;
        while (end < a.length - start && end < b.length - start && a[a.length - 1 - end] === b[b.length - 1 - end]) end++;
        keep(a.slice(0, start).join(''));
        const old = a.slice(start, a.length - end);
        const fresh = b.slice(start, b.length - end);
        if (old.length * fresh.length > MOST_PAIRS) {
            change(old.join(''), fresh.join(''));
        } else {
            const width = fresh.length + 1;
            const common = new Uint16Array((old.length + 1) * width);
            for (let i = old.length - 1; i >= 0; i--) {
                for (let j = fresh.length - 1; j >= 0; j--) {
                    common[i * width + j] = old[i] === fresh[j] ? common[(i + 1) * width + j + 1] + 1
                        : Math.max(common[(i + 1) * width + j], common[i * width + j + 1]);
                }
            }
            let i = 0;
            let j = 0;
            while (i < old.length || j < fresh.length) {
                if (i < old.length && j < fresh.length && old[i] === fresh[j]) {
                    keep(old[i]);
                    i++;
                    j++;
                } else if (j >= fresh.length || (i < old.length && common[(i + 1) * width + j] >= common[i * width + j + 1])) {
                    change(old[i++], '');
                } else {
                    change('', fresh[j++]);
                }
            }
        }
        keep(a.slice(a.length - end).join(''));
    }

    // Two changed words with only a space between them read better as one change.
    function joinAcrossSpaces(parts) {
        const joined = [];
        parts.forEach(function (part, index) {
            const last = joined[joined.length - 1];
            const next = parts[index + 1];
            if ('same' in part && !/[^ ]/.test(part.same) && last && next && 'removed' in last && 'removed' in next) {
                last.removed += part.same;
                last.added += part.same;
            } else if ('removed' in part && last && 'removed' in last) {
                last.removed += part.removed;
                last.added += part.added;
            } else {
                joined.push(Object.assign({}, part));
            }
        });
        return joined;
    }

    // Where in the original text each change belongs.
    function changesIn(parts) {
        const changes = [];
        let at = 0;
        parts.forEach(function (part) {
            if ('removed' in part) changes.push({ at: at, removed: part.removed, added: part.added });
            at += ('same' in part ? part.same : part.removed).length;
        });
        return changes;
    }
