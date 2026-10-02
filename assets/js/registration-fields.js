(function () {
    'use strict';

    function normalizeDigits(value) {
        var digits = String(value || '').replace(/\D+/g, '');
        return digits ? '+' + digits : '';
    }

    function initPhoneField(root) {
        if (!root || root.dataset.savPhoneReady === '1') return;
        root.dataset.savPhoneReady = '1';

        var trigger = root.querySelector('[data-ui-phone-country]');
        var menu = root.querySelector('[data-ui-phone-menu]');
        var search = root.querySelector('[data-ui-phone-search]');
        var optionsWrap = root.querySelector('[data-ui-phone-options]');
        var local = root.querySelector('[data-ui-phone-local]');
        var full = root.querySelector('[data-ui-phone-full]');
        var countryValue = root.querySelector('[data-ui-phone-country-value]');
        var flag = root.querySelector('[data-ui-phone-flag]');
        var dial = root.querySelector('[data-ui-phone-dial]');
        if (!trigger || !menu || !local || !full || !countryValue || !dial) return;

        function currentDial() {
            return String(dial.textContent || '').trim();
        }

        function syncFull() {
            var raw = String(local.value || '').trim();
            if (!raw) {
                full.value = '';
                return;
            }
            if (raw.charAt(0) === '+') {
                full.value = normalizeDigits(raw);
                return;
            }
            full.value = normalizeDigits(currentDial() + raw);
        }

        function closeMenu(focusTrigger) {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (search) {
                search.value = '';
                filterOptions('');
            }
            if (focusTrigger) trigger.focus();
        }

        function openMenu() {
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            if (search) {
                window.setTimeout(function () { search.focus(); }, 0);
            }
        }

        function normalizeSearch(value) {
            var text = String(value || '').toLowerCase().trim();
            if (text.normalize) text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            return text;
        }

        function filterOptions(term) {
            if (!optionsWrap) return;
            var needle = normalizeSearch(term);
            optionsWrap.querySelectorAll('[data-country]').forEach(function (option) {
                var haystack = normalizeSearch(option.getAttribute('data-search') || option.textContent || '');
                var hidden = !!needle && haystack.indexOf(needle) === -1;
                option.hidden = hidden;
                option.style.display = hidden ? 'none' : '';
            });
        }

        function choose(option) {
            if (!option) return;
            optionsWrap.querySelectorAll('[data-country]').forEach(function (item) {
                var selected = item === option;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            countryValue.value = option.getAttribute('data-country') || '';
            dial.textContent = option.getAttribute('data-dial') || '';
            var optionFlag = option.querySelector('.ui-phone-option-flag');
            if (flag && optionFlag) flag.textContent = optionFlag.textContent;
            syncFull();
            closeMenu(true);
        }

        trigger.addEventListener('click', function () {
            menu.hidden ? openMenu() : closeMenu(false);
        });
        local.addEventListener('input', syncFull);
        local.addEventListener('change', syncFull);
        var form = root.closest('form');
        if (form) form.addEventListener('submit', syncFull, true);
        if (search) {
            search.addEventListener('input', function () { filterOptions(search.value); });
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeMenu(true);
                    return;
                }
                if (event.key === 'ArrowDown' && optionsWrap) {
                    var first = Array.prototype.find.call(optionsWrap.querySelectorAll('[data-country]'), function (item) { return !item.hidden; });
                    if (first) {
                        event.preventDefault();
                        first.focus();
                    }
                }
            });
        }
        if (optionsWrap) {
            optionsWrap.addEventListener('click', function (event) {
                var option = event.target.closest('[data-country]');
                if (option) choose(option);
            });
            optionsWrap.addEventListener('keydown', function (event) {
                var option = event.target.closest('[data-country]');
                if (!option) return;
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    choose(option);
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeMenu(true);
                }
            });
        }
        document.addEventListener('pointerdown', function (event) {
            if (!menu.hidden && !root.contains(event.target)) closeMenu(false);
        });
        syncFull();
    }

    function initEnhancedSelect(root) {
        if (!root || root.dataset.savEnhancedReady === '1') return;
        root.dataset.savEnhancedReady = '1';
        var native = root.querySelector('[data-ui-enhanced-native]');
        var trigger = root.querySelector('[data-ui-enhanced-trigger]');
        var value = root.querySelector('[data-ui-enhanced-value]');
        var menu = root.querySelector('[data-ui-enhanced-menu]');
        var optionsWrap = root.querySelector('[data-ui-enhanced-options]');
        var search = root.querySelector('[data-ui-enhanced-search]');
        var multiple = root.getAttribute('data-multiple') === '1';
        if (!native || !trigger || !value || !menu || !optionsWrap) return;
        root.classList.add('is-ready');
        var placeholder = value.classList.contains('is-placeholder') ? value.textContent : '';

        function nativeOptions() {
            return Array.prototype.slice.call(native.options || []);
        }
        function selectedLabels() {
            return nativeOptions().filter(function (option) { return option.selected && option.value !== ''; }).map(function (option) { return option.textContent || option.value; });
        }
        function updateValue() {
            var labels = selectedLabels();
            value.classList.toggle('is-placeholder', labels.length === 0);
            if (!labels.length) {
                value.textContent = placeholder;
            } else if (!multiple || labels.length <= 2) {
                value.textContent = labels.join(', ');
            } else {
                value.textContent = labels.slice(0, 2).join(', ') + ' +' + (labels.length - 2);
            }
            root.classList.toggle('has-value', labels.length > 0);
        }
        function syncOptionState() {
            var selected = {};
            nativeOptions().forEach(function (option) { if (option.selected) selected[option.value] = true; });
            optionsWrap.querySelectorAll('[data-ui-enhanced-option]').forEach(function (option) {
                var active = !!selected[option.getAttribute('data-value') || ''];
                option.classList.toggle('is-selected', active);
                option.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            updateValue();
        }
        function normalizeSearch(value) {
            var text = String(value || '').toLowerCase().trim();
            if (text.normalize) text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            return text;
        }
        function filter(term) {
            var needle = normalizeSearch(term);
            optionsWrap.querySelectorAll('[data-ui-enhanced-option]').forEach(function (option) {
                var haystack = normalizeSearch(option.getAttribute('data-search') || option.textContent || '');
                var hidden = !!needle && haystack.indexOf(needle) === -1;
                option.hidden = hidden;
                option.style.display = hidden ? 'none' : '';
            });
        }
        function close(focusTrigger) {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            root.classList.remove('is-open');
            if (search) { search.value = ''; filter(''); }
            if (focusTrigger) trigger.focus();
        }
        function open() {
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            root.classList.add('is-open');
            if (search) window.setTimeout(function () { search.focus(); }, 0);
        }
        function choose(option) {
            var optionValue = option ? option.getAttribute('data-value') : null;
            if (optionValue === null) return;
            var nativeOption = nativeOptions().filter(function (item) { return item.value === optionValue; })[0];
            if (!nativeOption) return;
            if (multiple) {
                nativeOption.selected = !nativeOption.selected;
            } else {
                nativeOptions().forEach(function (item) { item.selected = item === nativeOption; });
            }
            syncOptionState();
            native.dispatchEvent(new Event('change', { bubbles: true }));
            if (!multiple) close(true);
        }

        trigger.addEventListener('click', function () { menu.hidden ? open() : close(false); });
        optionsWrap.addEventListener('click', function (event) {
            var option = event.target.closest('[data-ui-enhanced-option]');
            if (option) choose(option);
        });
        optionsWrap.addEventListener('keydown', function (event) {
            var option = event.target.closest('[data-ui-enhanced-option]');
            if (!option) return;
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault(); choose(option);
            } else if (event.key === 'Escape') {
                event.preventDefault(); close(true);
            }
        });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (menu.hidden) open();
                var first = Array.prototype.find.call(optionsWrap.querySelectorAll('[data-ui-enhanced-option]'), function (item) { return !item.hidden; });
                if (first && !search) first.focus();
            } else if (event.key === 'Escape' && !menu.hidden) {
                event.preventDefault(); close(false);
            }
        });
        if (search) {
            search.addEventListener('input', function () { filter(search.value); });
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') { event.preventDefault(); close(true); }
                if (event.key === 'ArrowDown') {
                    var first = Array.prototype.find.call(optionsWrap.querySelectorAll('[data-ui-enhanced-option]'), function (item) { return !item.hidden; });
                    if (first) { event.preventDefault(); first.focus(); }
                }
            });
        }
        document.addEventListener('pointerdown', function (event) {
            if (!menu.hidden && !root.contains(event.target)) close(false);
        });
        native.addEventListener('change', syncOptionState);
        syncOptionState();
    }

    function initFileUpload(root) {
        if (!root || root.dataset.savFileReady === '1') return;
        root.dataset.savFileReady = '1';
        var input = root.querySelector('[data-ui-file-input]');
        var trigger = root.querySelector('[data-ui-file-trigger]');
        var name = root.querySelector('[data-ui-file-name]');
        if (!input || !trigger || !name) return;
        root.classList.add('is-ready');
        var emptyText = name.textContent || 'No file selected';
        function sync() {
            var file = input.files && input.files[0] ? input.files[0] : null;
            name.textContent = file ? file.name : emptyText;
            root.classList.toggle('has-file', !!file);
            if (file) name.setAttribute('title', file.name); else name.removeAttribute('title');
        }
        trigger.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', sync);
        sync();
    }

    function initAll(context) {
        var scope = context || document;
        scope.querySelectorAll('[data-ui-phone-field]').forEach(initPhoneField);
        scope.querySelectorAll('[data-ui-enhanced-select]').forEach(initEnhancedSelect);
        scope.querySelectorAll('[data-ui-file-upload]').forEach(initFileUpload);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initAll(document); });
    } else {
        initAll(document);
    }

    // Popup/form views may be inserted or switched after page load.
    if ('MutationObserver' in window) {
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches && node.matches('[data-ui-phone-field]')) initPhoneField(node);
                    if (node.matches && node.matches('[data-ui-enhanced-select]')) initEnhancedSelect(node);
                    if (node.matches && node.matches('[data-ui-file-upload]')) initFileUpload(node);
                    initAll(node);
                });
            });
        }).observe(document.documentElement, { childList: true, subtree: true });
    }
})();
