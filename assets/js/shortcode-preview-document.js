/* Isolated shortcode previews contain presentation controls only. */
(function () {
    'use strict';
    var root = document.documentElement;
    document.addEventListener('submit', function (event) { event.preventDefault(); event.stopImmediatePropagation(); }, true);
    document.addEventListener('click', function (event) {
        var anchor = event.target.closest && event.target.closest('a');
        if (anchor) { event.preventDefault(); event.stopImmediatePropagation(); }
    }, true);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { window.parent.postMessage({ type: 'hmdia-shortcode-preview-escape' }, '*'); }
        if (event.key === 'Tab') {
            var items = Array.from(document.querySelectorAll('button:not(:disabled),[tabindex]:not([tabindex="-1"])')).filter(function (node) { return !node.disabled && node.tabIndex >= 0 && node.getClientRects().length && node.getAttribute('aria-hidden') !== 'true'; });
            var first = items[0], last = items[items.length - 1];
            if (!items.length || (event.shiftKey && (document.activeElement === first || document.activeElement === document.body)) || (!event.shiftKey && document.activeElement === last)) {
                event.preventDefault();
                window.parent.postMessage({ type: 'hmdia-shortcode-preview-focus', backward: event.shiftKey }, '*');
            }
        }
    });
    function ready() {
        var kind = document.body.getAttribute('data-hmdia-shortcode-preview');
        if (!kind) return;
        document.querySelectorAll('form').forEach(function (form) { form.removeAttribute('action'); form.setAttribute('autocomplete', 'off'); });
        document.querySelectorAll('a').forEach(function (anchor) { anchor.removeAttribute('href'); anchor.removeAttribute('target'); anchor.setAttribute('aria-disabled', 'true'); });
        document.querySelectorAll('button,input,select,textarea').forEach(function (control) {
            var presentation = control.matches('[data-hmdia-auth-tab],[data-ui-account-preview-tab],[data-ui-account-mobile-toggle],[data-ui-account-password-toggle],[data-ui-account-image-help],[data-ui-auth-method-toggle]');
            if (!presentation) { control.disabled = true; control.setAttribute('aria-disabled', 'true'); }
        });
        if (['profile', 'password', 'security', 'sessions'].indexOf(kind) !== -1) {
            document.querySelectorAll('.ui-account-header,.ui-account-nav,[data-ui-account-mobile-control]').forEach(function (el) { el.remove(); });
            document.querySelectorAll('[data-ui-account-preview-panel]').forEach(function (panel) { var active = panel.getAttribute('data-ui-account-preview-panel') === kind; panel.hidden = !active; panel.classList.toggle('active', active); });
        } else if (kind === 'logout') {
            var shell = document.querySelector('.ui-account-shell'), logout = shell && shell.querySelector('.ui-account-logout-action');
            if (shell) { var button = logout ? logout.cloneNode(true) : document.createElement('span'); if (!logout) button.textContent = 'Log out'; button.setAttribute('aria-disabled', 'true'); button.setAttribute('role', 'link'); shell.replaceChildren(button); }
        }
        document.querySelectorAll('[data-ui-auth-method-toggle]').forEach(function (button) { button.addEventListener('click', function () { var wrap = button.closest('[data-ui-alternate-methods-display]'), menu = wrap && wrap.querySelector('[data-ui-auth-method-menu]'); if (!menu) return; menu.hidden = !menu.hidden; button.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true'); }); });
        root.setAttribute('data-hmdia-shortcode-preview-ready', '1');
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready); else ready();
}());
