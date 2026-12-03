const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function load(baseUrl, withJQuery = true) {
    let prefilter;
    const window = {
        AppConfig: { baseUrl },
        location: { href: baseUrl + 'category?page=2' },
    };
    if (withJQuery) window.jQuery = { ajaxPrefilter(fn) { prefilter = fn; } };
    const context = vm.createContext({ window, URL });
    vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/assets/js/custom/app-url.js'), 'utf8'), context);
    return { window, prefilter, context };
}

for (const base of ['http://127.0.0.1:8000/', 'https://buysell.tdcatalog.com/admin/', 'https://example.test/shop/admin/']) {
    test('Internal requests and links use base ' + base, () => {
        const { window, prefilter } = load(base);
        assert.equal(window.baseurl, base);
        assert.equal(window.appUrl('/category/4/subcategories'), base + 'category/4/subcategories');
        assert.equal(window.appUrl('category/4/custom-fields'), base + 'category/4/custom-fields');
        assert.equal(window.appUrl('/api/get-categories?page=2'), base + 'api/get-categories?page=2');
        assert.equal(window.appUrl(), base);
        const request = { url: '/settings/store', type: 'POST', data: { currency_iso_code: 'INR' }, headers: { 'X-CSRF-TOKEN': 'test-token' } };
        const body = request.data;
        prefilter(request);
        assert.equal(request.url, base + 'settings/store');
        assert.equal(request.data, body);
        assert.equal(request.type, 'POST');
        assert.equal(request.headers['X-CSRF-TOKEN'], 'test-token');
        prefilter(request);
        assert.equal(request.url, base + 'settings/store');
    });

    test('Existing prefixes, absolute URLs and query parameters are preserved for ' + base, () => {
        const { window, prefilter } = load(base);
        const basePath = new URL(base).pathname;
        assert.equal(window.appUrl(basePath + 'category/4/subcategories?_=123'), base + 'category/4/subcategories?_=123');
        for (const url of [base + 'category', 'https://external.test/api', '//cdn.example.test/file', 'data:text/plain,hello']) {
            const request = { url };
            prefilter(request);
            assert.equal(request.url, url);
        }
        assert.equal(window.appUrl('?page=3'), base + 'category?page=3');
        assert.equal(window.appUrl('#details'), base + 'category?page=2#details');
    });

    test('Category formatters use central base ' + base, () => {
        const { window, context } = load(base);
        window.trans = value => value;
        window.languageLabels = { 'Custom Fields': 'Custom Fields' };
        vm.runInContext(fs.readFileSync(path.join(__dirname, '../../public/assets/js/custom/bootstrap-table/formatter.js'), 'utf8'), context);
        for (const name of ['categoryFieldsFormatter', 'customFieldFormatter']) {
            assert.ok(context[name](6, { id: 4 }).includes('href="' + base + 'category/4/custom-fields"'));
        }
    });
}

test('URL helper also loads without jQuery', () => {
    const { window } = load('https://example.test/admin/', false);
    assert.equal(window.appUrl('/logout'), 'https://example.test/admin/logout');
});
