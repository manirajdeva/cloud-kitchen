/* Storefront JS — no inline scripts (CSP). Progressive enhancement only:
   every form still works without JavaScript. */
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const base = document.querySelector('meta[name="app-base"]')?.content || '';

    /** POST helper used by AJAX features (cart, PIN check) — always sends the CSRF token. */
    window.ckPost = async function (path, data) {
        const body = new FormData();
        Object.entries(data || {}).forEach(([k, v]) => body.append(k, v));
        body.append('_token', csrf);
        const res = await fetch(base + path, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        let json = {};
        try { json = await res.json(); } catch (e) { json = { ok: false, message: 'Unexpected response. Please try again.' }; }
        json.status = res.status;
        return json;
    };

    /** Update every cart badge on the page. */
    window.ckSetCartCount = function (n) {
        document.querySelectorAll('[data-cart-count]').forEach(el => {
            el.textContent = n > 0 ? String(n) : '';
            el.dataset.count = String(n);
        });
    };

    /** Small toast for async feedback. */
    window.ckToast = function (message, kind) {
        let host = document.getElementById('toast-host');
        if (!host) {
            host = document.createElement('div');
            host.id = 'toast-host';
            host.className = 'toast-container position-fixed p-3';
            host.style.cssText = 'right:0;bottom:72px;z-index:2000';
            host.setAttribute('aria-live', 'polite');
            document.body.appendChild(host);
        }
        const el = document.createElement('div');
        el.className = 'toast align-items-center border-0 text-bg-' + (kind === 'error' ? 'danger' : 'dark');
        el.setAttribute('role', 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
        el.querySelector('.toast-body').textContent = message;
        host.appendChild(el);
        const t = bootstrap.Toast.getOrCreateInstance(el, { delay: 3500 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    };

    // Confirm dialogs for destructive actions: <form data-confirm="Cancel this order?">
    document.addEventListener('submit', function (e) {
        const msg = e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
        }
    });

    // ---- Catalogue interactions (progressive enhancement) ----
    document.querySelectorAll('select[data-autosubmit]').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });

    document.querySelectorAll('[data-gallery]').forEach(function (g) {
        const main = g.querySelector('[data-gallery-main]');
        g.querySelectorAll('[data-gallery-thumb]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                main.src = btn.dataset.src;
                main.alt = btn.dataset.alt || '';
                g.querySelectorAll('[data-gallery-thumb]').forEach(b => b.classList.toggle('active', b === btn));
            });
        });
    });

    // Variant picker: update displayed price and the quantity ceiling
    document.querySelectorAll('[data-buy-form]').forEach(function (form) {
        const qty = form.querySelector('input[name="quantity"]');
        const now = document.querySelector('[data-price-now]');
        const was = document.querySelector('[data-price-was]');
        function clamp() {
            const max = parseInt(qty.max || '1', 10);
            let v = parseInt(qty.value || '1', 10);
            if (isNaN(v) || v < 1) v = 1;
            if (v > max) v = max;
            qty.value = String(v);
        }
        function sync() {
            const chosen = form.querySelector('input[name="variant_id"]:checked');
            if (!chosen) return;
            if (now) now.textContent = chosen.dataset.price;
            if (was) { was.textContent = chosen.dataset.was || ''; was.hidden = !chosen.dataset.was; }
            qty.max = chosen.dataset.max || '1';
            clamp();
        }
        form.querySelectorAll('input[name="variant_id"]').forEach(r => r.addEventListener('change', sync));
        form.querySelector('[data-qty-minus]')?.addEventListener('click', function () { qty.value = String(Math.max(1, (parseInt(qty.value, 10) || 1) - 1)); });
        form.querySelector('[data-qty-plus]')?.addEventListener('click', function () { qty.value = String((parseInt(qty.value, 10) || 0) + 1); clamp(); });
        qty.addEventListener('change', clamp);
        sync();
    });

    // PIN code checker (falls back to a normal form post without JavaScript)
    document.querySelectorAll('[data-pincode-form]').forEach(function (form) {
        const out = document.querySelector('[data-pincode-result]');
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const pin = form.querySelector('input[name="pincode"]').value.trim();
            out.className = 'mt-2 mb-0 text-muted';
            out.textContent = 'Checking…';
            const r = await window.ckPost('/pincode-check', { pincode: pin });
            if (!r.ok || !r.serviceable) {
                out.className = 'mt-2 mb-0 text-danger';
                out.textContent = r.message || 'Could not check this PIN code.';
                return;
            }
            const bits = [r.message, 'Delivery charge ' + r.delivery_fee + (r.free_above ? ' (free above ' + r.free_above + ')' : '') + '.'];
            if (r.min_order) bits.push('Minimum order ' + r.min_order + '.');
            bits.push(r.cod ? 'Cash on delivery available.' : 'Online payment only in this area.');
            out.className = 'mt-2 mb-0 text-success fw-semibold';
            out.textContent = bits.join(' ');
        });
    });

    // Add to cart from product cards without leaving the page (form still works without JS)
    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form.hasAttribute('data-cart-add')) return;
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        const data = {};
        new FormData(form).forEach((v, k) => { if (k !== '_token') data[k] = v; });
        const r = await window.ckPost('/cart/add', data);
        if (btn) btn.disabled = false;
        if (typeof r.count === 'number') window.ckSetCartCount(r.count);
        window.ckToast(r.message || 'Something went wrong.', r.ok ? 'ok' : 'error');
    });

    // Prevent double submit on forms marked data-once (checkout, payment)
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form.hasAttribute('data-once') || e.defaultPrevented) return;
        if (form.dataset.submitted === '1') { e.preventDefault(); return; }
        form.dataset.submitted = '1';
        form.querySelectorAll('button[type="submit"]').forEach(b => { b.disabled = true; b.dataset.label = b.textContent; b.textContent = 'Please wait…'; });
    });
})();
