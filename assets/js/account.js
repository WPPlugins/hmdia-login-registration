(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.HMDIA_Login_Account || !HMDIA_Login_Account.ajaxUrl || !HMDIA_Login_Account.nonce || !window.HMDIA_Registration_Compat || typeof HMDIA_Registration_Compat.formReady !== 'function' || typeof HMDIA_Registration_Compat.appendFormToParams !== 'function') return;
        var roots = document.querySelectorAll('[data-ui-account]');
        if (!roots.length) return;
        function message(el, text, ok) {
            if (!el) return;
            el.textContent = text || '';
            el.hidden = !text;
            el.classList.toggle('is-success', !!ok);
            el.classList.toggle('is-error', !ok && !!text);
        }
        function rawRequest(action, form, extra) {
            var body = new URLSearchParams();
            body.append('action', action);
            body.append('nonce', HMDIA_Login_Account.nonce);
            if (form && window.HMDIA_Registration_Compat && typeof HMDIA_Registration_Compat.appendFormToParams === 'function') HMDIA_Registration_Compat.appendFormToParams(form, body);
            if (extra) Object.keys(extra).forEach(function (key) {
                if (extra[key] !== undefined && extra[key] !== null) body.append(key, String(extra[key]));
            });
            return fetch(HMDIA_Login_Account.ajaxUrl, {
                method: 'POST', credentials: 'same-origin', headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                }, body: body.toString()
            }).then(function (r) {
                return r.json();
            });
        }
        var recentAuthPromise = null;
        function ensureRecentAuth() {
            if (recentAuthPromise) return recentAuthPromise;
            recentAuthPromise = rawRequest('hmdia_registration_sensitive_auth_begin').then(function (begin) {
                if (!begin || !begin.success) throw new Error(begin && begin.data && begin.data.message ? begin.data.message: HMDIA_Login_Account.strings.generic);
                return new Promise(function (resolve, reject) {
                    var data = begin.data || {
                    }, method = data.method || 'password';
                    var overlay = document.createElement('div');
                    overlay.className = 'ui-reauth-overlay';
                    overlay.setAttribute('data-hmdia-form-design', '');
                    var paletteSource = document.activeElement && document.activeElement.closest ? document.activeElement.closest('[data-ui-account]') : null;
                    paletteSource = paletteSource || roots[0];
                    if (paletteSource && window.getComputedStyle) {
                        var palette = window.getComputedStyle(paletteSource);
                        var primaryColor = palette.getPropertyValue('--ui-account-primary').trim() || palette.getPropertyValue('--ui-primary').trim();
                        if (primaryColor) overlay.style.setProperty('--ui-primary', primaryColor);
                    }
                    var dialog = document.createElement('div');
                    dialog.className = 'ui-reauth-dialog';
                    dialog.setAttribute('role', 'dialog');
                    dialog.setAttribute('aria-modal', 'true');
                    dialog.setAttribute('aria-label', HMDIA_Login_Account.strings.reauthTitle || 'Confirm your identity');
                    var title = document.createElement('h3');
                    title.textContent = HMDIA_Login_Account.strings.reauthTitle || 'Confirm your identity';
                    var intro = document.createElement('p');
                    intro.className = 'ui-reauth-copy';
                    intro.textContent = data.message || '';
                    var label = document.createElement('label');
                    label.className = 'ui-reauth-field';
                    var labelText = document.createElement('span');
                    labelText.textContent = method === 'password' ?(HMDIA_Login_Account.strings.reauthPassword || 'Current password'):(HMDIA_Login_Account.strings.reauthCode || 'Verification code');
                    var input = document.createElement('input');
                    input.type = method === 'password' ? 'password': 'text';
                    input.autocomplete = method === 'password' ? 'current-password': 'one-time-code';
                    input.inputMode = method === 'password' ? 'text': 'numeric';
                    label.appendChild(labelText);
                    label.appendChild(input);
                    var error = document.createElement('div');
                    error.className = 'ui-reauth-error';
                    error.hidden = true;
                    var actions = document.createElement('div');
                    actions.className = 'ui-reauth-actions';
                    var cancel = document.createElement('button');
                    cancel.type = 'button';
                    cancel.className = 'ui-reauth-cancel';
                    cancel.textContent = HMDIA_Login_Account.strings.reauthCancel || 'Cancel';
                    var confirm = document.createElement('button');
                    confirm.type = 'button';
                    confirm.className = 'ui-reauth-confirm';
                    confirm.textContent = HMDIA_Login_Account.strings.reauthConfirm || 'Confirm';
                    actions.appendChild(cancel);
                    actions.appendChild(confirm);
                    dialog.appendChild(title);
                    if (intro.textContent) dialog.appendChild(intro);
                    dialog.appendChild(label);
                    dialog.appendChild(error);
                    dialog.appendChild(actions);
                    overlay.appendChild(dialog);
                    document.body.appendChild(overlay);
                    function close() {
                        if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
                    }
                    function fail(text) {
                        error.textContent = text || HMDIA_Login_Account.strings.generic;
                        error.hidden = false;
                        confirm.disabled = false;
                        cancel.disabled = false;
                        input.focus();
                    }
                    cancel.addEventListener('click', function () {
                        close();
                        reject(new Error('cancelled'));
                    });
                    overlay.addEventListener('click', function (e) {
                        if (e.target === overlay) {
                            close();
                            reject(new Error('cancelled'));
                        }
                    });
                    input.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            confirm.click();
                        }
                        if (e.key === 'Escape') {
                            e.preventDefault();
                            cancel.click();
                        }
                    });
                    confirm.addEventListener('click', function () {
                        var value = input.value || '';
                        if (!value) {
                            fail(method === 'password' ?(HMDIA_Login_Account.strings.reauthPassword || 'Current password'):(HMDIA_Login_Account.strings.reauthCode || 'Verification code'));
                            return;
                        }
                        confirm.disabled = true;
                        cancel.disabled = true;
                        error.hidden = true;
                        rawRequest('hmdia_registration_sensitive_auth_confirm', null, {
                            method: method, value: value, token: data.token || ''
                        }).then(function (res) {
                            if (res && res.success) {
                                close();
                                resolve(true);
                                return;
                            }
                            fail(res && res.data && res.data.message ? res.data.message: HMDIA_Login_Account.strings.generic);
                        }).catch (function () {
                            fail(HMDIA_Login_Account.strings.generic);
                        });
                    });
                    window.setTimeout(function () {
                        input.focus();
                    }, 30);
                });
            }).finally(function () {
                recentAuthPromise = null;
            });
            return recentAuthPromise;
        }
        function request(action, form) {
            return rawRequest(action, form).then(function (res) {
                if (res && res.success === false && res.data && res.data.code === 'reauth_required') {
                    return ensureRecentAuth().then(function () {
                        return rawRequest(action, form);
                    });
                }
                return res;
            });
        }
        function setPasswordVisibility(button, visible) {
            var field = button && button.parentNode ? button.parentNode.querySelector('input'): null;
            if (!field) return;
            field.type = visible ? 'text': 'password';
            button.setAttribute('aria-pressed', visible ? 'true': 'false');
            var label = button.getAttribute(visible ? 'data-ui-hide-label': 'data-ui-show-label') ||(visible ? 'Hide password': 'Show password');
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
        }
        function hidePasswordFields(scope) {
            scope.querySelectorAll('[data-ui-account-password-toggle]').forEach(function (button) {
                setPasswordVisibility(button, false);
            });
        }
        roots.forEach(function (root, rootIndex) {
            var tabs = root.querySelectorAll('[data-ui-account-tab]');
            var panels = root.querySelectorAll('[data-ui-account-panel]');
            function activate(name) {
                tabs.forEach(function (btn) {
                    var active = btn.getAttribute('data-ui-account-tab') === name;
                    btn.classList.toggle('active', active);
                    btn.setAttribute('aria-selected', active ? 'true': 'false');
                });
                panels.forEach(function (panel) {
                    var active = panel.getAttribute('data-ui-account-panel') === name;
                    panel.classList.toggle('active', active);
                    panel.hidden = !active;
                });
                if (rootIndex === 0) {
                    try {
                        window.sessionStorage.setItem('savAccountSection', name);
                    } catch (e) {
                    }
                }
            }
            tabs.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activate(btn.getAttribute('data-ui-account-tab'));
                });
            });
            root.addEventListener('click', function (e) {
                var passwordToggle = e.target.closest('[data-ui-account-password-toggle]');
                if (!passwordToggle || !root.contains(passwordToggle)) return;
                e.preventDefault();
                setPasswordVisibility(passwordToggle, passwordToggle.getAttribute('aria-pressed') !== 'true');
            });
            var query = new URLSearchParams(window.location.search);
            var forcedSecurity = query.get('sav_enroll_2fa') === '1' && root.querySelector('[data-ui-account-tab="security"]');
            if (forcedSecurity) activate('security');
            var requestedSection = query.get('sav_account_section') || '';
            var forcedSection = !forcedSecurity && /^[A-Za-z0-9_-]+$/.test(requestedSection) && root.querySelector('[data-ui-account-tab="' + requestedSection + '"]');
            if (forcedSection) activate(requestedSection);
            if (!forcedSecurity && !forcedSection && rootIndex === 0 && tabs.length) {
                try {
                    var saved = window.sessionStorage.getItem('savAccountSection');
                    if (saved && root.querySelector('[data-ui-account-tab="' + saved + '"]')) activate(saved);
                } catch (e) {
                }
            }
            var profileForms = root.querySelectorAll('[data-ui-account-profile-form]');
            profileForms.forEach(function (profileForm) {
                profileForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var msg = profileForm.parentNode.querySelector('[data-ui-account-profile-message]') || root.querySelector('[data-ui-account-profile-message]');
                    var btn = profileForm.querySelector('button[type=submit]');
                    var old = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = HMDIA_Login_Account.strings.working;
                    message(msg, '', false);
                    request('hmdia_registration_account_profile_update', profileForm).then(function (res) {
                        if (res && res.success) {
                            if (res.data && res.data.current_email) {
                                var email = profileForm.querySelector('[name="user_email"]');
                                if (email) email.value = res.data.current_email;
                            }
                            var currentPassword = profileForm.querySelector('[name="current_password"]');
                            if (currentPassword) currentPassword.value = '';
                            hidePasswordFields(profileForm);
                        }
                        message(msg, res && res.data && res.data.message ? res.data.message:(res.success ? HMDIA_Login_Account.strings.saved: HMDIA_Login_Account.strings.generic), !!res.success);
                    }).catch (function () {
                        message(msg, HMDIA_Login_Account.strings.generic, false);
                    }).finally(function () {
                        btn.disabled = false;
                        btn.textContent = old;
                    });
                });
                HMDIA_Registration_Compat.formReady(profileForm);
            });
            var passwordForms = root.querySelectorAll('[data-ui-account-password-form]');
            passwordForms.forEach(function (passwordForm) {
                var newPass = passwordForm.querySelector('[data-ui-new-password]');
                var strength = passwordForm.querySelector('[data-ui-password-strength]') || root.querySelector('[data-ui-password-strength]');
                if (newPass && strength) newPass.addEventListener('input', function () {
                    var v = newPass.value;
                    var score = 0;
                    if (v.length >= 8) score ++;
                    if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score ++;
                    if (/\d/.test(v)) score ++;
                    if (/[^A-Za-z0-9]/.test(v)) score ++;
                    strength.className = 'ui-password-strength ' +(score <= 1 ? 'is-weak': score === 2 ? 'is-fair': score === 3 ? 'is-good': 'is-strong');
                });
                passwordForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var msg = passwordForm.parentNode.querySelector('[data-ui-account-password-message]') || root.querySelector('[data-ui-account-password-message]');
                    var n = passwordForm.querySelector('[name=new_password]').value;
                    var c = passwordForm.querySelector('[name=confirm_password]').value;
                    if (n !== c) {
                        message(msg, HMDIA_Login_Account.strings.passwordMismatch, false);
                        return;
                    }
                    var btn = passwordForm.querySelector('button[type=submit]');
                    var old = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = HMDIA_Login_Account.strings.working;
                    request('hmdia_registration_account_password_change', passwordForm).then(function (res) {
                        message(msg, res && res.data && res.data.message ? res.data.message:(res.success ? HMDIA_Login_Account.strings.passwordChanged: HMDIA_Login_Account.strings.generic), !!res.success);
                        if (res.success) {
                            passwordForm.reset();
                            hidePasswordFields(passwordForm);
                            if (strength) strength.className = 'ui-password-strength';
                        }
                    }).catch (function () {
                        message(msg, HMDIA_Login_Account.strings.generic, false);
                    }).finally(function () {
                        btn.disabled = false;
                        btn.textContent = old;
                    });
                });
                HMDIA_Registration_Compat.formReady(passwordForm);
            });
            var logoutButtons = root.querySelectorAll('[data-ui-account-logout-others]');
            logoutButtons.forEach(function (logoutOthers) {
                logoutOthers.addEventListener('click', function () {
                    if (!window.confirm(HMDIA_Login_Account.strings.logoutOthers)) return;
                    var msg = logoutOthers.parentNode.parentNode.querySelector('[data-ui-account-sessions-message]') || root.querySelector('[data-ui-account-sessions-message]');
                    var old = logoutOthers.textContent;
                    logoutOthers.disabled = true;
                    logoutOthers.textContent = HMDIA_Login_Account.strings.working;
                    request('hmdia_registration_account_logout_others').then(function (res) {
                        message(msg, res && res.data && res.data.message ? res.data.message:(res.success ? HMDIA_Login_Account.strings.logoutDone: HMDIA_Login_Account.strings.generic), !!res.success);
                        if (res.success) window.setTimeout(function () {
                            window.location.reload();
                        }, 650);
                    }).catch (function () {
                        message(msg, HMDIA_Login_Account.strings.generic, false);
                    }).finally(function () {
                        logoutOthers.disabled = false;
                        logoutOthers.textContent = old;
                    });
                });
            });
            var labels = root.querySelector('.ui-account-security-labels');
            if (labels) {
                try {
                    var labelData = JSON.parse(labels.textContent || '{}');
                    var add = root.querySelector('[data-ui-passkey-add]');
                    if (add && labelData.addPasskey) add.textContent = labelData.addPasskey;
                } catch (e) {
                }
            }
        });
    });
})();
