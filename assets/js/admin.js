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

    /* ------------------------------------------------------- Video upload helper
       Selecting a video file posts the form over XHR so the admin sees real
       upload progress (percentage, transferred size, speed) plus a processing
       state while the server saves the episode. Without JS or XHR the form
       falls back to a normal multipart submit. */
    (function () {
        var inputs = $$('input[type="file"][data-video-file]');
        if (!inputs.length) { return; }

        function formatBytes(bytes) {
            if (bytes >= 1073741824) { return (bytes / 1073741824).toFixed(2) + ' GB'; }
            if (bytes >= 1048576) { return (bytes / 1048576).toFixed(1) + ' MB'; }
            if (bytes >= 1024) { return Math.round(bytes / 1024) + ' KB'; }
            return bytes + ' B';
        }

        function showErrors(formEl, messages) {
            var old = $('[data-upload-errors]');
            if (old && old.parentNode) { old.parentNode.removeChild(old); }
            var box = document.createElement('div');
            box.className = 'alert alert-error alert-block';
            box.setAttribute('role', 'alert');
            box.setAttribute('data-upload-errors', '');
            var title = document.createElement('strong');
            title.textContent = 'Please fix the following:';
            box.appendChild(title);
            var list = document.createElement('ul');
            messages.forEach(function (text) {
                var li = document.createElement('li');
                li.textContent = text;
                list.appendChild(li);
            });
            box.appendChild(list);
            if (formEl && formEl.parentNode) { formEl.parentNode.insertBefore(box, formEl); }
            if (box.scrollIntoView) { box.scrollIntoView({ block: 'center' }); }
        }

        inputs.forEach(function (input) {
            var form = input.form;
            var info = (form && $('[data-video-file-info]', form)) || $('[data-video-file-info]');
            var maxBytes = parseInt(input.getAttribute('data-max-bytes') || '0', 10);
            var maxLabel = input.getAttribute('data-max-label') || '';
            var defaultText = info ? info.textContent : '';
            var uploading = false;
            var hideTimer = null;

            function refresh() {
                var file = input.files && input.files[0];
                if (!info) { return; }
                info.classList.remove('is-warning');
                input.setCustomValidity('');
                if (!file) {
                    info.textContent = defaultText;
                    return;
                }
                if (maxBytes > 0 && file.size > maxBytes) {
                    var message = file.name + ' is ' + formatBytes(file.size) + ' — larger than this server\'s '
                        + (maxLabel || 'upload') + ' limit. Choose a smaller file or raise the upload limit.';
                    info.textContent = message;
                    info.classList.add('is-warning');
                    input.setCustomValidity(message);
                } else {
                    info.textContent = 'Selected: ' + file.name + ' (' + formatBytes(file.size) + '). Save the episode to finish uploading.';
                }
            }

            input.addEventListener('change', refresh);
            if (!form) { return; }

            function beginUpload(file) {
                var hud = $('[data-upload-progress]');
                if (!hud) { return false; }
                var labelEl = $('[data-upload-progress-label]', hud);
                var pctEl = $('[data-upload-progress-pct]', hud);
                var barEl = $('[data-upload-progress-bar]', hud);
                var trackEl = $('[data-upload-progress-track]', hud);
                var metaEl = $('[data-upload-progress-meta]', hud);
                var submitButtons = $$('button[type="submit"]', form);
                if (form.id) { submitButtons = submitButtons.concat($$('button[form="' + form.id + '"]')); }
                var finished = false;
                var lastLoaded = 0;
                var lastTime = 0;
                var speed = 0;

                function setPct(pct, label) {
                    pct = Math.max(0, Math.min(100, Math.round(pct)));
                    if (pctEl) { pctEl.textContent = pct + '%'; }
                    if (barEl) { barEl.style.width = pct + '%'; }
                    if (trackEl) { trackEl.setAttribute('aria-valuenow', String(pct)); }
                    if (labelEl && label) { labelEl.textContent = label; }
                }

                function onBeforeUnload(event) {
                    event.preventDefault();
                    event.returnValue = '';
                    return '';
                }

                function end() {
                    if (finished) { return; }
                    finished = true;
                    uploading = false;
                    window.removeEventListener('beforeunload', onBeforeUnload);
                    submitButtons.forEach(function (btn) { btn.disabled = false; });
                    form.classList.remove('is-uploading');
                }

                function fail(label, message) {
                    if (finished) { return; }
                    end();
                    hud.classList.remove('is-processing');
                    hud.classList.add('is-error');
                    setPct(0, label);
                    if (metaEl) { metaEl.textContent = message; }
                    if (hideTimer) { window.clearTimeout(hideTimer); }
                    hideTimer = window.setTimeout(function () {
                        if (!uploading) { hud.hidden = true; hud.classList.remove('is-error'); }
                    }, 8000);
                }

                uploading = true;
                if (hideTimer) { window.clearTimeout(hideTimer); hideTimer = null; }
                submitButtons.forEach(function (btn) { btn.disabled = true; });
                form.classList.add('is-uploading');
                hud.hidden = false;
                hud.classList.remove('is-error', 'is-processing');
                setPct(0, 'Uploading ' + file.name + '…');
                if (metaEl) { metaEl.textContent = formatBytes(file.size) + ' · starting…'; }
                window.addEventListener('beforeunload', onBeforeUnload);

                var xhr = new XMLHttpRequest();
                xhr.open('POST', form.getAttribute('action') || window.location.href, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.addEventListener('progress', function (event) {
                    if (finished || !event.lengthComputable || !event.total) { return; }
                    var now = new Date().getTime();
                    if (lastTime && event.loaded > lastLoaded) {
                        var instant = ((event.loaded - lastLoaded) * 1000) / Math.max(1, now - lastTime);
                        speed = speed > 0 ? (speed * 0.7 + instant * 0.3) : instant;
                    }
                    lastLoaded = event.loaded;
                    lastTime = now;
                    var ratio = event.loaded / event.total;
                    // Hold at 99% until the final chunk is acknowledged.
                    setPct(ratio >= 1 ? 100 : Math.min(99, Math.floor(ratio * 100)), 'Uploading ' + file.name + '…');
                    if (metaEl) {
                        var parts = [formatBytes(event.loaded) + ' of ' + formatBytes(event.total)];
                        if (speed > 0) { parts.push(formatBytes(Math.round(speed)) + '/s'); }
                        metaEl.textContent = parts.join(' · ');
                    }
                });

                xhr.upload.addEventListener('load', function () {
                    if (finished) { return; }
                    hud.classList.add('is-processing');
                    setPct(100, 'Upload complete — saving the episode…');
                    if (metaEl) { metaEl.textContent = 'Saving on the server. Large films can take a moment.'; }
                });

                xhr.addEventListener('load', function () {
                    if (finished) { return; }
                    var data = null;
                    try { data = JSON.parse(xhr.responseText); } catch (err) { data = null; }
                    if (xhr.status === 419) {
                        fail('Session expired', 'Your session expired while uploading. Reload the page, sign in again and retry.');
                        return;
                    }
                    if (!data || typeof data !== 'object') {
                        fail('Not saved', 'The server returned an unexpected response (' + xhr.status + '). Your video was not saved.');
                        return;
                    }
                    if (data.ok) {
                        setPct(100, 'Saved — opening the episode…');
                        if (metaEl) { metaEl.textContent = 'Redirecting…'; }
                        end();
                        window.location.assign(data.redirect || window.location.href);
                        return;
                    }
                    var list = Array.isArray(data.errors) && data.errors.length ? data.errors : ['The episode could not be saved.'];
                    fail('Not saved', 'The episode was not saved. Fix the messages above and save again.');
                    showErrors(form, list);
                });

                xhr.addEventListener('error', function () {
                    fail('Upload failed', 'The upload failed — check your connection and try again.');
                });
                xhr.addEventListener('abort', function () {
                    fail('Upload cancelled', 'The upload was cancelled.');
                });
                xhr.addEventListener('timeout', function () {
                    fail('Upload timed out', 'The upload timed out. Try a smaller file or a faster connection.');
                });

                xhr.send(new FormData(form));
                return true;
            }

            form.addEventListener('submit', function (event) {
                var file = input.files && input.files[0];
                if (file && maxBytes > 0 && file.size > maxBytes) {
                    event.preventDefault();
                    refresh();
                    if (info && info.scrollIntoView) { info.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
                    input.reportValidity();
                    return;
                }
                if (uploading) {
                    event.preventDefault();
                    return;
                }
                if (!file || !window.FormData || !window.XMLHttpRequest) { return; }
                if (beginUpload(file)) { event.preventDefault(); }
            });
        });
    })();
})();
