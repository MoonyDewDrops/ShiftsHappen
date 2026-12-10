(function () {
    'use strict';

    // Bevestiging bij verwijderen
    document.addEventListener('submit', function (ev) {
        var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            ev.preventDefault();
        }
    });

    // Paginalijst voor de link-keuze
    var pages = [];
    try {
        pages = JSON.parse(document.getElementById('cms-pages').textContent) || [];
    } catch (e) { /* geen paginalijst beschikbaar */ }

    function wrapSelection(ta, before, after, fallback) {
        var start = ta.selectionStart, end = ta.selectionEnd;
        var selected = ta.value.substring(start, end) || fallback;
        ta.value = ta.value.substring(0, start) + before + selected + after + ta.value.substring(end);
        ta.focus();
        ta.selectionStart = start + before.length;
        ta.selectionEnd = start + before.length + selected.length;
    }

    function button(label, title, onClick) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.title = title;
        b.addEventListener('click', onClick);
        return b;
    }

    document.querySelectorAll('textarea[data-richtext]').forEach(function (ta) {
        var bar = document.createElement('div');
        bar.className = 'richtext-toolbar';

        var bold = button('B', 'Vet', function () { wrapSelection(ta, '**', '**', 'vette tekst'); });
        bold.style.fontWeight = '700';
        var italic = button('I', 'Cursief', function () { wrapSelection(ta, '*', '*', 'cursieve tekst'); });
        italic.style.fontStyle = 'italic';
        var ext = button('Link', 'Link naar een externe website', function () {
            var url = window.prompt('Volledige link (bijv. https://voorbeeld.nl):', 'https://');
            if (url) { wrapSelection(ta, '[', '](' + url + ')', 'linktekst'); }
        });

        var sel = document.createElement('select');
        sel.title = 'Link naar een pagina binnen deze website';
        var first = document.createElement('option');
        first.value = '';
        first.textContent = 'Link naar pagina…';
        sel.appendChild(first);
        pages.forEach(function (p) {
            var o = document.createElement('option');
            o.value = p.slug;
            o.textContent = p.title;
            sel.appendChild(o);
        });
        sel.addEventListener('change', function () {
            if (sel.value) {
                var title = pages.filter(function (p) { return p.slug === sel.value; })[0];
                wrapSelection(ta, '[', '](pagina:' + sel.value + ')', title ? title.title : 'linktekst');
            }
            sel.value = '';
        });

        bar.appendChild(bold);
        bar.appendChild(italic);
        bar.appendChild(ext);
        bar.appendChild(sel);
        ta.parentNode.insertBefore(bar, ta);
    });

    // Open het component waar de URL-anker naar verwijst
    if (location.hash) {
        var target = document.querySelector(location.hash);
        if (target) {
            var details = target.querySelector('details');
            if (details && /[?&]open=/.test(location.search)) { details.open = true; }
        }
    }
}());
