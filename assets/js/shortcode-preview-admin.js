(function () {
    'use strict';
    function ready() {
        var strings = window.HMDIA_Shortcode_Preview || {}, form = document.querySelector('.sav-settings-form');
        if (!form) return;
        var allowed = ['hmdia_register','hmdia_login','hmdia_auth','hmdia_contact_form','hmdia_reset_password','hmdia_account','hmdia_account_profile','hmdia_account_password','hmdia_account_security','hmdia_account_sessions','hmdia_logout'];
        var dialog, frame, status, title, trigger, aborter, key, device = 'desktop', sequence = 0, oldOverflow = '';
        function element(tag, cls, text) { var node = document.createElement(tag); if (cls) node.className = cls; if (text) node.textContent = text; return node; }
        function close() { if (!dialog || dialog.hidden) return; sequence++; if (aborter) aborter.abort(); dialog.hidden = true; frame.srcdoc = ''; document.body.style.overflow = oldOverflow; if (trigger && trigger.isConnected) { trigger.setAttribute('aria-expanded', 'false'); trigger.focus(); } }
        function makeDialog() {
            dialog = element('div', 'hmdia-shortcode-preview-overlay'); dialog.hidden = true;
            var box = element('section', 'hmdia-shortcode-preview-dialog'); box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-labelledby', 'hmdia-shortcode-preview-title');
            var toolbar = element('div', 'hmdia-shortcode-preview-toolbar'); title = element('h2', '', strings.preview || 'Preview'); title.id = 'hmdia-shortcode-preview-title'; toolbar.appendChild(title);
            var devices = element('div', 'sav-preview-device-toggle hmdia-shortcode-preview-devices');
            devices.setAttribute('role', 'group');
            devices.setAttribute('aria-label', strings.device || 'Preview width');
            [['desktop', 'desktop'], ['mobile', 'smartphone']].forEach(function (option) {
                var value = option[0], label = strings[value] || value;
                var button = element('button', 'hmdia-shortcode-preview-device');
                var icon = element('span', 'dashicons dashicons-' + option[1]);
                icon.setAttribute('aria-hidden', 'true');
                button.appendChild(icon);
                button.type = 'button';
                button.title = label;
                button.setAttribute('aria-label', label);
                button.setAttribute('data-hmdia-shortcode-device', value);
                button.addEventListener('click', function () { device = value; load(); });
                devices.appendChild(button);
            });
            toolbar.appendChild(devices);
            var exit = element('button', 'hmdia-shortcode-preview-close', '×'); exit.type = 'button'; exit.setAttribute('aria-label', strings.close || 'Close preview'); exit.addEventListener('click', close); toolbar.appendChild(exit);
            var body = element('div', 'hmdia-shortcode-preview-body'); status = element('p', 'hmdia-shortcode-preview-status'); status.setAttribute('role','status'); body.appendChild(status);
            frame = element('iframe', 'hmdia-shortcode-preview-frame'); frame.setAttribute('sandbox','allow-scripts'); frame.setAttribute('referrerpolicy','no-referrer'); frame.title = strings.preview || 'Preview'; body.appendChild(frame); box.appendChild(toolbar); box.appendChild(body); dialog.appendChild(box); document.body.appendChild(dialog);
            dialog.addEventListener('pointerdown', function (event) { if (event.target === dialog) close(); });
            dialog.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') { event.preventDefault(); close(); }
                if (event.key === 'Tab') { var focusable = Array.from(box.querySelectorAll('button:not(:disabled),iframe')); var first=focusable[0], last=focusable[focusable.length-1]; if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } }
            });
        }
        async function load() {
            if (aborter) aborter.abort(); aborter = new AbortController(); var request = ++sequence;
            dialog.toggleAttribute('data-account-preview', key === 'hmdia_account');
            dialog.setAttribute('data-device',device); dialog.querySelectorAll('[data-hmdia-shortcode-device]').forEach(function (button) { button.setAttribute('aria-pressed',button.getAttribute('data-hmdia-shortcode-device')===device?'true':'false'); });
            dialog.style.removeProperty('--sav-shortcode-preview-width'); frame.style.removeProperty('--sav-shortcode-preview-height'); frame.srcdoc=''; status.hidden=false; status.textContent=strings.loading || 'Loading preview…';
            var data=new URLSearchParams({action:'hmdia_registration_shortcode_preview',nonce:strings.nonce || '',shortcode:key,device:device}); var timeout=setTimeout(function(){aborter.abort();},20000);
            try { var response=await fetch(strings.ajax,{method:'POST',credentials:'same-origin',body:data,signal:aborter.signal}); var result=await response.json(); if(request!==sequence || dialog.hidden)return; if(!response.ok || !result.success || !result.data || typeof result.data.html!=='string')throw new Error(result.data && result.data.message || strings.error); frame.srcdoc=result.data.html; status.hidden=true; }
            catch(error){if(request===sequence && !dialog.hidden){status.hidden=false;status.textContent=error.name==='AbortError'?(strings.error || 'Preview timed out.'):error.message || strings.error;}}
            finally{clearTimeout(timeout);}
        }
        form.querySelectorAll('.sav-shortcode-card .sav-shortcode').forEach(function (wrap) {
            var code=wrap.querySelector('code'), match=code && code.textContent.trim().match(/^\[([a-z_]+)\]$/); if(!match || allowed.indexOf(match[1])===-1)return;
            var button=element('button','button hmdia-shortcode-preview-button',strings.preview || 'Preview'); button.type='button'; button.setAttribute('data-hmdia-shortcode-preview',match[1]); button.setAttribute('aria-expanded','false'); button.addEventListener('click',function(){if(!dialog)makeDialog();trigger=button;button.setAttribute('aria-expanded','true');key=match[1];title.textContent=(wrap.closest('article').querySelector('h2 span').textContent || '')+' — '+(strings.preview || 'Preview');device='desktop';oldOverflow=document.body.style.overflow;document.body.style.overflow='hidden';dialog.hidden=false;dialog.querySelector('[data-hmdia-shortcode-device]').focus();load();}); wrap.appendChild(button);
        });
        window.addEventListener('message',function(event){
            if (!dialog || dialog.hidden || event.source !== frame.contentWindow || !event.data) return;
            if (event.data.type === 'hmdia-shortcode-preview-escape') close();
            else if (event.data.type === 'hmdia-shortcode-preview-size' && status.hidden) {
                var height = event.data.height, width = event.data.width;
                if (Number.isFinite(height) && height > 0 && height <= 100000) {
                    frame.style.setProperty('--sav-shortcode-preview-height', Math.ceil(height) + 'px');
                }
                if (key !== 'hmdia_account' && Number.isFinite(width) && width > 0 && width <= 1600) {
                    dialog.style.setProperty('--sav-shortcode-preview-width', 'calc(' + Math.ceil(width) + 'px + 2 * (var(--hmdia-preview-padding) + var(--hmdia-preview-popup-border-width)))');
                }
            } else if (event.data.type === 'hmdia-shortcode-preview-focus') { var buttons = dialog.querySelectorAll('.hmdia-shortcode-preview-toolbar button'); if (buttons.length) buttons[event.data.backward === true ? buttons.length - 1 : 0].focus(); }
        });
        document.addEventListener('focusin',function(event){if(dialog && !dialog.hidden && !dialog.contains(event.target))dialog.querySelector('[data-hmdia-shortcode-device]').focus();});
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
}());
