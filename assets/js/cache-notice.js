(function (window, document) {
  'use strict';

  function initialize() {
    var notice = document.querySelector('[data-hmdia-cache-notice]');
    if (!notice || notice.getAttribute('data-hmdia-cache-notice-ready') === '1') return;
    var owner = notice.closest('.sav-admin-wrap');
    var navigation = owner ? owner.querySelector('.sav-tabs') : null;
    var closeButton = notice.querySelector('[data-hmdia-cache-notice-dismiss]');
    var guidance = notice.querySelector('[data-hmdia-cache-notice-guidance]');
    var error = notice.querySelector('[data-hmdia-cache-notice-error]');
    if (!owner || !navigation || !closeButton) return;
    notice.setAttribute('data-hmdia-cache-notice-ready', '1');
    document.body.insertBefore(notice, document.body.firstChild);

    var dismissed = false;
    var viewingGuidance = false;
    var busy = false;
    var frame = null;
    var returnFocusAfterDismiss = false;

    function visible(element) {
      if (!element || element.hidden || element.getAttribute('aria-hidden') === 'true') return false;
      var style = window.getComputedStyle(element);
      return style.display !== 'none' && style.visibility !== 'hidden' && element.getClientRects().length > 0;
    }

    function blocked() {
      if (owner.hasAttribute('inert') || owner.getAttribute('aria-hidden') === 'true' || owner.classList.contains('sav-wizard-background')) return true;
      var overlays = document.querySelectorAll('[data-sav-setup-wizard], [aria-modal="true"]');
      for (var index = 0; index < overlays.length; index += 1) {
        if (!notice.contains(overlays[index]) && visible(overlays[index])) return true;
      }
      return false;
    }

    function restoreFocus(allowBody) {
      if (!notice.contains(document.activeElement) && !(allowBody && document.activeElement === document.body)) return;
      var target = navigation.querySelector('[data-tab].active') || navigation.querySelector('[data-tab]');
      if (target) target.focus();
    }

    function hide(restore, allowBody) {
      if (restore) restoreFocus(allowBody);
      if (!notice.hidden) notice.hidden = true;
    }

    function position() {
      var margin = 12;
      var viewport = window.visualViewport;
      var viewportLeft = viewport ? viewport.offsetLeft : 0;
      var viewportTop = viewport ? viewport.offsetTop : 0;
      var viewportWidth = viewport ? viewport.width : document.documentElement.clientWidth;
      var viewportHeight = viewport ? viewport.height : window.innerHeight;
      var nav = navigation.getBoundingClientRect();
      var bar = document.getElementById('wpadminbar');
      var barBottom = visible(bar) ? Math.max(viewportTop, bar.getBoundingClientRect().bottom) : viewportTop;
      var minimumTop = Math.max(viewportTop + margin, barBottom + margin);
      var preferredTop = Math.max(minimumTop, nav.bottom + margin);
      var width = Math.max(0, Math.min(viewportWidth - margin * 2, viewportWidth <= 782 ? 360 : 430));
      var direction = window.getComputedStyle(owner).direction;
      if (notice.getAttribute('dir') !== direction) notice.setAttribute('dir', direction);
      var left = direction === 'rtl' ? nav.left : nav.right - width;
      left = Math.max(viewportLeft + margin, Math.min(left, viewportLeft + viewportWidth - width - margin));
      var top = Math.min(preferredTop, Math.max(minimumTop, viewportTop + viewportHeight - margin - 80));
      notice.style.width = width + 'px';
      notice.style.left = left + 'px';
      notice.style.top = top + 'px';
      notice.style.maxHeight = Math.max(40, viewportTop + viewportHeight - top - margin) + 'px';
    }

    function synchronize() {
      frame = null;
      if (dismissed || viewingGuidance || !document.documentElement.contains(owner) || blocked()) {
        hide(false);
        return;
      }
      position();
      if (notice.hidden) notice.hidden = false;
    }

    function schedule() {
      if (frame !== null) return;
      frame = window.requestAnimationFrame(synchronize);
    }

    function showError() {
      if (error) {
        error.textContent = notice.getAttribute('data-dismiss-error') || '';
        error.hidden = false;
      }
      schedule();
    }

    function dismiss() {
      if (busy || dismissed) return;
      busy = true;
      returnFocusAfterDismiss = notice.contains(document.activeElement);
      closeButton.disabled = true;
      notice.setAttribute('aria-busy', 'true');
      if (error) error.hidden = true;
      var controller = window.AbortController ? new window.AbortController() : null;
      var timer;
      var request = new Promise(function (resolve, reject) {
        timer = window.setTimeout(function () {
          if (controller) controller.abort();
          reject(new Error('timeout'));
        }, 15000);
        var body = new FormData();
        body.append('action', 'hmdia_registration_dismiss_cache_notice');
        body.append('nonce', notice.getAttribute('data-nonce') || '');
        var options = { method: 'POST', credentials: 'same-origin', body: body };
        if (controller) options.signal = controller.signal;
        window.fetch(notice.getAttribute('data-ajax-url'), options).then(function (response) {
          if (!response.ok) throw new Error('request');
          return response.json();
        }).then(function (data) {
          if (!data || data.success !== true) throw new Error('response');
          resolve();
        }).catch(reject);
      });
      request.then(function () {
        window.clearTimeout(timer);
        busy = false;
        dismissed = true;
        closeButton.disabled = false;
        notice.removeAttribute('aria-busy');
        hide(true, returnFocusAfterDismiss);
      }, function () {
        window.clearTimeout(timer);
        busy = false;
        closeButton.disabled = false;
        notice.removeAttribute('aria-busy');
        showError();
        if (returnFocusAfterDismiss && document.activeElement === document.body && !notice.hidden) closeButton.focus();
      });
    }

    closeButton.addEventListener('click', dismiss);
    notice.addEventListener('keydown', function (event) {
      if ((event.key === 'Escape' || event.keyCode === 27) && !notice.hidden) {
        event.preventDefault();
        event.stopPropagation();
        dismiss();
      }
    });

    if (guidance) guidance.addEventListener('click', function (event) {
      var tools = navigation.querySelector('[data-tab="tools"]');
      var diagnostics = owner.querySelector('[data-tools-settings-tab="diagnostics"]');
      var panel = owner.querySelector('[data-tools-settings-panel="diagnostics"]');
      if (!tools || !diagnostics || !panel || tools.disabled || diagnostics.disabled) return;
      tools.click();
      diagnostics.click();
      if (!visible(panel)) return;
      event.preventDefault();
      viewingGuidance = true;
      hide(false);
      try { window.history.replaceState(null, '', '#tools-diagnostics'); } catch (ignore) {}
      var heading = panel.querySelector('.sav-cache-compatibility h3') || panel.querySelector('h2, h3') || diagnostics;
      if (!heading.hasAttribute('tabindex')) heading.setAttribute('tabindex', '-1');
      heading.focus();
      heading.scrollIntoView({ block: 'center' });
    });

    window.addEventListener('resize', schedule);
    window.addEventListener('scroll', schedule, true);
    window.addEventListener('pageshow', schedule);
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', schedule);
      window.visualViewport.addEventListener('scroll', schedule);
    }
    if (window.MutationObserver) {
      new window.MutationObserver(function (mutations) {
        for (var index = 0; index < mutations.length; index += 1) {
          if (!notice.contains(mutations[index].target)) {
            schedule();
            return;
          }
        }
      }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden', 'aria-hidden', 'aria-modal', 'class', 'inert', 'open', 'style'] });
    }
    schedule();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
  else initialize();
})(window, document);
