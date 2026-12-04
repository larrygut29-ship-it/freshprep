/* =========================================================
   FreshPrep - main.js
   1. Mobile navigation toggle
   2. Quantity +/- buttons
   3. Menu: live search filter + price slider label
   4. Add to cart without a page reload
   5. Cart: live line totals
   6. Form validation (checkout, register)
   7. Confirm before destructive actions
   ========================================================= */
document.addEventListener('DOMContentLoaded', () => {

    /* ---------- 1. Mobile navigation ---------- */
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open);
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        });
    }

    /* ---------- 2. Quantity buttons ---------- */
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const min = parseInt(input.min || '1', 10);
            const max = parseInt(input.max || '99', 10);
            const next = (parseInt(input.value, 10) || min) + parseInt(btn.dataset.step, 10);
            input.value = Math.min(max, Math.max(min, next));
        });
    });

    /* ---------- 3. Menu: live search + price label ---------- */
    const search = document.getElementById('meal-search');
    const grid = document.getElementById('meal-grid');
    if (search && grid) {
        const cards = [...grid.querySelectorAll('.meal-card')];
        const countEl = document.getElementById('result-count');
        const noResults = document.getElementById('no-results');
        search.addEventListener('input', () => {
            const term = search.value.trim().toLowerCase();
            let shown = 0;
            cards.forEach(card => {
                const match = !term || card.dataset.name.includes(term);
                card.hidden = !match;
                if (match) shown++;
            });
            if (countEl) countEl.textContent = shown;
            if (noResults) noResults.hidden = shown > 0;
        });
    }

    const range = document.getElementById('max-price');
    const out = document.getElementById('price-out');
    if (range && out) {
        const show = () => { out.textContent = parseFloat(range.value) >= parseFloat(range.max) ? 'Any' : '$' + parseFloat(range.value).toFixed(2); };
        range.addEventListener('input', show);
        show();
    }

    /* ---------- 4. Add to cart (AJAX) ---------- */
    document.querySelectorAll('form.add-to-cart, form.add-form').forEach(form => {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const button = form.querySelector('[type="submit"]');
            button.disabled = true;
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'fetch' }
                });
                const data = await res.json();
                updateCartCount(data.count);
                let msg = data.message;
                if (data.ok && data.allowance) {
                    msg += ` (${data.count} of ${data.allowance} in your box)`;
                }
                showToast(msg, !data.ok);
            } catch (err) {
                form.submit();      // fall back to a normal form post
            } finally {
                button.disabled = false;
            }
        });
    });

    function updateCartCount(count) {
        const el = document.getElementById('cart-count');
        if (!el) return;
        el.textContent = count;
        el.classList.remove('bump');
        void el.offsetWidth;       // restart the animation
        el.classList.add('bump');
    }

    function showToast(message, isError) {
        let toast = document.querySelector('.toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'toast';
            toast.setAttribute('role', 'status');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.toggle('error', !!isError);
        toast.classList.add('show');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => toast.classList.remove('show'), 2800);
    }

    /* ---------- 5. Cart: live totals while editing quantities ---------- */
    const cartForm = document.getElementById('cart-form');
    if (cartForm) {
        const money = n => '$' + n.toFixed(2);
        cartForm.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('input', () => {
                const qty = Math.max(0, parseInt(input.value, 10) || 0);
                input.closest('tr').querySelector('.line-total').textContent = money(qty * parseFloat(input.dataset.price));
                let count = 0, value = 0;
                cartForm.querySelectorAll('.qty-input').forEach(i => {
                    const q = Math.max(0, parseInt(i.value, 10) || 0);
                    count += q;
                    value += q * parseFloat(i.dataset.price);
                });
                const sumCount = document.getElementById('sum-count');
                const sumValue = document.getElementById('sum-value');
                if (sumCount) sumCount.textContent = count + (sumCount.textContent.includes('/') ? ' /' + sumCount.textContent.split('/')[1] : '');
                if (sumValue) sumValue.textContent = money(value);
            });
        });
    }

    /* ---------- 6. Form validation ---------- */
    const rules = {
        email:       v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Enter a valid email address.',
        postal_code: v => v === '' || /^\d{5}$/.test(v) || 'ZIP code must be 5 digits.',
        state:       v => v === '' || /^[A-Za-z]{2}$/.test(v) || 'Use a 2-letter state code.',
        phone:       v => v === '' || /^[\d\s()+.\-]{10,20}$/.test(v) || 'Enter a valid phone number.',
        password:    v => (v.length >= 8 && /\d/.test(v)) || 'At least 8 characters, including a number.'
    };

    function setError(input, message) {
        const label = input.closest('label') || input.parentElement;
        let err = label.querySelector('.field-error');
        if (message) {
            input.classList.add('invalid');
            input.setAttribute('aria-invalid', 'true');
            if (!err) {
                err = document.createElement('span');
                err.className = 'field-error';
                label.appendChild(err);
            }
            err.textContent = message;
        } else {
            input.classList.remove('invalid');
            input.removeAttribute('aria-invalid');
            if (err) err.remove();
        }
    }

    function validateField(input) {
        const v = input.value.trim();
        if (input.required && v === '') return setError(input, 'This field is required.'), false;
        const rule = rules[input.name];
        if (rule) {
            const result = rule(v);
            if (result !== true) return setError(input, result), false;
        }
        if (input.name === 'confirm_password') {
            const pw = input.form.querySelector('[name="password"]');
            if (pw && pw.value !== input.value) return setError(input, 'Passwords do not match.'), false;
        }
        setError(input, null);
        return true;
    }

    document.querySelectorAll('#checkout-form, #register-form').forEach(form => {
        const fields = form.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], input[type="password"]');
        fields.forEach(f => f.addEventListener('blur', () => validateField(f)));

        form.addEventListener('submit', ev => {
            let ok = true;
            fields.forEach(f => { if (!validateField(f)) ok = false; });

            const days = form.querySelector('.day-grid');
            if (days) {
                const picked = form.querySelector('input[name="delivery_date"]:checked');
                days.classList.toggle('invalid', !picked);
                if (!picked) ok = false;
            }

            if (!ok) {
                ev.preventDefault();
                const first = form.querySelector('.invalid input, input.invalid');
                if (first) first.focus();
                showToast('Please fix the highlighted fields.', true);
            }
        });
    });

    /* ---------- 7. Confirm destructive actions ---------- */
    document.querySelectorAll('form.confirm-submit').forEach(form => {
        form.addEventListener('submit', ev => {
            if (!window.confirm(form.dataset.confirm || 'Are you sure?')) ev.preventDefault();
        });
    });
});
