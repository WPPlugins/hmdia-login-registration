(function () {
  'use strict';

  // Measure the widget slot: a narrow embed can also appear on a wide screen.
  function measuredSize(el) {
    var width = el.getBoundingClientRect().width;
    if (!width) return null;
    return width < 300 ? 'compact' : 'flexible';
  }

  window.HMDIA_Registration_Turnstile_Size = function (el, render) {
    if (!el.closest('.ui-form[data-ui-form="login"], .ui-form[data-ui-form="register"], .ui-form[data-ui-form="contact"]')) {
      return 'flexible';
    }

    var size = measuredSize(el);
    if (!window.ResizeObserver) return size || 'compact';

    if (!el.hmdiaTurnstileSizeObserver) {
      el.hmdiaTurnstileSizeObserver = new ResizeObserver(function () {
        var next = measuredSize(el);
        if (!next || next === el.hmdiaTurnstileSize || !el.isConnected) return;
        var id = el.getAttribute('data-ui-widget-id');
        if (id !== null) {
          window.turnstile.remove(id);
          el.removeAttribute('data-ui-widget-id');
          delete el.dataset.uiCaptchaState;
        }
        render();
      });
      el.hmdiaTurnstileSizeObserver.observe(el);
    }
    el.hmdiaTurnstileSize = size;
    return size;
  };
}());
