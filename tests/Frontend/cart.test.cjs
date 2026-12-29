const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const tick = () => new Promise(resolve => setImmediate(resolve));

function setup() {
    const requests = [], timers = [];
    const subtotal = { textContent: '' }, count = { textContent: '' };
    const forms = [250, 100].map((price, index) => {
        const listeners = {}, classes = new Set();
        const input = { value: '1', validity: { valid: true }, addEventListener(name, fn) { listeners[name] = fn; }, dispatchEvent() {} };
        const status = { textContent: '', classList: { add: key => classes.add(key), remove: key => classes.delete(key), contains: key => classes.has(key) } };
        const total = { textContent: '' };
        const row = { dataset: { unitPrice: price }, querySelector() { return total; } };
        return {
            action: '/cart/items/' + index, input, status, total, attributes: {},
            querySelector(selector) { return selector === '[name="quantity"]' ? input : status; },
            closest() { return row; }, setAttribute(key, value) { this.attributes[key] = value; },
            addEventListener() {}, change(value) { input.value = String(value); listeners.change(); }
        };
    });
    const context = vm.createContext({
        Promise, Map, Number, Error, Event, location: { assign() {} },
        setTimeout(fn) { timers.push(fn); return timers.length; }, clearTimeout() {},
        FormData: class { constructor(form) { this.form = form; } set(key, value) { this[key] = value; } },
        document: {
            documentElement: { lang: 'en' }, querySelector() { return null; },
            querySelectorAll(selector) { return selector === '[data-cart-quantity]' ? forms : selector === '[data-cart-subtotal]' ? [subtotal] : [count]; }
        },
        fetch(url, options) { return new Promise((resolve, reject) => requests.push({ url, quantity: options.body.quantity, resolve, reject })); }
    });
    vm.runInContext(fs.readFileSync('public/js/cart.js', 'utf8'), context);
    return { forms, requests, subtotal, count, runTimers() { timers.splice(0).forEach(fn => fn()); } };
}

test('automatic quantity updates serialize rapid changes and recalculate confirmed totals', async () => {
    const app = setup();
    app.forms[0].change(2); app.runTimers(); await tick();
    assert.equal(app.requests[0].quantity, 2);
    app.forms[0].change(4); app.runTimers();
    app.forms[1].change(3); app.runTimers();
    assert.equal(app.requests.length, 1);
    app.requests[0].resolve({ ok: true }); await tick();
    assert.equal(app.requests[1].quantity, 4);
    app.requests[1].resolve({ ok: true }); await tick();
    assert.equal(app.requests[2].quantity, 3);
    app.requests[2].resolve({ ok: true }); await tick();
    assert.equal(app.subtotal.textContent, '13.00 JOD');
    assert.equal(app.count.textContent, 7);
    assert.equal(app.forms[0].attributes['aria-busy'], 'false');
    assert.equal(app.forms[1].status.textContent, 'Saved');
});

test('a rejected or unavailable quantity restores the saved value and permits retry', async () => {
    const app = setup();
    app.forms[0].change(8); app.runTimers(); await tick();
    app.requests[0].resolve({ ok: false, status: 422 }); await tick();
    assert.equal(app.forms[0].input.value, 1);
    assert.match(app.forms[0].status.textContent, /previous quantity is kept/);
    assert.equal(app.forms[0].attributes['aria-busy'], 'false');
    app.forms[0].change(2); app.runTimers(); await tick();
    app.requests[1].resolve({ ok: true }); await tick();
    assert.equal(app.subtotal.textContent, '6.00 JOD');
    assert.equal(app.forms[0].status.classList.contains('is-error'), false);
});
