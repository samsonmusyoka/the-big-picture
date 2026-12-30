/* ==========================================================================
   The Big Picture — main.js
   Progressive enhancements: navigation, reveal animations, copy-to-clipboard,
   toasts, support presets, product gallery, quantity steppers, newsletter.
   No dependencies. All handlers are delegated or bound per component.
   ========================================================================== */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
    var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------------------------------------------------------------- Toast */
    function toast(message, options) {
        var region = $('[data-toast-region]');
        if (!region) { return; }
        var opts = options || {};
        var el = document.createElement('div');
        el.className = 'toast' + (opts.type === 'error' ? ' toast-error' : '');
        el.setAttribute('role', 'status');
        var span = document.createElement('span');
        span.textContent = message;
        el.appendChild(span);
        region.appendChild(el);
        var life = typeof opts.duration === 'number' ? opts.duration : 3400;
        window.setTimeout(function () {
            el.classList.add('is-leaving');
            window.setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 260);
        }, life);
    }

    /* ----------------------------------------------------- Header on scroll */
    var header = $('[data-site-header]');
    var backToTop = $('[data-back-to-top]');
    var ticking = false;

    function onScroll() {
        var y = window.scrollY || window.pageYOffset || 0;
        if (header) { header.classList.toggle('is-scrolled', y > 8); }
        if (backToTop) {
            var show = y > 640;
            if (show && backToTop.hidden) { backToTop.hidden = false; }
            if (!show && !backToTop.hidden) { backToTop.hidden = true; }
        }
        ticking = false;
    }
    window.addEventListener('scroll', function () {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(onScroll);
        }
    }, { passive: true });
    onScroll();

    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
            var main = $('#main-content');
            if (main) { main.focus({ preventScroll: true }); }
        });
    }

    /* ---------------------------------------------------------- Mobile nav */
    var navToggle = $('[data-nav-toggle]');
    var primaryNav = $('[data-primary-nav]');

    function setNav(open) {
        if (!navToggle || !primaryNav) { return; }
        primaryNav.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }

    if (navToggle && primaryNav) {
        navToggle.addEventListener('click', function () {
            setNav(!primaryNav.classList.contains('is-open'));
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && primaryNav.classList.contains('is-open')) {
                setNav(false);
                navToggle.focus();
            }
        });
        primaryNav.addEventListener('click', function (event) {
            var link = event.target.closest('a');
            if (link) { setNav(false); }
        });
        document.addEventListener('click', function (event) {
            if (!primaryNav.classList.contains('is-open')) { return; }
            if (primaryNav.contains(event.target) || navToggle.contains(event.target)) { return; }
            setNav(false);
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) { setNav(false); }
        });
    }

    /* ------------------------------------------------------- Dismiss alerts */
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-dismiss-alert]');
        if (!btn) { return; }
        var alert = btn.closest('.alert');
        if (alert && alert.parentNode) { alert.parentNode.removeChild(alert); }
    });

    /* ----------------------------------------------------- Reveal on scroll */
    var revealItems = $$('[data-reveal]');
    if (revealItems.length) {
        if ('IntersectionObserver' in window && !reducedMotion) {
            revealItems.forEach(function (el, index) {
                var parent = el.parentNode;
                var siblings = parent ? $$('[data-reveal]', parent) : [];
                var pos = siblings.indexOf(el);
                if (pos > 0) {
                    el.style.setProperty('--reveal-delay', Math.min(pos * 70, 280) + 'ms');
                }
            });
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });
            revealItems.forEach(function (el) { observer.observe(el); });
        } else {
            revealItems.forEach(function (el) { el.classList.add('is-visible'); });
        }
    }

    /* ---------------------------------------------------- Copy link buttons */
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            try {
                if (document.execCommand('copy')) { resolve(); } else { reject(new Error('copy failed')); }
            } catch (err) {
                reject(err);
            }
            document.body.removeChild(area);
        });
    }

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-copy-url]');
        if (!btn) { return; }
        var url = btn.getAttribute('data-copy-url') || window.location.href;
        copyText(url).then(function () {
            toast('Link copied to clipboard.');
            btn.classList.add('is-copied');
            window.setTimeout(function () { btn.classList.remove('is-copied'); }, 1600);
        }).catch(function () {
            toast('Could not copy automatically. Copy this address: ' + url, { duration: 6000, type: 'error' });
        });
    });

    /* ---------------------------------------------------- Quantity steppers */
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-qty-step]');
        if (!btn) { return; }
        var wrap = btn.closest('.qty-control');
        var input = wrap ? $('input[type="number"], [data-cart-qty]', wrap) : null;
        if (!input) { return; }
        var step = parseInt(btn.getAttribute('data-qty-step'), 10) || 1;
        var min = parseInt(input.getAttribute('min'), 10);
        var max = parseInt(input.getAttribute('max'), 10);
        if (isNaN(min)) { min = 1; }
        if (isNaN(max)) { max = 20; }
        var value = parseInt(input.value, 10);
        if (isNaN(value)) { value = min; }
        value = Math.max(min, Math.min(max, value + step));
        input.value = String(value);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    /* ------------------------------------------------------ Product gallery */
    var mainImage = $('[data-product-main-image]');
    $$('[data-product-thumb]').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (!mainImage) { return; }
            var src = thumb.getAttribute('data-image-src');
            var alt = thumb.getAttribute('data-image-alt');
            if (src) { mainImage.src = src; }
            if (alt) { mainImage.alt = alt; }
            $$('[data-product-thumb]').forEach(function (other) {
                other.classList.toggle('is-active', other === thumb);
                other.setAttribute('aria-pressed', other === thumb ? 'true' : 'false');
            });
        });
    });

    /* -------------------------------------------------------- Support page */
    var supportForm = $('[data-support-form]');
    if (supportForm) {
        var amountRadios = $$('input[name="amount_choice"]', supportForm);
        var frequencyRadios = $$('input[name="frequency"]', supportForm);
        var customInput = $('[data-support-custom]', supportForm);
        var customRadio = amountRadios.filter(function (r) { return r.value === 'custom'; })[0] || null;
        var donationCard = supportForm.closest('.donation-card');

        $$('[data-support-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var amount = btn.getAttribute('data-amount') || '';
                var frequency = btn.getAttribute('data-frequency') || 'one_time';
                var matched = amountRadios.filter(function (r) { return r.value === amount; })[0];
                if (matched) {
                    matched.checked = true;
                } else if (customRadio) {
                    customRadio.checked = true;
                    if (customInput) { customInput.value = amount; }
                }
                frequencyRadios.forEach(function (r) { r.checked = r.value === frequency; });
                if (donationCard) {
                    var target = donationCard;
                    var offset = target.getBoundingClientRect().top + window.scrollY - 110;
                    window.scrollTo({ top: offset, behavior: reducedMotion ? 'auto' : 'smooth' });
                    donationCard.classList.remove('is-pulse');
                    void donationCard.offsetWidth;
                    donationCard.classList.add('is-pulse');
                }
                if (customRadio && customRadio.checked && customInput) {
                    customInput.focus({ preventScroll: true });
                }
                if (matched || (customInput && customInput.value.trim() !== '')) {
                    var shown = matched ? amount : (customInput ? customInput.value.trim() : amount);
                    toast('Selected $' + shown + ' ' + (frequency === 'monthly' ? 'monthly' : 'one-time') + '. Finish in the demo form below.');
                } else {
                    toast('Enter a custom amount from $1 to $5,000 to continue.');
                }
            });
        });

        if (customInput && customRadio) {
            customInput.addEventListener('input', function () {
                if (customInput.value.trim() !== '') { customRadio.checked = true; }
            });
            amountRadios.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (radio.value === 'custom') {
                        customInput.focus();
                    }
                });
            });
        }
    }

    /* ------------------------------------------------------ Newsletter forms */
    $$('[data-newsletter-form]').forEach(function (form) {
        var button = $('button[type="submit"]', form);
        var originalLabel = button ? button.innerHTML : '';
        var feedback = $('.newsletter-feedback', form);

        function showFeedback(message, isError) {
            if (!feedback) {
                feedback = document.createElement('p');
                feedback.className = 'newsletter-feedback';
                feedback.setAttribute('role', 'status');
                form.appendChild(feedback);
            }
            feedback.textContent = message;
            feedback.classList.toggle('is-error', !!isError);
            feedback.classList.add('is-visible');
        }

        form.addEventListener('submit', function (event) {
            if (!window.fetch || !window.FormData) { return; }
            event.preventDefault();
            if (form.classList.contains('is-submitting')) { return; }
            form.classList.add('is-submitting');
            if (button) { button.disabled = true; }

            var data = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                var type = response.headers.get('content-type') || '';
                if (type.indexOf('application/json') === -1) { throw new Error('unexpected response'); }
                return response.json();
            }).then(function (result) {
                form.classList.remove('is-submitting');
                if (button) { button.disabled = false; }
                if (result && result.ok) {
                    form.classList.add('is-success');
                    showFeedback(result.message || 'You are subscribed. Welcome to The Sunday Atlas.', false);
                    var email = $('input[type="email"]', form);
                    if (email) { email.value = ''; }
                    if (button) {
                        button.innerHTML = 'Subscribed <span aria-hidden="true">✓</span>';
                        window.setTimeout(function () {
                            button.innerHTML = originalLabel;
                            form.classList.remove('is-success');
                        }, 4200);
                    }
                } else {
                    showFeedback((result && result.message) || 'Something went wrong. Please try again.', true);
                }
            }).catch(function () {
                // Fall back to a normal form submission if the endpoint is unavailable.
                form.classList.remove('is-submitting');
                if (button) { button.disabled = false; }
                form.submit();
            });
        });
    });

    /* ------------------------------------------- Add to cart (demo storefront) */
    $$('[data-add-to-cart-form]').forEach(function (form) {
        var button = $('[data-add-to-cart]', form);
        if (!button) { return; }
        form.addEventListener('submit', function (event) {
            if (!window.TBPCart || typeof window.TBPCart.addItem !== 'function') { return; }
            event.preventDefault();
            var sizeInput = $('[data-cart-size]', form);
            var qtyInput = $('[data-cart-qty]', form);
            var qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;
            var max = qtyInput ? parseInt(qtyInput.getAttribute('max'), 10) : 20;
            if (isNaN(qty) || qty < 1) { qty = 1; }
            if (!isNaN(max) && max > 0 && qty > max) { qty = max; }
            if (qtyInput) { qtyInput.value = String(qty); }
            window.TBPCart.addItem({
                id: parseInt(button.getAttribute('data-product-id'), 10) || 0,
                slug: button.getAttribute('data-product-slug') || '',
                name: button.getAttribute('data-product-name') || 'Product',
                price: parseFloat(button.getAttribute('data-product-price')) || 0,
                image: button.getAttribute('data-product-image') || '',
                url: button.getAttribute('data-product-url') || '',
                size: sizeInput ? sizeInput.value : '',
                qty: qty
            });
            toast('Added to cart: ' + (button.getAttribute('data-product-name') || 'item') + '. This is the demo storefront.');
            var previous = button.innerHTML;
            button.innerHTML = 'Added to cart <span aria-hidden="true">✓</span>';
            button.classList.add('is-added');
            window.setTimeout(function () {
                button.innerHTML = previous;
                button.classList.remove('is-added');
            }, 1800);
        });
    });

    /* ------------------------------------------------------------ Announcements */
    (function () {
        var STORE_KEY = 'tbp_ann_dismissed_v1';
        var MAX_STORED = 40;

        function readStore() {
            try {
                var raw = window.localStorage.getItem(STORE_KEY);
                var data = raw ? JSON.parse(raw) : {};
                return data && typeof data === 'object' ? data : {};
            } catch (err) {
                return {};
            }
        }
        function writeStore(data) {
            try { window.localStorage.setItem(STORE_KEY, JSON.stringify(data)); } catch (err) { /* private mode */ }
        }
        function isDismissed(key) {
            return !!key && readStore()[key] === 1;
        }
        function remember(key) {
            if (!key) { return; }
            var store = readStore();
            store[key] = 1;
            var keys = Object.keys(store);
            if (keys.length > MAX_STORED) {
                for (var i = 0; i < keys.length - MAX_STORED; i++) { delete store[keys[i]]; }
            }
            writeStore(store);
        }

        /* Notification bar & banner: hide dismissed items, remember new dismissals. */
        $$('[data-ann]').forEach(function (item) {
            var key = item.getAttribute('data-ann-key') || '';
            if (isDismissed(key)) {
                if (item.parentNode) { item.parentNode.removeChild(item); }
                return;
            }
            var closeBtn = $('[data-ann-dismiss]', item);
            if (!closeBtn) { return; }
            closeBtn.addEventListener('click', function () {
                remember(key);
                item.classList.add('is-leaving');
                window.setTimeout(function () {
                    if (item.parentNode) { item.parentNode.removeChild(item); }
                }, reducedMotion ? 0 : 220);
            });
        });

        /* Popup: shown once per visitor (unless non-dismissible), with focus
           management, Escape / backdrop close and a simple focus trap. */
        var popup = $('[data-ann-popup]');
        if (!popup) { return; }
        var popupKey = popup.getAttribute('data-ann-key') || '';
        var popupDismissible = popup.getAttribute('data-ann-dismissible') !== '0';
        var popupCard = $('.ann-popup-card', popup);
        var lastFocused = null;
        var popupOpen = false;

        if (popupDismissible && isDismissed(popupKey)) { return; }

        function focusables() {
            if (!popupCard) { return []; }
            return $$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', popupCard)
                .filter(function (el) { return el.offsetParent !== null; });
        }

        function openPopup() {
            if (popupOpen) { return; }
            popupOpen = true;
            lastFocused = document.activeElement;
            popup.hidden = false;
            document.body.classList.add('ann-popup-open');
            // Force a reflow so the entrance transition runs from the hidden state.
            void popup.offsetWidth;
            popup.classList.add('is-open');
            var first = focusables()[0];
            window.setTimeout(function () {
                if (first) { first.focus(); } else if (popupCard) { popupCard.focus(); }
            }, reducedMotion ? 0 : 60);
        }

        function closePopup() {
            if (!popupOpen) { return; }
            popupOpen = false;
            if (popupDismissible) { remember(popupKey); }
            popup.classList.remove('is-open');
            document.body.classList.remove('ann-popup-open');
            window.setTimeout(function () { popup.hidden = true; }, reducedMotion ? 0 : 260);
            if (lastFocused && typeof lastFocused.focus === 'function') { lastFocused.focus({ preventScroll: true }); }
        }

        $$('[data-ann-popup-close]', popup).forEach(function (btn) {
            btn.addEventListener('click', closePopup);
        });

        document.addEventListener('keydown', function (event) {
            if (!popupOpen) { return; }
            if (event.key === 'Escape') {
                event.preventDefault();
                closePopup();
                return;
            }
            if (event.key !== 'Tab') { return; }
            var items = focusables();
            if (!items.length) {
                event.preventDefault();
                return;
            }
            var first = items[0];
            var last = items[items.length - 1];
            var active = document.activeElement;
            var inside = popupCard && popupCard.contains(active);
            if (event.shiftKey && (active === first || !inside)) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (active === last || !inside)) {
                event.preventDefault();
                first.focus();
            }
        });

        window.setTimeout(openPopup, 600);
    })();

    /* ------------------------------------------------------- Service worker */
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', function () {
            var script = document.querySelector('script[src*="assets/js/main.js"]');
            var base = script && script.src.indexOf('assets/js/') !== -1
                ? script.src.split('assets/js/')[0]
                : (window.location.origin + '/');
            navigator.serviceWorker.register(base + 'sw.js').catch(function () {
                // The site works fully without the PWA layer.
            });
        });
    }

    /* -------------------------------------------------------------- Exports */
    window.TBP = { toast: toast, copyText: copyText };
})();
