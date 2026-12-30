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
    /* ------------------------------------------- Announcement live preview */
    (function () {
        var form = $('[data-ann-form]');
        var stage = $('[data-ann-preview]');
        if (!form || !stage) { return; }

        function field(name) { return $('[data-ann-field="' + name + '"]', form); }

        function setText(name, value, fallback) {
            $$('[data-preview="' + name + '"]', stage).forEach(function (el) {
                el.textContent = value !== '' ? value : (fallback || '');
            });
        }

        function update() {
            var title = field('title') ? field('title').value.trim() : '';
            var messageField = field('message');
            var message = messageField ? messageField.value.replace(/\r\n/g, '\n').trim() : '';
            var categorySelect = field('category');
            var categoryLabel = categorySelect && categorySelect.options[categorySelect.selectedIndex]
                ? categorySelect.options[categorySelect.selectedIndex].text
                : 'General notice';
            var toneSelect = field('tone');
            var tone = toneSelect ? toneSelect.value : 'gold';
            var linkUrl = field('link_url') ? field('link_url').value.trim() : '';
            var linkLabel = field('link_label') ? field('link_label').value.trim() : '';
            var typeRadio = $('input[name="display_type"]:checked', form);
            var type = typeRadio ? typeRadio.value : 'bar';
            var dismissible = field('is_dismissible') ? field('is_dismissible').checked : true;
            var typeLabel = '';
            if (typeRadio && typeRadio.closest) {
                var option = typeRadio.closest('.ann-type-option');
                var titleEl = option ? $('.ann-type-title', option) : null;
                typeLabel = titleEl ? titleEl.textContent : '';
            }

            stage.setAttribute('data-ann-mode', type);
            stage.setAttribute('data-tone', tone);
            stage.classList.toggle('is-nodismiss', !dismissible);
            stage.classList.toggle('is-nolink', linkUrl === '');

            setText('title', title, 'Announcement title');
            setText('message', message, 'Your message appears here.');
            setText('eyebrow', categoryLabel);
            setText('cta', (linkLabel !== '' ? linkLabel : 'Learn more') + ' \u2192');

            var badge = $('[data-ann-preview-type-label]');
            if (badge && typeLabel) { badge.textContent = typeLabel; }
        }

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    })();
})();
