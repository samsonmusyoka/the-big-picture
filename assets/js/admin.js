/* ==========================================================================
   The Big Picture — admin.js
   Admin shell behaviour: sidebar drawer, delete confirmations, slug helper,
   alert dismissal. No dependencies.
   ========================================================================== */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

    /* ----------------------------------------------------- Sidebar drawer */
    var menuBtn = $('[data-admin-menu]');
    var sidebar = $('#admin-sidebar');
    var backdrop = $('[data-admin-backdrop]');

    function setSidebar(open) {
        if (!menuBtn || !sidebar) { return; }
        sidebar.classList.toggle('is-open', open);
        document.body.classList.toggle('admin-nav-open', open);
        menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (backdrop) { backdrop.hidden = !open; }
    }

    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', function () {
            setSidebar(!sidebar.classList.contains('is-open'));
        });
        if (backdrop) {
            backdrop.addEventListener('click', function () { setSidebar(false); });
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setSidebar(false);
                menuBtn.focus();
            }
        });
        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a') && window.innerWidth <= 980) { setSidebar(false); }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 980) { setSidebar(false); }
        });
    }

    /* ---------------------------------------------------- Delete confirms */
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.matches || !form.matches('form[data-confirm]')) { return; }
        var message = form.getAttribute('data-confirm') || 'Are you sure? This cannot be undone.';
        if (!window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    /* ------------------------------------------------------- Alert dismiss */
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-dismiss-alert]');
        if (!btn) { return; }
        var alert = btn.closest('.alert');
        if (alert && alert.parentNode) { alert.parentNode.removeChild(alert); }
    });

    /* ----------------------------------------------------------- Slug helper */
    function slugify(value) {
        var text = String(value || '');
        if (text.normalize) {
            text = text.normalize('NFKD').replace(/[\u0300-\u036f]/g, '');
        }
        return text
            .toLowerCase()
            .replace(/['’"]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .replace(/-{2,}/g, '-')
            .slice(0, 80)
            .replace(/-+$/g, '');
    }

    $$('[data-slug-source]').forEach(function (source) {
        var form = source.closest('form') || document;
        var target = $('[data-slug-target]', form);
        if (!target) { return; }
        var touched = target.value.trim() !== '';

        target.addEventListener('input', function () {
            touched = target.value.trim() !== '';
        });
        target.addEventListener('blur', function () {
            if (target.value.trim() === '') {
                target.value = slugify(source.value);
                touched = target.value !== '';
            }
        });
        source.addEventListener('input', function () {
            if (!touched) { target.value = slugify(source.value); }
        });
    });

    /* ------------------------------------------- Preview image file inputs */
    $$('input[type="file"][data-preview-target]').forEach(function (input) {
        var preview = document.getElementById(input.getAttribute('data-preview-target'));
        if (!preview) { return; }
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file || !/^image\//.test(file.type)) { return; }
            var url = URL.createObjectURL(file);
            preview.src = url;
            preview.hidden = false;
        });
    });
})();
