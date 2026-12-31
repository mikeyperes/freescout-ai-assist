// Drive the button the way a person does: select, open the menu, pick a style, look, use, undo.
jQuery(function ($) {
    'use strict';
    const signature = '<div id="hbt-signature-block" style="color:#555">-- <br>Ada its Staff</div>';
    const recording = '<p><a href="#" class="voice-note-link">Voice Note (0:04)</a></p>';
    $('#body').summernote({ toolbar: fs_conv_editor_toolbar });
    const editable = $('.conv-reply-body .note-editable')[0];
    const box = $('.conv-reply-body .hbt-grammar-review');
    const press = function (label) { box.find('button').filter(function () { return $(this).text() === label; }).trigger('click'); };

    // Put text in the editor, optionally select from one place to another, and pick a style.
    function pick(html, style, select) {
        $('#body').summernote('code', html);
        getSelection().removeAllRanges();
        if (select) {
            const range = document.createRange();
            select(range);
            getSelection().addRange(range);
        }
        $('.conv-reply-body .hbt-grammar > button').dropdown('toggle');
        $('.conv-reply-body .hbt-grammar .dropdown-menu a').eq(style).trigger('click');
        return requests[requests.length - 1];
    }

    // Each case: the text before, the words that must be sent, the answer, and the text after.
    const cases = {
        'one word, bold kept': ['<div>We <b>has</b> it.</div>', 'We has it.', 'We have it.', '<div>We <b>have</b> it.</div>'],
        'link and picture kept': ['<p>See <a href="https://x.test/a">there site</a> now<img src="data:,"> pleas</p>', 'See there site now pleas', 'See their site now please', '<p>See <a href="https://x.test/a">their site</a> now<img src="data:,"> please</p>'],
        'paragraphs and empty lines': ['<div>Hi,</div><div><br></div><div>its done.</div>', 'Hi,\n\nits done.', "Hi,\n\nit's done.", "<div>Hi,</div><div><br></div><div>it's done.</div>"],
        'line breaks': ['one too<br>three fore', 'one too\nthree fore', 'one two\nthree four', 'one two<br>three four'],
        'list rows': ['<ul><li>first thing</li><li>secund thing</li></ul>', 'first thing\nsecund thing', 'First thing\nSecond thing', '<ul><li>First thing</li><li>Second thing</li></ul>'],
        'words added at both ends': ['<p>done</p>', 'done', 'It is done.', '<p>It is done.</p>'],
        'a word taken out': ['<p>the <i>the</i> cat</p>', 'the the cat', 'the cat', null],
        'a paragraph taken out': ['<p>Hello.</p><p>Extra words here.</p><p>Bye.</p>', 'Hello.\nExtra words here.\nBye.', 'Hello.\nBye.', '<p>Hello.</p><p>Bye.</p>'],
        'two paragraphs joined': ['<p>I came.</p><p>I saw.</p>', 'I came.\nI saw.', 'I came. I saw.', '<p>I came. I saw.</p>'],
        'one paragraph split': ['<p>I came. I saw.</p>', 'I came. I saw.', 'I came.\n\nI saw.', '<p>I came.<br><br>I saw.</p>'],
        'signature and recording left alone': ['<p>its me</p>' + recording + signature, 'its me', "It's me", "<p>It's me</p>" + recording + signature],
        'special characters stay words': ['<p>a &lt;b&gt; &amp; teh c</p>', 'a <b> & teh c', 'a <b> & the c', '<p>a &lt;b&gt; &amp; the c</p>'],
        'accents and emoji': ['<p>Voil\u00e0 \ud83d\ude00 cest bon</p>', 'Voil\u00e0 \ud83d\ude00 cest bon', "Voil\u00e0 \ud83d\ude00 c'est bon", "<p>Voil\u00e0 \ud83d\ude00 c'est bon</p>"],
    };
    Object.entries(cases).forEach(function ([name, [html, sent, answer, after]]) {
        offline = { answer: { status: 'success', text: answer, changed: true } };
        const request = pick(html, 0);
        const before = editable.innerHTML;
        report(name + ': words sent', request.data.text === sent && request.data.style === 'fix');
        report(name + ': shown before anything changes', box.is(':visible') && box.find('ins, del').length > 0 && editable.innerHTML === before);
        press('Use this');
        report(name + ': result', after === null ? editable.textContent.replace(/\s+/g, ' ') === answer : editable.innerHTML === after);
        press('Undo');
        report(name + ': undo', editable.innerHTML === before && !box.is(':visible'));
    });

    // Only the selected words are sent and replaced.
    offline = { answer: { status: 'success', text: 'have', changed: true } };
    const part = pick('<p>We has it, she has it.</p>', 2, function (range) {
        const words = editable.querySelector('p').firstChild;
        range.setStart(words, 3);
        range.setEnd(words, 6);
    });
    report('selection: only that part is sent', part.data.text === 'has' && part.data.style === 'shorter' && box.text().includes('Selected text'));
    press('Use this');
    report('selection: only that part changes', editable.innerHTML === '<p>We have it, she has it.</p>');

    // The editor's own undo works as well.
    $('#body').summernote('undo');
    report('the editor\'s own undo', editable.innerHTML === '<p>We has it, she has it.</p>');

    offline = { answer: { status: 'success', text: 'Fine.', changed: false } };
    pick('<p>Fine.</p>', 0);
    report('nothing to fix', box.text().includes('Nothing to fix.') && editable.innerHTML === '<p>Fine.</p>');
    offline = { answer: { status: 'error', msg: 'Anthropic is busy. Try again in a moment.' } };
    pick('<p>helo</p>', 0);
    report('the service\'s own sentence', box.text().includes('Anthropic is busy.') && editable.innerHTML === '<p>helo</p>');
    offline = { failure: { status: 429 } };
    pick('<p>helo</p>', 0);
    report('too many requests', box.text().includes('Too many corrections'));
    const count = requests.length;
    $('#body').summernote('code', signature);
    pick(signature, 0);
    report('no words, no request', requests.length === count && box.text().includes('Write something first.'));

    // Words typed while waiting are never overwritten.
    offline = { wait: true };
    pick('<p>helo</p>', 0);
    $('#body').summernote('code', '<p>helo you</p>');
    offline.reply.resolve({ status: 'success', text: 'Hello', changed: true });
    report('typing while waiting is kept', editable.innerHTML === '<p>helo you</p>' && box.text().includes('no longer fits'));
    offline = { answer: { status: 'success', text: 'Hello you', changed: true } };
    press('Correct again');
    $('#body').summernote('code', '');
    report('a cleared editor closes the box', !box.is(':visible'));
    offline = { wait: true };
    pick('<p>helo</p>', 0);
    press('Cancel');
    report('cancel', !box.is(':visible') && editable.innerHTML === '<p>helo</p>');
    offline = { answer: { status: 'success', text: 'Hello', changed: true } };
    pick('<p>helo</p>', 0);
    press('Keep mine');
    report('keep mine', !box.is(':visible') && editable.innerHTML === '<p>helo</p>');

    // A long text with every word different must not stall the page.
    const words = Array.from({ length: 3300 }, function (item, index) { return 'w' + index; }).join(' ');
    offline = { answer: { status: 'success', text: words.replace(/w/g, 'v'), changed: true } };
    const started = performance.now();
    pick('<p>' + words + '</p>', 0);
    press('Use this');
    report('a longest text', editable.textContent === words.replace(/w/g, 'v') && performance.now() - started < 4000);

    // A note being changed has its own editor from the same list.
    $('.thread-editor').summernote({ toolbar: fs_conv_editor_toolbar });
    report('the editor for a saved note', $('.thread .hbt-grammar > button').length === 1);
    report('once in the list', fs_conv_editor_toolbar.filter(function (item) { return item[0] === 'grammar'; }).length === 1);

    // Readable in every look, light and dark, and inside the editor.
    offline = { answer: { status: 'success', text: 'We have it', changed: true } };
    pick('<p>We has it</p>', 0);
    // How far two colors stand apart, as the web's readability rule counts it.
    const contrast = function (front, back) {
        const light = [front, back].map(function (color) {
            const [r, g, b] = color.match(/[\d.]+/g).map(function (part) {
                const value = part / 255;
                return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * r + 0.7152 * g + 0.0722 * b + 0.05;
        });
        return Math.max(...light) / Math.min(...light);
    };
    const paint = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    // The color really seen behind an element, with every see-through layer mixed in.
    const behind = function (element) {
        const layers = [];
        for (let node = element; node; node = node.parentElement) layers.unshift(getComputedStyle(node).backgroundColor);
        paint.fillStyle = '#fff';
        paint.fillRect(0, 0, 1, 1);
        layers.forEach(function (layer) { paint.fillStyle = layer; paint.fillRect(0, 0, 1, 1); });
        return 'rgb(' + Array.from(paint.getImageData(0, 0, 1, 1).data).slice(0, 3).join(',') + ')';
    };
    Object.entries(looks).forEach(function ([look, sheet]) {
        document.getElementById('look').textContent = sheet;
        const themed = !look.startsWith('standard');
        document.body.className = themed ? 'ht ht-' + look : '';
        (themed ? ['light', 'dark'] : [look === 'standard' ? 'light' : 'dark']).forEach(function (mode) {
            document.documentElement.dataset.htMode = mode;
            // Only what this module draws; the buttons are the help desk's own.
            const poor = ['', 'conv-note-block'].flatMap(function (kind) {
                $('.conv-reply-body').attr('class', 'conv-reply-body ' + kind);
                return box.find('strong, del, ins, .hbt-grammar-text').toArray().filter(function (element) {
                    return contrast(getComputedStyle(element).color, behind(element)) < 4.5;
                }).map(function (element) { return kind + ' ' + (element.className || element.nodeName); });
            });
            const editor = $('.conv-reply-body .note-editor')[0].getBoundingClientRect();
            const inside = box[0].getBoundingClientRect();
            report(look + ' ' + mode + (poor.length ? ': hard to read' + poor.join(',') : ''),
                !poor.length && inside.left >= editor.left - 1 && inside.right <= editor.right + 1);
        });
    });
    document.body.dataset.finished = 'yes';
});
