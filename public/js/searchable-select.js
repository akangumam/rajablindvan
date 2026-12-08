/**
 * Searchable Select
 * ------------------------------------------------------------------
 * Mengubah <select data-searchable> menjadi dropdown dengan kolom
 * pencarian (ketik kata kunci, tidak perlu scroll satu per satu).
 *
 * <select> asli tetap berada di dalam form (hanya disembunyikan), jadi:
 *  - nilai tetap ikut terkirim saat submit,
 *  - validasi `required` bawaan browser tetap jalan,
 *  - listener 'change' yang sudah ada tetap terpanggil,
 *  - `select.value = x` dari script lain otomatis memperbarui tampilan.
 *
 * Atribut opsional:
 *  - data-search-placeholder="Cari ..."  teks placeholder kolom pencarian
 *  - data-search="kata kunci tambahan"   (pada <option>) ikut dicari
 *
 * Untuk elemen yang ditambahkan belakangan: SearchableSelect.init(container)
 */
(function () {
    'use strict';

    if (window.SearchableSelect) return;

    var STYLE_ID = 'ss-style';
    var CSS = [
        '.ss-wrap{position:relative}',
        '.ss-native{position:absolute!important;left:0;bottom:0;width:100%!important;height:1px!important;min-height:0!important;padding:0!important;margin:0!important;border:0!important;opacity:0!important;pointer-events:none!important}',
        '.ss-toggle{display:block;width:100%;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;cursor:pointer}',
        '.ss-toggle:disabled{cursor:not-allowed}',
        '.ss-toggle.ss-is-placeholder{color:#6c757d}',
        '.ss-wrap.ss-is-invalid ~ .invalid-feedback{display:block}',
        '.ss-panel{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:1080;background:#fff;border:1px solid #dee2e6;border-radius:8px;box-shadow:0 8px 24px rgba(15,23,42,.12);padding:8px;min-width:220px}',
        '.ss-wrap.ss-up .ss-panel{top:auto;bottom:calc(100% + 4px)}',
        '.ss-search-wrap{position:relative;margin-bottom:6px}',
        '.ss-search-wrap .ss-search-icon{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:12px;pointer-events:none}',
        '.ss-search-wrap .ss-search{padding-left:32px}',
        '.ss-list{max-height:260px;overflow-y:auto;overscroll-behavior:contain}',
        '.ss-option{padding:7px 10px;border-radius:6px;cursor:pointer;font-size:14px;line-height:1.35;color:#212529}',
        '.ss-option.ss-active{background:#eef2ff}',
        '.ss-option[aria-selected="true"]{font-weight:600;color:#0d6efd}',
        '.ss-option.ss-placeholder{color:#6c757d}',
        '.ss-option.ss-disabled{color:#adb5bd;cursor:not-allowed}',
        '.ss-option.ss-hidden,.ss-group.ss-hidden{display:none}',
        '.ss-group{padding:6px 10px 2px;font-size:11px;font-weight:600;letter-spacing:.03em;text-transform:uppercase;color:#64748b}',
        '.ss-empty{padding:8px 10px;color:#6c757d;font-size:13px}'
    ].join('\n');

    var valueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    var indexDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
    var uid = 0;

    function injectStyle() {
        if (document.getElementById(STYLE_ID)) return;
        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = CSS;
        document.head.appendChild(style);
    }

    function normalize(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function cleanText(str) {
        return String(str || '').replace(/\s+/g, ' ').trim();
    }

    function enhance(select) {
        if (select.dataset.ssReady === '1' || select.multiple) return;
        select.dataset.ssReady = '1';
        injectStyle();

        var id = 'ss-' + (++uid);

        // ---- Struktur DOM -------------------------------------------------
        var wrap = document.createElement('div');
        wrap.className = 'ss-wrap';
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);

        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'form-select ss-toggle';
        if (select.classList.contains('form-select-sm')) toggle.classList.add('form-select-sm');
        if (select.classList.contains('form-select-lg')) toggle.classList.add('form-select-lg');
        if (select.getAttribute('style')) toggle.setAttribute('style', select.getAttribute('style'));
        toggle.setAttribute('aria-haspopup', 'listbox');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-controls', id + '-list');

        select.classList.add('ss-native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        var panel = document.createElement('div');
        panel.className = 'ss-panel';
        panel.hidden = true;

        var searchWrap = document.createElement('div');
        searchWrap.className = 'ss-search-wrap';
        searchWrap.innerHTML = '<i class="fas fa-search ss-search-icon" aria-hidden="true"></i>';

        var search = document.createElement('input');
        search.type = 'text';
        search.className = 'form-control form-control-sm ss-search';
        search.placeholder = select.dataset.searchPlaceholder || 'Ketik untuk mencari...';
        search.autocomplete = 'off';
        search.setAttribute('aria-label', search.placeholder);
        search.setAttribute('aria-controls', id + '-list');
        searchWrap.appendChild(search);

        var list = document.createElement('div');
        list.className = 'ss-list';
        list.id = id + '-list';
        list.setAttribute('role', 'listbox');

        var empty = document.createElement('div');
        empty.className = 'ss-empty';
        empty.textContent = select.dataset.searchEmpty || 'Data tidak ditemukan';
        empty.hidden = true;

        panel.appendChild(searchWrap);
        panel.appendChild(list);
        panel.appendChild(empty);
        wrap.appendChild(toggle);
        wrap.appendChild(panel);

        // ---- State --------------------------------------------------------
        var items = [];   // { opt, el, text, group }
        var groups = [];  // { el, items: [] }
        var active = -1;
        var isOpen = false;

        function visibleItems() {
            return items.filter(function (it) { return !it.el.classList.contains('ss-hidden'); });
        }

        function build() {
            list.innerHTML = '';
            items = [];
            groups = [];
            var currentGroup = null;

            Array.prototype.forEach.call(select.options, function (opt) {
                if (opt.hidden) return;

                var parent = opt.parentElement;
                if (parent && parent.tagName === 'OPTGROUP') {
                    if (!currentGroup || currentGroup.node !== parent) {
                        var header = document.createElement('div');
                        header.className = 'ss-group';
                        header.textContent = cleanText(parent.label);
                        list.appendChild(header);
                        currentGroup = { node: parent, el: header, items: [] };
                        groups.push(currentGroup);
                    }
                } else {
                    currentGroup = null;
                }

                var el = document.createElement('div');
                el.className = 'ss-option';
                el.setAttribute('role', 'option');
                el.textContent = cleanText(opt.text);
                if (opt.value === '') el.classList.add('ss-placeholder');
                if (opt.disabled) {
                    el.classList.add('ss-disabled');
                    el.setAttribute('aria-disabled', 'true');
                }

                var item = {
                    opt: opt,
                    el: el,
                    group: currentGroup,
                    text: normalize(opt.text + ' ' + (opt.dataset.search || '') + ' ' + (currentGroup ? currentGroup.node.label : ''))
                };
                items.push(item);
                if (currentGroup) currentGroup.items.push(item);

                // Jangan biarkan klik mengambil fokus dari kolom pencarian
                el.addEventListener('mousedown', function (e) { e.preventDefault(); });
                el.addEventListener('click', function () { choose(item); });
                el.addEventListener('mousemove', function () {
                    var idx = visibleItems().indexOf(item);
                    if (idx !== -1 && idx !== active) setActive(idx, false);
                });

                list.appendChild(el);
            });

            refresh();
            if (isOpen) filter();
        }

        function refresh() {
            var opt = select.options[select.selectedIndex];
            var text = opt ? cleanText(opt.text) : '';
            toggle.textContent = text || ' ';
            toggle.title = text;
            toggle.classList.toggle('ss-is-placeholder', !opt || opt.value === '');
            toggle.disabled = select.disabled;

            var invalid = select.classList.contains('is-invalid');
            toggle.classList.toggle('is-invalid', invalid);
            wrap.classList.toggle('ss-is-invalid', invalid);

            items.forEach(function (it) {
                it.el.setAttribute('aria-selected', it.opt === opt ? 'true' : 'false');
            });
        }

        function filter() {
            var tokens = normalize(search.value).split(' ').filter(Boolean);

            items.forEach(function (it) {
                var match;
                if (it.opt.value === '' && tokens.length) {
                    match = false; // sembunyikan placeholder saat sedang mencari
                } else {
                    match = tokens.every(function (t) { return it.text.indexOf(t) !== -1; });
                }
                it.el.classList.toggle('ss-hidden', !match);
            });

            groups.forEach(function (g) {
                var anyVisible = g.items.some(function (it) { return !it.el.classList.contains('ss-hidden'); });
                g.el.classList.toggle('ss-hidden', !anyVisible);
            });

            var visible = visibleItems();
            empty.hidden = visible.length > 0;

            var selectedIdx = -1;
            visible.forEach(function (it, i) {
                if (it.opt.selected && selectedIdx === -1) selectedIdx = i;
            });
            setActive(tokens.length ? firstEnabled(visible) : (selectedIdx !== -1 ? selectedIdx : firstEnabled(visible)), true);
        }

        function firstEnabled(visible) {
            for (var i = 0; i < visible.length; i++) {
                if (!visible[i].opt.disabled) return i;
            }
            return visible.length ? 0 : -1;
        }

        function setActive(idx, scroll) {
            var visible = visibleItems();
            items.forEach(function (it) { it.el.classList.remove('ss-active'); });
            active = idx;
            if (idx < 0 || idx >= visible.length) {
                search.removeAttribute('aria-activedescendant');
                return;
            }
            var el = visible[idx].el;
            el.classList.add('ss-active');
            if (scroll) {
                var top = el.offsetTop - list.offsetTop;
                if (top < list.scrollTop) list.scrollTop = top;
                else if (top + el.offsetHeight > list.scrollTop + list.clientHeight) {
                    list.scrollTop = top + el.offsetHeight - list.clientHeight;
                }
            }
        }

        function move(step) {
            var visible = visibleItems();
            if (!visible.length) return;
            var idx = active;
            for (var n = 0; n < visible.length; n++) {
                idx = (idx + step + visible.length) % visible.length;
                if (!visible[idx].opt.disabled) break;
            }
            setActive(idx, true);
        }

        function choose(item) {
            if (!item || item.opt.disabled) return;
            var changed = valueDesc.get.call(select) !== item.opt.value;
            valueDesc.set.call(select, item.opt.value);
            refresh();
            close(true);
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function open(initialText) {
            if (isOpen || select.disabled) return;
            isOpen = true;

            var rect = toggle.getBoundingClientRect();
            var below = window.innerHeight - rect.bottom;
            wrap.classList.toggle('ss-up', below < 320 && rect.top > below);

            panel.hidden = false;
            wrap.classList.add('ss-open');
            toggle.setAttribute('aria-expanded', 'true');

            search.value = initialText || '';
            filter();
            search.focus();
        }

        function close(focusToggle) {
            if (!isOpen) return;
            isOpen = false;
            panel.hidden = true;
            wrap.classList.remove('ss-open', 'ss-up');
            toggle.setAttribute('aria-expanded', 'false');
            if (focusToggle) toggle.focus();
        }

        // ---- Event --------------------------------------------------------
        toggle.addEventListener('click', function () {
            if (isOpen) close(true); else open();
        });

        toggle.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                open();
            } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey && e.key !== ' ') {
                // Langsung ketik di tombol -> buka dan isi kolom pencarian
                e.preventDefault();
                open(e.key);
            }
        });

        search.addEventListener('input', filter);

        search.addEventListener('keydown', function (e) {
            switch (e.key) {
                case 'ArrowDown': e.preventDefault(); move(1); break;
                case 'ArrowUp':   e.preventDefault(); move(-1); break;
                case 'Enter':
                    e.preventDefault(); // jangan submit form
                    choose(visibleItems()[active]);
                    break;
                case 'Escape':
                    e.preventDefault();
                    e.stopPropagation(); // jangan ikut menutup modal Bootstrap
                    close(true);
                    break;
                case 'Tab':
                    close(false);
                    break;
            }
        });

        document.addEventListener('mousedown', function (e) {
            if (isOpen && !wrap.contains(e.target)) close(false);
        });

        // <label for="..."> menunjuk ke select yang disembunyikan -> arahkan ke tombol
        if (select.id) {
            document.querySelectorAll('label[for="' + select.id.replace(/"/g, '\\"') + '"]').forEach(function (lbl) {
                lbl.addEventListener('click', function (e) {
                    e.preventDefault();
                    toggle.focus();
                });
            });
        }

        // Validasi required bawaan browser
        select.addEventListener('invalid', function () {
            toggle.classList.add('is-invalid');
            wrap.classList.add('ss-is-invalid');
        });
        select.addEventListener('change', function () {
            if (!select.classList.contains('is-invalid') && select.checkValidity()) {
                toggle.classList.remove('is-invalid');
                wrap.classList.remove('ss-is-invalid');
            }
            refresh();
        });

        if (select.form) {
            select.form.addEventListener('reset', function () { setTimeout(refresh, 0); });
        }

        // Perubahan dari script lain: select.value = ... / select.selectedIndex = ...
        Object.defineProperty(select, 'value', {
            configurable: true,
            get: function () { return valueDesc.get.call(this); },
            set: function (v) { valueDesc.set.call(this, v); refresh(); }
        });
        Object.defineProperty(select, 'selectedIndex', {
            configurable: true,
            get: function () { return indexDesc.get.call(this); },
            set: function (v) { indexDesc.set.call(this, v); refresh(); }
        });

        // Opsi ditambah/dihapus/diubah secara dinamis
        var pending = false;
        new MutationObserver(function (mutations) {
            var rebuild = mutations.some(function (m) { return m.target !== select || m.type === 'childList'; });
            if (pending) return;
            pending = true;
            Promise.resolve().then(function () {
                pending = false;
                if (rebuild) build(); else refresh();
            });
        }).observe(select, {
            childList: true,
            subtree: true,
            characterData: true,
            attributes: true,
            attributeFilter: ['disabled', 'class', 'selected', 'hidden', 'label']
        });

        build();
    }

    function init(root) {
        (root || document).querySelectorAll('select[data-searchable]').forEach(enhance);
    }

    window.SearchableSelect = { init: init, enhance: enhance };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(document); });
    } else {
        init(document);
    }
})();
