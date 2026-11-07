(function () {
    'use strict';

    function uid() {
        return 'field_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);
    }

    function esc(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function parseOptions(value) {
        return String(value || '').split(/\r?\n/).map(function (v) { return v.trim(); }).filter(Boolean);
    }

    function fieldTypeIconSvg(type) {
        var icons = {
            text: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2"></rect><path d="M8 9h8M8 13h5"></path></svg>',
            email: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="2"></rect><path d="m5 7 7 5 7-5"></path></svg>',
            date: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14" rx="2"></rect><path d="M8 3.5v4M16 3.5v4M4 9.5h16M8 13h3M13 13h3M8 16h3"></path></svg>',
            textarea: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"></rect><path d="M7.5 9h9M7.5 12.5h9M7.5 16h6"></path></svg>',
            select: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2"></rect><path d="M7.5 10h6M16 9l2 2-2 2"></path></svg>',
            multiselect: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="4" height="4" rx="1"></rect><path d="m5 7 1 1 2-2M11 7h9"></path><rect x="4" y="13" width="4" height="4" rx="1"></rect><path d="m5 15 1 1 2-2M11 15h9"></path></svg>',
            checkbox: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"></rect><path d="m8 12 2.5 2.5L16.5 9"></path></svg>',
            radio: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><circle cx="12" cy="12" r="3" class="sav-field-type-dot"></circle></svg>',
            phone: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4h3l1 4-2 1c1 3 3 5 6 6l1-2 4 1v3c0 2-2 3-4 3C9 19 5 15 4 8c0-2 1-4 3-4Z"></path></svg>',
            number: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4 7 20M17 4l-2 16M4 9h16M3 15h16"></path></svg>',
            url: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2"></path></svg>',
            datetime: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"></rect><path d="M8 3v4M16 3v4M4 9h16M12 12v3l2 1"></path></svg>',
            country: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M4 12h16M12 4c3 3 3 13 0 16M12 4c-3 3-3 13 0 16"></path></svg>',
            address: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6 7-12a7 7 0 1 0-14 0c0 6 7 12 7 12Z"></path><circle cx="12" cy="9" r="2"></circle></svg>',
            file: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7zM14 3v5h5M12 17V11M9 14l3-3 3 3"></path></svg>',
            hidden: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12s3-5 9-5 9 5 9 5-3 5-9 5-9-5-9-5ZM4 4l16 16"></path></svg>'
        };
        return icons[type] || icons.text;
    }

    function setFieldTypeBadge(badge, type, text) {
        if (!badge) return;
        badge.textContent = '';
        badge.setAttribute('data-field-type', type || 'text');
        var icon = document.createElement('span');
        icon.className = 'sav-field-type-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = fieldTypeIconSvg(type || 'text');
        var label = document.createElement('span');
        label.textContent = text || 'Input';
        badge.appendChild(icon);
        badge.appendChild(label);
    }

    var choicePreviewSequence = 0;

    function choicePreviewMarkup(type, label, placeholder, options, required, layout) {
        var id = 'hmdia-registration-preview-choice-' + (++choicePreviewSequence);
        var marker = required ? '<i class="ui-required-marker" aria-hidden="true">*</i>' : '';
        var title = esc(label) + marker;
        var direction = layout === 'horizontal' ? 'horizontal' : 'vertical';
        if (type === 'checkbox') {
            if (options.length) {
                return '<fieldset class="ui-field-front ui-choice-scope ui-registration-checkbox-field" data-ui-checkbox-group' + (required ? ' data-ui-checkbox-group-required' : '') + ' data-ui-options-layout="' + direction + '"><legend id="' + id + '">' + title + '</legend><div class="ui-contact-checkbox-options">' + options.map(function (option, index) { return '<label class="ui-contact-checkbox"><input type="checkbox" value="' + esc(option) + '"' + (index === 0 ? ' data-ui-checkbox-group-validator' + (required ? ' required aria-required="true"' : '') : '') + ' disabled><i aria-hidden="true"></i><b>' + esc(option) + '</b></label>'; }).join('') + '</div></fieldset>';
            }
            return '<div class="ui-field-front ui-choice-scope ui-registration-checkbox-field" data-ui-options-layout="' + direction + '"><span id="' + id + '">' + title + '</span><div class="ui-contact-checkbox-options"><label class="ui-contact-checkbox"><input type="checkbox" value="1" disabled><i aria-hidden="true"></i><b>' + esc(label) + '</b></label></div></div>';
        }
        if (type === 'radio') {
            return '<fieldset class="ui-field-front ui-choice-scope ui-contact-field-radio" data-ui-options-layout="' + direction + '"><legend id="' + id + '">' + title + '</legend><div class="ui-contact-radio-options">' + options.map(function (option) { return '<label class="ui-contact-radio-option"><input type="radio" value="' + esc(option) + '" disabled><span>' + esc(option) + '</span></label>'; }).join('') + '</div></fieldset>';
        }
        var wording = window.HMDIA_Contact_Multiselect_Text || {};
        var placeholderSetting = document.querySelector('input[type="checkbox"][name="sav[reg_show_placeholders]"]');
        var showPlaceholder = !placeholderSetting || placeholderSetting.checked;
        var multiple = type === 'multiselect';
        var prompt = showPlaceholder ? (placeholder || (multiple ? (wording.placeholder || 'Select options') : (wording.singlePlaceholder || 'Select an option'))) : '';
        return '<div class="ui-field-front ui-custom-field-front ui-choice-scope" data-ui-choice-select><span id="' + id + '">' + title + '</span><select disabled' + (multiple ? ' multiple size="' + Math.max(2, Math.min(5, options.length)) + '"' : '') + ' aria-labelledby="' + id + '" data-ui-contact-multi-native data-sav-native-select data-placeholder="' + esc(prompt) + '" data-remove-label="' + esc(wording.removeLabel || 'Remove %s') + '" data-selected-label="' + esc(wording.selectedLabel || '%d options selected') + '" data-empty-label="' + esc(wording.emptyLabel || 'No options available') + '">' + (multiple ? '' : '<option value=""></option>') + options.map(function (option) { return '<option value="' + esc(option) + '">' + esc(option) + '</option>'; }).join('') + '</select></div>';
    }

    function initBuilder(builder) {
        if (!builder || builder.dataset.savCustomReady === '1') return;
        builder.dataset.savCustomReady = '1';
        var list = builder.querySelector('[data-ui-registration-fields-list]') || builder.querySelector('[data-ui-custom-fields-list]');
        var template = builder.querySelector('[data-ui-custom-field-template]');
        var add = builder.querySelector('[data-ui-add-custom-field]');
        var addMenu = builder.querySelector('[data-ui-add-field-menu]');
        var addCustom = builder.querySelector('[data-ui-add-custom-input]');
        var preview = document.querySelector('[data-form-designer-panel="reg"] [data-preview-custom-fields]');
        var maxFields = 20;
        var draggedItem = null;
        if (!list || !template || !add) return;

        function customRows() {
            return Array.prototype.slice.call(list.querySelectorAll('[data-ui-custom-field-row]'));
        }

        function fieldRows() {
            return Array.prototype.slice.call(list.querySelectorAll('[data-ui-registration-field-row]'));
        }

        function topLevelItems() { return Array.prototype.slice.call(list.children).filter(function (el) { return el.hasAttribute('data-ui-registration-field-row'); }); }
        function setConditional(row) {
            if (!row || !row.hasAttribute('data-ui-custom-field-row')) return;
            var type = row.querySelector('[data-ui-cf-type]');
            var optionsWrap = row.querySelector('[data-ui-cf-options-wrap]');
            var layoutWrap = row.querySelector('[data-ui-cf-options-layout-wrap]');
            var placeholderWrap = row.querySelector('.ui-cf-placeholder');
            if (!type) return;
            var choice = type.value === 'select' || type.value === 'multiselect' || type.value === 'checkbox' || type.value === 'radio';
            var requiredWrap = row.querySelector('.ui-custom-required-field');
            var requiredInput = row.querySelector('[data-ui-cf-required]');
            var numberSettings = row.querySelector('[data-ui-cf-number-settings]');
            var hiddenSettings = row.querySelector('[data-ui-cf-hidden-settings]');
            var fileNote = row.querySelector('[data-ui-cf-file-note]');
            var addressSettings = row.querySelector('[data-ui-cf-address-settings]');
            var addressCountryDefault = row.querySelector('[data-ui-cf-address-country-default]');
            var addressCountryPart = row.querySelector('[data-ui-cf-address-part="country"]');
            var countryDefault = row.querySelector('[data-ui-cf-country-default]');
            if (optionsWrap) optionsWrap.hidden = !choice;
            if (layoutWrap) layoutWrap.hidden = type.value !== 'checkbox' && type.value !== 'radio';
            if (placeholderWrap) placeholderWrap.hidden = type.value === 'checkbox' || type.value === 'radio' || type.value === 'hidden' || type.value === 'address' || type.value === 'file';
            if (requiredWrap) requiredWrap.hidden = type.value === 'hidden';
            if (type.value === 'hidden' && requiredInput) requiredInput.checked = false;
            if (numberSettings) numberSettings.hidden = type.value !== 'number';
            if (hiddenSettings) hiddenSettings.hidden = type.value !== 'hidden';
            if (fileNote) fileNote.hidden = type.value !== 'file';
            if (addressSettings) addressSettings.hidden = type.value !== 'address';
            if (addressCountryDefault) addressCountryDefault.hidden = type.value !== 'address' || !!(addressCountryPart && !addressCountryPart.checked);
            if (countryDefault) countryDefault.hidden = type.value !== 'phone' && type.value !== 'country';
            if (choice && type.value !== 'checkbox') {
                var options = row.querySelector('[data-ui-cf-options]');
                if (options && !options.value.trim()) options.value = 'Option 1\nOption 2';
            }
        }

        function reindex() {
            var all = fieldRows();
            var customs = customRows();
            var customIndex = 0;

            all.forEach(function (row, overallIndex) {
                row.dataset.orderIndex = String(overallIndex);
                var num = row.querySelector('[data-ui-cf-number]');
                if (num) num.textContent = String(overallIndex + 1);

                if (row.hasAttribute('data-ui-custom-field-row')) {
                    row.dataset.index = String(customIndex);
                    row.querySelectorAll('[name]').forEach(function (control) {
                        control.name = control.name.replace(/sav\[reg_custom_fields\]\[[^\]]+\]/, 'sav[reg_custom_fields][' + customIndex + ']');
                    });
                    customIndex++;
                }
            });

            if (addCustom) {
                addCustom.disabled = customs.length >= maxFields;
                addCustom.title = customs.length >= maxFields ? 'Maximum 20 custom fields' : '';
            }
            add.disabled = !!(addCustom && addCustom.disabled);
        }

        function addressPreviewMarkup(row) {
            var controls = Array.prototype.slice.call(row.querySelectorAll('[data-ui-cf-address-part]'));
            if (!controls.length) return null;
            var html = '';
            controls.forEach(function (control) {
                if (!control.checked) return;
                var part = control.getAttribute('data-ui-cf-address-part');
                var label = control.getAttribute('data-ui-cf-address-label') || '';
                var full = part === 'line1' || part === 'line2';
                if (part === 'country') {
                    var country = row.querySelector('[data-ui-cf-address-default-country]');
                    var option = country && country.options[country.selectedIndex];
                    label = option ? (option.getAttribute('data-country-name') || option.textContent) : label;
                    html += '<div class="ui-preview-custom-control is-select"><span>' + esc(label) + '</span><i aria-hidden="true"></i></div>';
                } else {
                    html += '<div class="ui-preview-custom-control' + (full ? ' is-full' : '') + '">' + esc(label) + '</div>';
                }
            });
            return html ? '<div class="ui-preview-address-grid">' + html + '</div>' : '';
        }

        function syncPreview() {
            document.dispatchEvent(new CustomEvent('sav:registration-fields-updated'));
            if (!preview) return;
            var html = '';
            customRows().forEach(function (row) {
                var labelEl = row.querySelector('[data-ui-cf-label]');
                var typeEl = row.querySelector('[data-ui-cf-type]');
                var placeholderEl = row.querySelector('[data-ui-cf-placeholder]');
                var requiredEl = row.querySelector('[data-ui-cf-required]');
                var optionsEl = row.querySelector('[data-ui-cf-options]');
                var label = labelEl ? labelEl.value.trim() : '';
                if (!label) return;
                var type = typeEl ? typeEl.value : 'text';
                if (type === 'hidden') return;
                var addressMarkup = type === 'address' ? addressPreviewMarkup(row) : null;
                if (type === 'address' && addressMarkup === '') return;
                var placeholder = placeholderEl ? placeholderEl.value.trim() : '';
                var options = parseOptions(optionsEl ? optionsEl.value : '');
                if (!options.length && type !== 'checkbox') options = ['Option 1', 'Option 2'];
                var layoutEl = row.querySelector('[data-ui-cf-options-layout]');
                if (['select', 'multiselect', 'checkbox', 'radio'].indexOf(type) !== -1) {
                    html += choicePreviewMarkup(type, label, placeholder, options, !!(requiredEl && requiredEl.checked), layoutEl ? layoutEl.value : 'vertical');
                    return;
                }
                var required = requiredEl && requiredEl.checked ? '<i class="ui-required-marker">*</i>' : '';
                html += '<div class="ui-preview-custom-field ui-preview-custom-type-' + esc(type) + '">';
                if (type === 'checkbox') {
                    html += '<div class="ui-preview-custom-choice"><i class="ui-preview-choice-box" aria-hidden="true"></i><span>' + esc(label) + required + '</span></div>';
                } else if (type === 'radio') {
                    html += '<span class="ui-preview-custom-label">' + esc(label) + required + '</span><div class="ui-preview-radio-options">';
                    options.slice(0,3).forEach(function (option) { html += '<span><i aria-hidden="true"></i>' + esc(option) + '</span>'; });
                    html += '</div>';
                } else {
                    html += '<span class="ui-preview-custom-label">' + esc(label) + required + '</span>';
                    if (type === 'textarea') {
                        html += '<div class="ui-preview-custom-control is-textarea">' + esc(placeholder || label) + '</div>';
                    } else if (type === 'select' || type === 'country') {
                        html += '<div class="ui-preview-custom-control is-select"><span>' + esc(type === 'country' ? 'Select a country' : (placeholder || options[0])) + '</span><i aria-hidden="true"></i></div>';
                    } else if (type === 'multiselect') {
                        html += '<div class="ui-preview-custom-control is-multiselect"><span>' + esc(options[0]) + '</span>' + (options[1] ? '<span>' + esc(options[1]) + '</span>' : '') + '<i aria-hidden="true"></i></div>';
                    } else if (type === 'date' || type === 'datetime') {
                        html += '<div class="ui-preview-custom-control is-date"><span>' + esc(placeholder || (type === 'datetime' ? 'YYYY-MM-DD HH:MM' : 'YYYY-MM-DD')) + '</span><b aria-hidden="true">▦</b></div>';
                    } else if (type === 'address') {
                        html += addressMarkup === null ? '<div class="ui-preview-address-grid"><div class="ui-preview-custom-control is-full">Address line 1</div><div class="ui-preview-custom-control">City</div><div class="ui-preview-custom-control is-select"><span>Country</span><i aria-hidden="true"></i></div></div>' : addressMarkup;
                    } else if (type === 'file') {
                        html += '<div class="ui-preview-custom-control is-file"><span>Choose file</span><b aria-hidden="true">↑</b></div>';
                    } else if (type === 'phone') {
                        html += '<div class="ui-preview-custom-control">+1 ' + esc(placeholder || 'Phone number') + '</div>';
                    } else if (type === 'email') {
                        html += '<div class="ui-preview-custom-control">' + esc(placeholder || 'name@example.com') + '</div>';
                    } else if (type === 'url') {
                        html += '<div class="ui-preview-custom-control">' + esc(placeholder || 'https://example.com') + '</div>';
                    } else {
                        html += '<div class="ui-preview-custom-control">' + esc(placeholder || label) + '</div>';
                    }
                }
                html += '</div>';
            });
            preview.innerHTML = html;
            if (window.HMDIA_Contact_Multiselect) window.HMDIA_Contact_Multiselect.init(preview);
        }

        function updateSummary(row) {
            if (!row) return;
            if (row.hasAttribute('data-ui-core-field')) {
                var coreBadge = row.querySelector('[data-ui-core-required-badge]');
                var coreRequired = row.querySelector('[data-ui-core-required]');
                if (coreBadge && coreRequired) coreBadge.hidden = !coreRequired.checked;
                return;
            }
            if (!row.hasAttribute('data-ui-custom-field-row')) return;
            var label = row.querySelector('[data-ui-cf-label]');
            var type = row.querySelector('[data-ui-cf-type]');
            var required = row.querySelector('[data-ui-cf-required]');
            var summary = row.querySelector('[data-ui-cf-summary]');
            var typeBadge = row.querySelector('[data-ui-cf-type-badge]');
            var requiredBadge = row.querySelector('[data-ui-cf-required-badge]');
            if (summary) summary.textContent = label && label.value.trim() ? label.value.trim() : 'New field';
            if (typeBadge && type && type.options[type.selectedIndex]) setFieldTypeBadge(typeBadge, type.value, type.options[type.selectedIndex].text);
            if (requiredBadge) requiredBadge.hidden = !(required && required.checked);
        }

        function setOpen(row, open) {
            if (!row) return;
            var isCustom = row.hasAttribute('data-ui-custom-field-row');
            var isCore = row.hasAttribute('data-ui-core-field');
            if (!isCustom && !isCore) return;
            var body = row.querySelector(isCore ? '[data-ui-core-body]' : '[data-ui-cf-body]');
            var toggle = row.querySelector(isCore ? '[data-ui-core-toggle]' : '[data-ui-cf-toggle]');
            row.classList.toggle('is-open', !!open);
            if (body) body.hidden = !open;
            if (toggle) {
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
        }

        function closeAddMenu() {
            if (addMenu) addMenu.hidden = true;
            add.setAttribute('aria-expanded', 'false');
        }

        function toggleAddMenu() {
            if (!addMenu) {
                addRow();
                return;
            }
            var opening = addMenu.hidden;
            addMenu.hidden = !opening;
            add.setAttribute('aria-expanded', opening ? 'true' : 'false');
            if (opening) {
                var first = addMenu.querySelector('button:not([disabled])');
                if (first) first.focus();
            }
        }

        function addRow() {
            if (customRows().length >= maxFields) return;
            var index = customRows().length;
            var key = uid();
            var html = template.innerHTML.replace(/__INDEX__/g, String(index)).replace(/__KEY__/g, key).replace(/__key__/g, key);
            list.insertAdjacentHTML('beforeend', html);
            var rows = customRows();
            var row = rows.length ? rows[rows.length - 1] : null;
            if (row) {
                setConditional(row);
                setOpen(row, true);
                var label = row.querySelector('[data-ui-cf-label]');
                if (label) label.focus();
            }
            reindex();
            syncPreview();
        }

        function moveTopLevel(item, direction) {
            if (!item || item.parentNode !== list) return;
            var items = topLevelItems();
            var index = items.indexOf(item);
            if (index < 0) return;
            var targetIndex = index + direction;
            if (targetIndex < 0 || targetIndex >= items.length) return;
            var target = items[targetIndex];
            if (direction < 0) list.insertBefore(item, target);
            else list.insertBefore(item, target.nextSibling);
            reindex();
            syncPreview();
        }

        add.addEventListener('click', function (event) {
            event.preventDefault();
            toggleAddMenu();
        });
        if (addCustom) addCustom.addEventListener('click', function () { addRow(); closeAddMenu(); });
        document.addEventListener('click', function (event) {
            if (!addMenu || addMenu.hidden) return;
            if (!builder.contains(event.target) || !event.target.closest('[data-ui-add-field-wrap]')) closeAddMenu();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && addMenu && !addMenu.hidden) {
                closeAddMenu();
                add.focus();
            }
        });

        list.addEventListener('click', function (event) {
            var row = event.target.closest('[data-ui-registration-field-row]');
            if (!row) return;
            if (event.target.closest('[data-ui-cf-toggle], [data-ui-core-toggle]')) {
                setOpen(row, !row.classList.contains('is-open'));
                return;
            }
            if (event.target.closest('[data-ui-cf-remove]')) {
                row.remove();
                reindex();
                syncPreview();
            }
        });

        list.addEventListener('input', function (event) {
            var row = event.target.closest('[data-ui-registration-field-row]');
            if (!row) return;
            updateSummary(row);
            syncPreview();
        });

        list.addEventListener('change', function (event) {
            var row = event.target.closest('[data-ui-registration-field-row]');
            if (!row) return;
            if (event.target.matches('[data-ui-cf-type]') && event.target.value === 'checkbox') {
                var checkboxOptions = row.querySelector('[data-ui-cf-options]');
                var wording = window.HMDIA_Registration_Admin || {};
                if (checkboxOptions && !checkboxOptions.value.trim()) checkboxOptions.value = (wording.choiceOptionOne || 'Option 1') + '\n' + (wording.choiceOptionTwo || 'Option 2');
            }
            setConditional(row);
            updateSummary(row);
            syncPreview();
        });

        list.addEventListener('dragstart', function (event) {
            var handle = event.target.closest('[data-ui-field-drag-handle]');
            if (!handle) { event.preventDefault(); return; }
            draggedItem = handle.closest('[data-ui-registration-field-row]');
            if (draggedItem) { draggedItem.classList.add('is-dragging'); if (event.dataTransfer) event.dataTransfer.setData('text/plain','sav-registration-field'); }
        });
        list.addEventListener('dragover', function (event) {
            if (!draggedItem) return;
            event.preventDefault();
            var row = event.target.closest('[data-ui-registration-field-row]');
            if (row && row !== draggedItem && row.parentNode === list) {
                var rect = row.getBoundingClientRect();
                list.insertBefore(draggedItem, event.clientY < rect.top + rect.height/2 ? row : row.nextSibling);
            }
        });
        function finishDrag() {
            if (draggedItem) draggedItem.classList.remove('is-dragging');
            draggedItem = null; reindex(); syncPreview();
        }
        list.addEventListener('drop', function (event) { event.preventDefault(); finishDrag(); });
        list.addEventListener('dragend', finishDrag);
        list.addEventListener('keydown', function (event) {
            var handle = event.target.closest('[data-ui-field-drag-handle]');
            if (!handle || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) return;
            event.preventDefault(); moveTopLevel(handle.closest('[data-ui-registration-field-row]'), event.key === 'ArrowUp' ? -1 : 1); handle.focus();
        });
        // Authentication UI may lock Phone as required when its registration method changes.
        // Read the existing controls after that UI has synchronized; do not change their values.
        document.addEventListener('change', function (event) {
            if (!event.target.matches('[name="sav[registration_method]"]')) return;
            window.setTimeout(function () { fieldRows().forEach(updateSummary); }, 0);
        });
        customRows().forEach(function (row) { setConditional(row); updateSummary(row); setOpen(row, false); });
        reindex();
        syncPreview();
    }

    function updatePhonePreview(select) {
        var preview = document.querySelector('[data-form-designer-panel="reg"] [data-preview-phone-country]');
        if (!preview || !select || !select.options.length) return;
        var text = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : '';
        var match = text.match(/^([^\s]+).*?(\+[^)]+)\)?$/);
        preview.textContent = match ? match[1] + ' ' + match[2] : text;
    }

    function init() {
        document.querySelectorAll('[data-ui-custom-fields-builder]').forEach(initBuilder);
        var phoneCountry = document.querySelector('[name="sav[reg_phone_default_country]"]');
        if (phoneCountry) {
            updatePhonePreview(phoneCountry);
            phoneCountry.addEventListener('change', function () { updatePhonePreview(phoneCountry); });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
