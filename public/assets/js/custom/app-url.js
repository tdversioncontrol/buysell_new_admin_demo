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

    // Legacy root-relative links are corrected only for known Laravel routes.
    // Absolute links may deliberately target the storefront and stay unchanged.
    const prefixes = new Set(window.AppConfig.routePrefixes || []);
    window.adminUrl = function (value) {
        if (typeof value !== 'string' || !value || /^[?#]/.test(value) || /^(?:[a-z][a-z\d+.-]*:|\/\/)/i.test(value)) return value;
        let url;
        try { url = new URL(value, window.location.href); } catch (_) { return value; }
        const basePath = base.pathname.replace(/\/$/, '');
        if (url.origin !== base.origin || !basePath || url.pathname === basePath || url.pathname.startsWith(basePath + '/')) return value;
        if (!prefixes.has(url.pathname.split('/').filter(Boolean)[0])) return value;
        return window.appUrl(url.pathname + url.search + url.hash);
    };

    // Covers ajaxRequest(), $.ajax/get/post, Select2 and Bootstrap Table.
    if (window.jQuery) {
        window.jQuery.ajaxPrefilter(function (options) {
            options.url = window.appUrl(window.adminUrl(options.url));
        });
    }

    if (window.fetch) {
        const fetch = window.fetch;
        window.fetch = function (input, options) {
            return fetch.call(this, typeof input === 'string' ? window.adminUrl(input) : input, options);
        };
    }

    if (window.document) {
        const document = window.document;
        function normalize(element) {
            if (element.hasAttribute('data-app-url-ignore')) return;
            const attribute = element.tagName === 'FORM' ? 'action' : 'href';
            const original = element.getAttribute(attribute);
            const updated = window.adminUrl(original);
            if (updated !== original) element.setAttribute(attribute, updated);
        }
        function scan(root) {
            if (root.matches && root.matches('a[href], form[action]')) normalize(root);
            if (root.querySelectorAll) root.querySelectorAll('a[href], form[action]').forEach(normalize);
        }
        for (const name of ['click', 'auxclick', 'contextmenu']) {
            document.addEventListener(name, function (event) {
                const anchor = event.target.closest && event.target.closest('a[href]');
                if (anchor) normalize(anchor);
            }, true);
        }
        document.addEventListener('submit', function (event) {
            if (event.target.tagName === 'FORM') normalize(event.target);
        }, true);
        function initialize() {
            scan(document);
            if (window.MutationObserver) {
                new window.MutationObserver(function (changes) {
                    changes.forEach(change => change.addedNodes.forEach(scan));
                }).observe(document.documentElement, { childList: true, subtree: true });
            }
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
        else initialize();
    }
})(window);
