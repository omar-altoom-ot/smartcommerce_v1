const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function initialize({ locale = 'ar', saved = null, storageBlocked = false, cookiesBlocked = false } = {}) {
    const root = { lang: locale, dir: locale === 'ar' ? 'rtl' : 'ltr', dataset: {} };
    let cookie = '';
    let reloads = 0;
    const document = { documentElement: root };
    Object.defineProperty(document, 'cookie', {
        get: () => cookie,
        set: value => { if (!cookiesBlocked) cookie = value.split(';')[0]; },
    });
    const template = fs.readFileSync(path.join(__dirname, '../../resources/views/components/initial-preferences.blade.php'), 'utf8');
    const source = template.replace(/<\/?script>/g, '').replace('@json(app()->getLocale())', JSON.stringify(locale));
    vm.runInNewContext(source, {
        document,
        localStorage: { getItem: key => {
            if (storageBlocked) throw new Error('Storage unavailable');
            return key === 'smartcommerce-language' ? saved : null;
        } },
        location: { pathname: '/', reload: () => { reloads++; } },
    });
    return { root, reloads, cookie };
}

test('an Arabic guest keeps Arabic direction when browser storage is unavailable', () => {
    const { root, reloads } = initialize({ storageBlocked: true });
    assert.equal(root.lang, 'ar');
    assert.equal(root.dir, 'rtl');
    assert.equal(root.dataset.language, 'ar');
    assert.equal(reloads, 0);
});

test('a saved guest language synchronizes direction, cookie and server locale', () => {
    const { root, reloads, cookie } = initialize({ locale: 'en', saved: 'ar' });
    assert.equal(root.dir, 'rtl');
    assert.equal(root.dataset.language, 'ar');
    assert.equal(cookie, 'smartcommerce-language=ar');
    assert.equal(reloads, 1);
});

test('blocked guest cookies do not cause a reload loop', () => {
    const { root, reloads } = initialize({ locale: 'en', saved: 'ar', cookiesBlocked: true });
    assert.equal(root.lang, 'ar');
    assert.equal(root.dir, 'rtl');
    assert.equal(reloads, 0);
});
