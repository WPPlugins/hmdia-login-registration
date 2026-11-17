(function () {
  'use strict';
  var config = window.HMDIA_Registration_Email_2FA;
  if (!config) return;
  function text(key, fallback) { return config.strings && config.strings[key] ? config.strings[key] : fallback; }
  function post(action, values, profile) {
    var body = new URLSearchParams();
    body.append('action', action);
    body.append('nonce', profile ? config.profileNonce : config.nonce);
    Object.keys(values || {}).forEach(function (key) { body.append(key, values[key]); });
    return fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString() }).then(function (response) { return response.json(); });
  }
  function message(element, value, error) {
    if (!element) return;
    element.hidden = !value;
    element.textContent = value || '';
    element.classList.toggle('is-error', !!error);
    element.classList.toggle('is-success', !!value && !error);
    element.setAttribute('role', error ? 'alert' : 'status');
  }
  function result(response) {
    if (!response || !response.success) throw new Error(response && response.data && response.data.message ? response.data.message : text('generic', 'Something went wrong. Please try again.'));
    return response.data || {};
  }
  function node(tag, className, value) {
    var element = document.createElement(tag);
    if (className) element.className = className;
    if (value) element.textContent = value;
    return element;
  }
  var activeDialog = false;
  function dialog(title, description, build) {
    if (activeDialog) return Promise.resolve(false);
    activeDialog = true;
    var previous = document.activeElement;
    var overlay = node('div', 'hmdia-email-2fa-dialog-overlay');
    var paletteSource = previous && previous.closest ? previous.closest('[data-ui-account], .ui-account-shell, [data-hmdia-email-2fa-profile]') : null;
    paletteSource = paletteSource || document.querySelector('[data-ui-account], .ui-account-shell, [data-hmdia-email-2fa-profile]');
    if (paletteSource && window.getComputedStyle) {
      var palette = window.getComputedStyle(paletteSource);
      var primaryColor = palette.getPropertyValue('--ui-account-primary').trim() || palette.getPropertyValue('--ui-primary').trim();
      if (primaryColor) overlay.style.setProperty('--ui-primary', primaryColor);
    }
    var panel = node('div', 'hmdia-email-2fa-dialog');
    var heading = node('h2', '', title);
    var id = 'hmdia-email-2fa-dialog-' + Date.now();
    heading.id = id;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'true');
    panel.setAttribute('aria-labelledby', id);
    panel.tabIndex = -1;
    panel.appendChild(heading);
    if (description) panel.appendChild(node('p', '', description));
    var actions = node('div', 'hmdia-email-2fa-dialog-actions');
    var confirm = node('button', 'button button-primary', text('confirm', 'Confirm'));
    var cancel = node('button', 'button', text('cancel', 'Cancel'));
    confirm.type = cancel.type = 'button';
    actions.appendChild(confirm);
    actions.appendChild(cancel);
    var status = node('p', 'hmdia-email-2fa-message');
    status.hidden = true;
    panel.appendChild(status);
    panel.appendChild(actions);
    overlay.appendChild(panel);
    document.body.appendChild(overlay);
    panel.focus();
    var overflow = document.body.style.getPropertyValue('overflow');
    var overflowPriority = document.body.style.getPropertyPriority('overflow');
    document.body.style.setProperty('overflow', 'hidden');
    var background = Array.prototype.filter.call(document.body.children, function (element) { return element !== overlay; }).map(function (element) {
      var state = { element: element, inert: element.hasAttribute('inert'), hidden: element.getAttribute('aria-hidden') };
      element.setAttribute('inert', '');
      element.setAttribute('aria-hidden', 'true');
      return state;
    });
    var busy = false;
    var closed = false;
    var done;
    var promise = new Promise(function (resolve) { done = resolve; });
    function close(value) {
      if (closed || busy) return;
      closed = true;
      document.removeEventListener('keydown', onKey);
      background.forEach(function (state) {
        if (!state.inert) state.element.removeAttribute('inert');
        if (state.hidden === null) state.element.removeAttribute('aria-hidden'); else state.element.setAttribute('aria-hidden', state.hidden);
      });
      if (overflow) document.body.style.setProperty('overflow', overflow, overflowPriority); else document.body.style.removeProperty('overflow');
      overlay.remove();
      activeDialog = false;
      if (previous && previous.focus && document.documentElement.contains(previous)) previous.focus();
      done(value);
    }
    function onKey(event) {
      if (event.key === 'Escape') { event.preventDefault(); close(false); }
      if (event.key !== 'Tab') return;
      var items = Array.prototype.filter.call(panel.querySelectorAll('button,input,a[href],[tabindex]'), function (item) { return !item.disabled && item.tabIndex !== -1 && !item.hidden; });
      if (!items.length) { event.preventDefault(); panel.focus(); return; }
      var first = items[0];
      var last = items[items.length - 1];
      if (event.shiftKey && (document.activeElement === first || document.activeElement === panel)) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
    cancel.addEventListener('click', function () { close(false); });
    overlay.addEventListener('click', function (event) { if (event.target === overlay) close(false); });
    document.addEventListener('keydown', onKey);
    build({ panel: panel, actions: actions, confirm: confirm, status: status, close: close, busy: function (value) { busy = value; confirm.disabled = cancel.disabled = value; } });
    var firstInput = panel.querySelector('input');
    (firstInput || confirm).focus();
    return promise;
  }
  function confirmAction(description) {
    return dialog(text('reauthTitle', 'Confirm your identity'), description, function (ui) { ui.confirm.addEventListener('click', function () { ui.close(true); }); });
  }
  function verifyCredential(heading, data, send) {
    return dialog(heading, data.message || '', function (ui) {
      var label = node('label', 'hmdia-email-2fa-dialog-field');
      var title = node('span', '', data.method === 'password' ? text('reauthPassword', 'Current password') : text('reauthCode', 'Email OTP'));
      var input = node('input');
      input.type = data.method === 'password' ? 'password' : 'text';
      input.autocomplete = data.method === 'password' ? 'current-password' : 'one-time-code';
      if (data.method !== 'password') { input.inputMode = 'numeric'; input.maxLength = 8; }
      label.appendChild(title);
      label.appendChild(input);
      ui.panel.insertBefore(label, ui.status);
      function submit() {
        if (ui.confirm.disabled) return;
        if (!input.value) { input.focus(); return; }
        ui.busy(true);
        send(input.value).then(function (data) {
          input.value = '';
          ui.busy(false);
          ui.close(data || true);
        }).catch(function (error) {
          input.value = '';
          message(ui.status, error.message || text('generic', 'Something went wrong. Please try again.'), true);
          ui.busy(false);
          input.focus();
        });
      }
      ui.confirm.addEventListener('click', submit);
      input.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); submit(); } });
    });
  }
  function reauthenticate() {
    return post('hmdia_registration_sensitive_auth_begin', {}, true).then(result).then(function (data) {
      return verifyCredential(text('reauthTitle', 'Confirm your identity'), data, function (value) {
        return post('hmdia_registration_sensitive_auth_confirm', { method: data.method, token: data.token || '', value: value }, true).then(result);
      });
    });
  }
  function protectedPost(action, values) {
    return post(action, values, true).then(function (response) {
      if (response && !response.success && response.data && response.data.code === 'reauth_required') {
        return reauthenticate().then(function (confirmed) {
          if (!confirmed) throw new Error(text('cancel', 'Cancel'));
          return post(action, values, true).then(result);
        });
      }
      return result(response);
    });
  }
  function initProfile(profile) {
    if (profile.getAttribute('data-hmdia-email-2fa-initialized')) return;
    profile.setAttribute('data-hmdia-email-2fa-initialized', '1');
    var status = profile.querySelector('[data-hmdia-email-2fa-status]');
    var busy = false;
    function run(control, action, values, update) {
      if (busy) return;
      busy = true;
      control.disabled = true;
      message(status, text('working', 'Please wait…'), false);
      protectedPost(action, values).then(function (data) {
        if (!data.verification_required) return data;
        return verifyCredential(text('verifyEmail', 'Verify your email'), data, function (code) {
          return post(action, { method: 'email', enabled: '1', enrollment_code: code }, true).then(result);
        }).then(function (verified) {
          if (!verified) throw new Error(text('cancel', 'Cancel'));
          return verified;
        });
      }).then(function (data) {
        if (update) update(data);
        message(status, data.message || text('enabled', 'Enabled'), false);
        if (data.redirect) window.location.assign(data.redirect);
      }).catch(function (error) {
        if (control.type === 'checkbox') control.checked = !control.checked;
        message(status, error.message || text('generic', 'Something went wrong. Please try again.'), true);
      }).finally(function () {
        control.disabled = false;
        busy = false;
        if (document.activeElement === document.body || document.activeElement === document.documentElement) control.focus();
      });
    }
    profile.addEventListener('change', function (event) {
      var control = event.target;
      if (busy) { if (control.type === 'checkbox') control.checked = !control.checked; return; }
      if (control.matches('[data-ui-method-toggle]')) {
        run(control, 'sav_2fa_method_preference', { method: 'email', enabled: control.checked ? '1' : '0' }, function (data) {
          control.checked = !!data.enabled;
          var overall = profile.querySelector('[data-ui-2fa-preference]');
          if (overall) overall.checked = !!data.overall;
          var enrollmentNotice = profile.querySelector('[data-ui-2fa-enrollment-notice]');
          if (enrollmentNotice && data.enabled && data.overall) enrollmentNotice.hidden = true;
          var recovery = profile.querySelector('[data-ui-recovery-regenerate]');
          if (recovery) recovery.disabled = !data.enabled;
        });
      } else if (control.matches('[data-ui-2fa-preference]')) {
        run(control, 'sav_2fa_preference', { enabled: control.checked ? '1' : '0' }, function (data) { control.checked = !!data.enabled; });
      }
    });
    profile.addEventListener('click', function (event) {
      var button = event.target.closest('[data-ui-recovery-regenerate],[data-ui-admin-reset-auth]');
      if (!button || busy) return;
      event.preventDefault();
      var recovery = button.matches('[data-ui-recovery-regenerate]');
      busy = true;
      button.disabled = true;
      confirmAction(text(recovery ? 'confirmRecovery' : 'confirmReset', recovery ? 'Generate new recovery codes? Existing unused recovery codes will stop working.' : 'Reset this user’s Email OTP and recovery codes?')).then(function (confirmed) {
        busy = false;
        button.disabled = false;
        if (!confirmed) {
          if (document.activeElement === document.body || document.activeElement === document.documentElement) button.focus();
          return;
        }
        run(button, recovery ? 'sav_recovery_regenerate' : 'sav_strong_auth_admin_reset', recovery ? {} : { user_id: profile.getAttribute('data-ui-admin-user-id') || '' }, function (data) {
          if (!recovery) return;
          var target = profile.querySelector('[data-ui-recovery-codes]');
          if (!target || !Array.isArray(data.recovery_codes)) return;
          target.textContent = '';
          target.appendChild(node('p', '', text('savedCodes', 'Save these recovery codes now. They will not be shown again.')));
          var grid = node('div', 'hmdia-email-2fa-recovery-grid');
          data.recovery_codes.forEach(function (code) { grid.appendChild(node('code', '', String(code))); });
          target.appendChild(grid);
          target.hidden = false;
        });
      });
    });
  }
  function initNative(challenge) {
    if (challenge.getAttribute('data-hmdia-email-2fa-initialized')) return;
    challenge.setAttribute('data-hmdia-email-2fa-initialized', '1');
    var token = challenge.getAttribute('data-flow-token') || '';
    var methods = (challenge.getAttribute('data-methods') || '').split(',').filter(function (method) { return method === 'email' || method === 'recovery'; });
    var chooser = challenge.querySelector('[data-ui-native-2fa-methods]');
    var codeWrap = challenge.querySelector('[data-ui-native-2fa-code-wrap]');
    var codeLabel = challenge.querySelector('[data-ui-native-2fa-code-label]');
    var input = challenge.querySelector('[data-ui-native-2fa-code]');
    var verify = challenge.querySelector('[data-ui-native-2fa-verify]');
    var resend = challenge.querySelector('[data-ui-native-2fa-resend]');
    var change = challenge.querySelector('[data-ui-native-2fa-change]');
    var status = challenge.querySelector('[data-ui-native-2fa-status]');
    var selected = '';
    var busy = false;
    function request(action, values, success) {
      if (busy) return;
      busy = true;
      var controls = Array.prototype.slice.call(challenge.querySelectorAll('button'));
      controls.forEach(function (control) { control.disabled = true; });
      message(status, text('working', 'Please wait…'), false);
      post(action, values, false).then(result).then(function (data) {
        message(status, data.message || '', false);
        success(data);
      }).catch(function (error) { message(status, error.message || text('generic', 'Something went wrong. Please try again.'), true); }).finally(function () {
        busy = false;
        controls.forEach(function (control) { control.disabled = false; });
      });
    }
    methods.forEach(function (method) {
      var button = node('button', 'button button-secondary button-large', text(method, method === 'email' ? 'Email OTP' : 'Recovery code'));
      button.type = 'button';
      button.addEventListener('click', function () {
        request('sav_2fa_select_method', { flow_token: token, method: method }, function () {
          selected = method;
          chooser.hidden = true;
          codeWrap.hidden = false;
          codeLabel.textContent = text(method, method === 'email' ? 'Email OTP' : 'Recovery code');
          input.value = '';
          input.inputMode = method === 'email' ? 'numeric' : 'text';
          input.required = true;
          resend.hidden = method !== 'email';
          change.hidden = methods.length < 2;
          input.focus();
        });
      });
      chooser.appendChild(button);
    });
    function verifyCode() {
      if (!selected || !input.value.trim()) { input.focus(); return; }
      request('sav_2fa_verify', { flow_token: token, code: input.value.trim() }, function (data) { if (data.redirect) window.location.assign(data.redirect); else window.location.reload(); });
    }
    verify.addEventListener('click', verifyCode);
    input.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); verifyCode(); } });
    resend.addEventListener('click', function () { request('sav_2fa_sms_resend', { flow_token: token }, function () { input.value = ''; input.focus(); }); });
    change.addEventListener('click', function () {
      if (busy) return;
      selected = '';
      chooser.hidden = false;
      codeWrap.hidden = resend.hidden = change.hidden = true;
      input.required = false;
      input.value = '';
      message(status, '', false);
      var first = chooser.querySelector('button');
      if (first) first.focus();
    });
  }
  function init() {
    document.querySelectorAll('[data-hmdia-email-2fa-profile]').forEach(initProfile);
    document.querySelectorAll('.hmdia-email-2fa-native').forEach(initNative);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
}());
