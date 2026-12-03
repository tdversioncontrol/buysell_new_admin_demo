(function (window) {
    'use strict';

    const base = new URL(window.AppConfig.baseUrl);
    // Compatibility for existing scripts. Laravel supplies the base URL once.
    window.baseurl = base.href;

    window.appUrl = function (path = '') {
        const value = String(path);
        if (/^(?:[a-z][a-z\d+.-]*:|\/\/)/i.test(value)) {
            return value;
        }
        if (value.startsWith('?') || value.startsWith('#')) {
            return new URL(value, window.location.href).href;
        }
        const basePath = base.pathname.replace(/\/$/, '');
        // Already-prefixed URLs must not become /admin/admin/...
        if (basePath && (value === basePath || value.startsWith(basePath + '/') ||
            value.startsWith(basePath + '?') || value.startsWith(basePath + '#'))) {
            return new URL(value, base.origin).href;
        }
        return new URL(value.replace(/^\/+/, ''), base).href;
    };

    // Covers ajaxRequest(), $.ajax/get/post, Select2 and Bootstrap Table.
    // Do not intercept native fetch or rewrite navigation to other applications.
    if (window.jQuery) {
        window.jQuery.ajaxPrefilter(function (options) {
            options.url = window.appUrl(options.url);
        });
    }
})(window);
