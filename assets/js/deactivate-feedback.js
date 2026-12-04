/**
 * Deactivation survey modal (Plugins screen only).
 * Nothing is sent unless the user presses "Submit & Deactivate".
 * All nodes are built with the DOM API; no HTML strings.
 */
(function () {
    'use strict';

    var cfg = window.wcuiFeedback;
    if (!cfg) { return; }

    var row = document.querySelector('tr[data-plugin="' + cfg.plugin + '"]');
    var link = row && row.querySelector('span.deactivate a');
    if (!link) { return; }

    var modal = null;
    var lastFocus = null;

    function el(tag, attrs, text) {
        var n = document.createElement(tag);
        if (attrs) {
            Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
        }
        if (text) { n.textContent = text; }
        return n;
    }

    function goDeactivate() {
        window.location.href = link.href;
    }

    function close() {
        if (!modal) { return; }
        document.removeEventListener('keydown', onKey, true);
        document.body.removeChild(modal.overlay);
        document.body.classList.remove('wcui-fb-open');
        modal = null;
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    }

    function focusables() {
        return modal.dialog.querySelectorAll('input:not([disabled]), textarea:not([hidden]):not([disabled]), button:not([disabled])');
    }

    function onKey(e) {
        if (!modal) { return; }
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            close();
            return;
        }
        if (e.key === 'Tab') {
            var f = focusables();
            if (!f.length) { return; }
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    }

    function submit() {
        var checked = modal.dialog.querySelector('input[name="wcui_reason"]:checked');
        if (!checked) { return; }

        var area = modal.dialog.querySelector('textarea');
        var body = new URLSearchParams();
        body.append('action', 'wcui_deactivation_feedback');
        body.append('nonce', cfg.nonce);
        body.append('reason', checked.value);
        body.append('comment', area && !area.hidden ? area.value : '');

        modal.submitBtn.disabled = true;
        modal.skipBtn.disabled = true;
        modal.submitBtn.textContent = cfg.i18n.sending;

        // Deactivation must never depend on the network: go on after 4 s at most.
        var done = false;
        function finish() {
            if (done) { return; }
            done = true;
            goDeactivate();
        }
        window.setTimeout(finish, 4000);

        if (window.fetch) {
            window.fetch(cfg.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            }).then(finish, finish);
        } else {
            finish();
        }
    }

    function open() {
        if (modal) { return; }
        lastFocus = document.activeElement;

        var overlay = el('div', { 'class': 'wcui-fb-overlay' });
        var dialog = el('div', {
            'class': 'wcui-fb-dialog',
            role: 'dialog',
            'aria-modal': 'true',
            'aria-labelledby': 'wcui-fb-title'
        });

        dialog.appendChild(el('div', { 'class': 'wcui-fb-head' })).appendChild(el('h2', { id: 'wcui-fb-title' }, cfg.i18n.title));

        var bodyEl = el('div', { 'class': 'wcui-fb-body' });
        bodyEl.appendChild(el('p', { 'class': 'wcui-fb-question' }, cfg.i18n.question));

        var area = el('textarea', { 'class': 'wcui-fb-text', rows: '3', maxlength: '1000', hidden: 'hidden' });
        var submitBtn = el('button', { type: 'button', 'class': 'button button-secondary wcui-fb-submit', disabled: 'disabled' }, cfg.i18n.submit);

        var list = el('ul', { 'class': 'wcui-fb-reasons' });
        cfg.reasons.forEach(function (r, i) {
            var li = el('li');
            var label = el('label');
            var input = el('input', { type: 'radio', name: 'wcui_reason', value: r.key });
            label.appendChild(input);
            label.appendChild(document.createTextNode(' ' + r.label));
            li.appendChild(label);
            list.appendChild(li);

            input.addEventListener('change', function () {
                submitBtn.disabled = false;
                if (r.placeholder) {
                    area.hidden = false;
                    area.setAttribute('placeholder', r.placeholder);
                    area.setAttribute('aria-label', r.placeholder);
                    area.focus();
                } else {
                    area.hidden = true;
                }
            });
        });
        bodyEl.appendChild(list);
        bodyEl.appendChild(area);
        bodyEl.appendChild(el('p', { 'class': 'wcui-fb-privacy' }, cfg.i18n.privacy));
        dialog.appendChild(bodyEl);

        var foot = el('div', { 'class': 'wcui-fb-foot' });
        var skipBtn = el('button', { type: 'button', 'class': 'button button-secondary wcui-fb-skip' }, cfg.i18n.skip);
        var cancelBtn = el('button', { type: 'button', 'class': 'button button-primary wcui-fb-cancel' }, cfg.i18n.cancel);
        var left = el('div', { 'class': 'wcui-fb-foot-left' });
        left.appendChild(skipBtn);
        var right = el('div', { 'class': 'wcui-fb-foot-right' });
        right.appendChild(submitBtn);
        right.appendChild(cancelBtn);
        foot.appendChild(left);
        foot.appendChild(right);
        dialog.appendChild(foot);

        overlay.appendChild(dialog);
        document.body.appendChild(overlay);
        document.body.classList.add('wcui-fb-open');

        modal = { overlay: overlay, dialog: dialog, submitBtn: submitBtn, skipBtn: skipBtn };

        skipBtn.addEventListener('click', goDeactivate);   // sends nothing
        cancelBtn.addEventListener('click', close);
        submitBtn.addEventListener('click', submit);
        overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) { close(); } });
        document.addEventListener('keydown', onKey, true);

        var firstInput = dialog.querySelector('input[type="radio"]');
        if (firstInput) { firstInput.focus(); }
    }

    link.addEventListener('click', function (e) {
        e.preventDefault();
        open();
    });
})();
