/* Standalone, read-only form/account preview behavior. No credentials are sent. */
(function () {
    'use strict';
    var prefix = document.body.getAttribute('data-hmdia-preview-prefix');
    if (['reg', 'login', 'reset', 'contact', 'account', 'popup'].indexOf(prefix) === -1) {
        return;
    }
    var account = prefix === 'account';
    var root = account ? document.querySelector('[data-ui-account-preview]') : null;
    var lastHeight = 0;
    var framePending = false;

    function sendHeight() {
        framePending = false;
        var content = account ? (root || document.querySelector('main')) : document.querySelector(prefix === 'popup' ? 'main .ui-woo-popup' : 'main .ui-wrap');
        var height = 0;
        if (content) {
            var bounds = content.getBoundingClientRect();
            var style = window.getComputedStyle(content);
            height = bounds.height + (parseFloat(style.marginTop) || 0) + (parseFloat(style.marginBottom) || 0);
            if (account) {
                var bodyStyle = window.getComputedStyle(document.body);
                height += (parseFloat(bodyStyle.paddingTop) || 0) + (parseFloat(bodyStyle.paddingBottom) || 0);
            }
        }
        if (!height) {
            height = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight);
        }
        height = Math.min(100000, Math.max(1, Math.ceil(height)));
        if (height === lastHeight) {
            return;
        }
        lastHeight = height;
        var message = { type: account ? 'savAccountPreviewHeight' : 'savFormPreviewHeight', height: height };
        if (!account) {
            message.prefix = prefix;
        }
        // srcdoc is sandboxed with an opaque origin. The parent validates source;
        // this message contains layout geometry only, never account/request data.
        window.parent.postMessage(message, '*');
    }

    function queueHeight() {
        if (!framePending) {
            framePending = true;
            window.requestAnimationFrame(sendHeight);
        }
    }

    if (root) {
        root.addEventListener('click', function (event) {
            var target = event.target instanceof Element ? event.target : null;
            var toggle = target && target.closest('[data-ui-account-password-toggle]');
            if (toggle && root.contains(toggle)) {
                event.preventDefault();
                var input = toggle.parentNode.querySelector('input');
                var visible = toggle.getAttribute('aria-pressed') !== 'true';
                if (input) {
                    input.type = visible ? 'text' : 'password';
                }
                toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
                var label = toggle.getAttribute(visible ? 'data-ui-hide-label' : 'data-ui-show-label');
                if (label) {
                    toggle.setAttribute('aria-label', label);
                    toggle.setAttribute('title', label);
                }
                return;
            }
            var tab = target && target.closest('[data-ui-account-preview-tab]');
            if (!tab || !root.contains(tab)) {
                return;
            }
            event.preventDefault();
            var key = tab.getAttribute('data-ui-account-preview-tab');
            root.querySelectorAll('[data-ui-account-preview-tab]').forEach(function (button) {
                var selected = button === tab;
                button.classList.toggle('active', selected);
                button.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            root.querySelectorAll('[data-ui-account-preview-panel]').forEach(function (panel) {
                var selected = panel.getAttribute('data-ui-account-preview-panel') === key;
                panel.classList.toggle('active', selected);
                panel.hidden = !selected;
            });
            queueHeight();
        });
    }
    window.addEventListener('load', queueHeight);
    window.addEventListener('resize', queueHeight);
    if (window.ResizeObserver) {
        var observed = root || document.querySelector(prefix === 'popup' ? 'main .ui-woo-popup' : 'main .ui-wrap') || document.querySelector('main') || document.documentElement;
        new ResizeObserver(queueHeight).observe(observed);
    }
    queueHeight();
    window.setTimeout(queueHeight, 60);
    window.setTimeout(queueHeight, 250);
}());
