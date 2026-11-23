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
        var contactNative = root.hasAttribute('data-ui-contact-phone') ? root.querySelector('[data-contact-phone-country-native]') : null;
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
            if (contactNative && countryValue.value === 'GB') {
                raw = raw.replace(/^\D*0(?=\D*[1-9])/, '');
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
            if (contactNative) positionContactMenu();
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

        function choose(option, restoreFocus) {
            if (!option) return;
            optionsWrap.querySelectorAll('[data-country]').forEach(function (item) {
                var selected = item === option;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
                if (contactNative) item.tabIndex = selected ? 0 : -1;
            });
            countryValue.value = option.getAttribute('data-country') || '';
            dial.textContent = option.getAttribute('data-dial') || '';
            if (contactNative) {
                var countryLabel = trigger.getAttribute('data-contact-phone-label');
                if (countryLabel) trigger.setAttribute('aria-label', countryLabel.replace('%1$s', option.getAttribute('data-country-name') || countryValue.value).replace('%2$s', dial.textContent));
            }
            var optionFlag = option.querySelector('.ui-phone-option-flag');
            if (flag && optionFlag) {
                // WordPress may replace contact flag text with an emoji image.
                flag.textContent = contactNative ? (option.getAttribute('data-flag') || optionFlag.textContent) : optionFlag.textContent;
            }
            syncFull();
            closeMenu(restoreFocus !== false);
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
        if (contactNative) {
            var positionContactMenu = function () {
                var rect = trigger.getBoundingClientRect();
                var viewport = window.innerHeight || document.documentElement.clientHeight;
                var below = Math.max(0, viewport - rect.bottom - 18);
                var above = Math.max(0, rect.top - 18);
                var useAbove = below < 200 && above > below;
                var available = Math.max(80, Math.min(320, useAbove ? above : below));
                menu.style.top = useAbove ? 'auto' : 'calc(100% + 7px)';
                menu.style.bottom = useAbove ? 'calc(100% + 7px)' : 'auto';
                menu.style.maxHeight = available + 'px';
                optionsWrap.style.maxHeight = Math.max(35, available - 58) + 'px';
            };
            function visiblePhoneOptions() {
                return Array.prototype.filter.call(optionsWrap.querySelectorAll('[data-country]'), function (option) { return !option.hidden; });
            }
            optionsWrap.querySelectorAll('[data-country]').forEach(function (option) { option.tabIndex = option.getAttribute('aria-selected') === 'true' ? 0 : -1; });
            optionsWrap.addEventListener('focusin', function (event) {
                var active = event.target.closest('[data-country]');
                if (active) optionsWrap.querySelectorAll('[data-country]').forEach(function (option) { option.tabIndex = option === active ? 0 : -1; });
            });
            trigger.addEventListener('keydown', function (event) {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
                event.preventDefault();
                openMenu();
                window.setTimeout(function () {
                    var choices = visiblePhoneOptions();
                    var selected = choices.find(function (option) { return option.getAttribute('aria-selected') === 'true'; });
                    if (selected || choices.length) (selected || choices[event.key === 'ArrowUp' ? choices.length - 1 : 0]).focus();
                }, 0);
            });
            root.addEventListener('keydown', function (event) {
                if (menu.hidden || event.defaultPrevented) return;
                if (event.key === 'Escape') { event.preventDefault(); closeMenu(true); return; }
                var option = event.target.closest('[data-country]');
                if (!option || ['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(event.key) === -1) return;
                var choices = visiblePhoneOptions();
                var index = choices.indexOf(option);
                if (!choices.length) return;
                event.preventDefault();
                var next = event.key === 'Home' ? 0 : (event.key === 'End' ? choices.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length);
                choices[next].focus();
            });
            root.addEventListener('focusout', function (event) {
                if (!menu.hidden && !root.contains(event.relatedTarget)) closeMenu(false);
            });
            window.addEventListener('resize', function () { if (!menu.hidden) positionContactMenu(); });
            window.addEventListener('scroll', function () { if (!menu.hidden) positionContactMenu(); }, true);
            if (form) form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    var option = Array.prototype.find.call(optionsWrap.querySelectorAll('[data-country]'), function (item) { return item.getAttribute('data-country') === contactNative.value; });
                    choose(option, false);
                }, 0);
            });
            contactNative.hidden = true;
            trigger.hidden = false;
        }
        syncFull();
    }

    // Contact controls keep their native validation source behind an accessible trigger.
    function initContactProxyValidity(native, trigger, root) {
        if (!root.closest('.ui-contact')) return false;
        native.tabIndex = -1;
        native.setAttribute('aria-hidden', 'true');
        var description = trigger.getAttribute('aria-describedby') || '';
        var error = document.createElement('small');
        error.className = 'ui-contact-control-error';
        error.hidden = true;
        error.id = 'hmdia-contact-control-error-' + Math.random().toString(36).slice(2, 12);
        error.setAttribute('role', 'alert');
        root.parentNode.insertBefore(error, root.nextSibling);
        function syncState() {
            trigger.disabled = native.disabled;
            if (native.required) trigger.setAttribute('aria-required', 'true'); else trigger.removeAttribute('aria-required');
            if (!trigger.hasAttribute('aria-labelledby') && native.getAttribute('aria-labelledby')) trigger.setAttribute('aria-labelledby', native.getAttribute('aria-labelledby'));
            if (native.disabled || native.validity.valid) {
                error.hidden = true; error.textContent = '';
                trigger.removeAttribute('aria-invalid'); root.classList.remove('is-invalid');
                if (description) trigger.setAttribute('aria-describedby', description); else trigger.removeAttribute('aria-describedby');
            }
        }
        native.addEventListener('invalid', function (event) {
            event.preventDefault();
            error.textContent = native.validationMessage;
            error.hidden = false;
            trigger.setAttribute('aria-invalid', 'true'); root.classList.add('is-invalid');
            trigger.setAttribute('aria-describedby', (description + ' ' + error.id).trim());
            var firstInvalid = native.form ? native.form.querySelector('input:invalid,select:invalid,textarea:invalid') : native;
            if (firstInvalid === native) trigger.focus();
        });
        native.addEventListener('change', syncState);
        if ('MutationObserver' in window) new MutationObserver(syncState).observe(native, { attributes: true, attributeFilter: ['required', 'disabled'] });
        syncState();
        return true;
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
        var contactProxy = initContactProxyValidity(native, trigger, root);
        if (contactProxy) optionsWrap.querySelectorAll('[data-ui-enhanced-option]').forEach(function (option) { option.tabIndex = -1; });
        var placeholder = contactProxy ? root.getAttribute('data-placeholder') || '' : (value.classList.contains('is-placeholder') ? value.textContent : '');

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
            if (contactProxy && native.disabled) return;
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            root.classList.add('is-open');
            if (search) window.setTimeout(function () { search.focus(); }, 0);
        }
        function choose(option) {
            if (contactProxy && native.disabled) return;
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
            if (contactProxy && ['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(event.key) !== -1) {
                event.preventDefault();
                var visible = Array.prototype.filter.call(optionsWrap.querySelectorAll('[data-ui-enhanced-option]'), function (item) { return !item.hidden && !item.disabled; });
                var index = visible.indexOf(option);
                var target = event.key === 'Home' ? 0 : (event.key === 'End' ? visible.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + visible.length) % visible.length);
                if (visible[target]) visible[target].focus();
                return;
            }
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
        if (contactProxy) root.addEventListener('focusout', function () {
            window.setTimeout(function () { if (!root.contains(document.activeElement)) close(false); }, 0);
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
        initContactProxyValidity(input, trigger, root);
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
