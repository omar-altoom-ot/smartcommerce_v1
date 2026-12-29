const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('a form already cancelled by confirmation never reaches the admin API', async () => {
    const handlers = {};
    let requests = 0;
    class HTMLFormElement {}
    const form = new HTMLFormElement();
    form.action = 'http://localhost/api/admin/categories/1';
    form.method = 'post';
    const source = fs.readFileSync(path.join(__dirname, '../../public/js/admin-api.js'), 'utf8');

    vm.runInNewContext(source, {
        document: { addEventListener: (name, handler) => { handlers[name] = handler; } },
        HTMLFormElement,
        URL,
        fetch: () => { requests++; },
    });

    await handlers.submit({ target: form, defaultPrevented: true, preventDefault: () => {} });
    assert.equal(requests, 0);
});
