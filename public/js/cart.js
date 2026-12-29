/* Save quantities in order, so rapid clicks cannot overwrite a newer choice. */
(function () {
    'use strict';
    let queue = Promise.resolve();
    const states = new Map();
    const forms = document.querySelectorAll('[data-cart-quantity]');
    const arabic = () => document.documentElement.lang === 'ar';
    const message = (en, ar) => arabic() ? ar : en;
    const currency = document.querySelector('.cart-layout')?.dataset.currency || 'JOD';
    const money = cents => (cents / 100).toFixed(2) + ' ' + currency;

    function refreshTotals() {
        let subtotal = 0, count = 0;
        states.forEach(state => {
            count += state.saved;
            const total = Number(state.row.dataset.unitPrice) * state.saved;
            subtotal += total;
            state.row.querySelector('[data-line-total]').textContent = money(total);
        });
        document.querySelectorAll('[data-cart-subtotal]').forEach(element => { element.textContent = money(subtotal); });
        document.querySelectorAll('[data-cart-count], .cart-link .count-bubble').forEach(element => { element.textContent = count; });
        const basket = document.querySelector('.cart-link');
        if (basket) {
            basket.setAttribute('data-original-aria-label', 'Basket (' + count + ' items)');
            basket.setAttribute('aria-label', message('Basket', 'السلة') + ' (' + count + ')');
        }
    }

    function enqueue(state) {
        if (state.queued) return;
        state.queued = true;
        queue = queue.catch(() => {}).then(async () => {
            state.status.classList.remove('is-error');
            try {
                while (state.wanted !== state.saved) {
                    const quantity = state.wanted;
                    state.form.setAttribute('aria-busy', 'true');
                    state.status.textContent = message('Saving…', 'جارٍ الحفظ…');
                    const data = new FormData(state.form);
                    data.set('quantity', quantity);
                    const response = await fetch(state.form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: data });
                    if (!response.ok) throw new Error('Quantity update failed');
                    state.saved = quantity;
                    refreshTotals();
                }
                state.status.textContent = message('Saved', 'تم الحفظ');
            } catch {
                state.wanted = state.saved;
                state.input.value = state.saved;
                state.input.dispatchEvent(new Event('input', { bubbles: true }));
                state.input.dispatchEvent(new Event('blur'));
                state.status.classList.add('is-error');
                state.status.textContent = message('Could not save. Your previous quantity is kept. Try again.', 'تعذر الحفظ. احتفظنا بالكمية السابقة. حاول مجدداً.');
            } finally {
                state.queued = false;
                state.form.setAttribute('aria-busy', 'false');
            }
        });
    }

    forms.forEach(form => {
        const input = form.querySelector('[name="quantity"]');
        const state = { form, input, row: form.closest('[data-cart-line]'), status: form.querySelector('.cart-save-status'), saved: Number(input.value), wanted: Number(input.value), queued: false, timer: null };
        states.set(form, state);
        function schedule() {
            clearTimeout(state.timer);
            if (!input.validity.valid) return;
            state.wanted = Number(input.value);
            state.timer = setTimeout(() => enqueue(state), 300);
        }
        input.addEventListener('change', schedule);
        form.addEventListener('submit', event => { event.preventDefault(); schedule(); });
    });

    // Do not navigate away with an unsaved value still in the debounce timer.
    document.querySelector('a[href$="/checkout"]')?.addEventListener('click', async event => {
        const invalid = [...states.values()].find(state => !state.input.validity.valid);
        if (invalid) { event.preventDefault(); invalid.input.reportValidity(); return; }
        if (![...states.values()].some(state => state.wanted !== state.saved || state.queued)) return;
        event.preventDefault();
        states.forEach(state => { clearTimeout(state.timer); enqueue(state); });
        await queue;
        if (![...states.values()].some(state => state.status.classList.contains('is-error'))) location.assign(event.currentTarget?.href || '/checkout');
    });
})();
