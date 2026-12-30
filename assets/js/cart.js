/* ==========================================================================
   The Big Picture — cart.js
   Client-side demo cart stored in localStorage under "tbp_cart_v1".
   No payment is taken. Server-side checkout re-validates prices and stock.
   Exposes window.TBPCart for main.js (add-to-cart buttons).
   ========================================================================== */
(function () {
    'use strict';

    var STORAGE_KEY = 'tbp_cart_v1';
    var MAX_QTY = 20;
    var MAX_LINES = 40;
    var SYMBOLS = { USD: '$', GBP: '£', EUR: '€', KES: 'KSh ' };

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

    function num(value, fallback) {
        var n = parseFloat(value);
        return isNaN(n) ? fallback : n;
    }

    function clampQty(value) {
        var n = parseInt(value, 10);
        if (isNaN(n) || n < 1) { return 1; }
        return Math.min(MAX_QTY, n);
    }

    /** Only allow relative paths or http(s) URLs for stored image/product links. */
    function safeUrl(value) {
        var raw = String(value || '').trim();
        if (/^https?:\/\//i.test(raw) || /^\/(?!\/)/.test(raw)) { return raw; }
        return '';
    }

    function sanitizeItem(raw) {
        if (!raw || typeof raw !== 'object') { return null; }
        var id = parseInt(raw.id, 10);
        var price = num(raw.price, NaN);
        if (!id || id < 1 || !isFinite(price) || price < 0) { return null; }
        var name = String(raw.name || 'Product').slice(0, 160);
        return {
            id: id,
            slug: String(raw.slug || '').slice(0, 160),
            name: name,
            price: Math.round(price * 100) / 100,
            image: safeUrl(raw.image),
            url: safeUrl(raw.url),
            size: String(raw.size || '').slice(0, 30),
            qty: clampQty(raw.qty)
        };
    }

    function read() {
        var items = [];
        try {
            var raw = window.localStorage.getItem(STORAGE_KEY);
            if (!raw) { return items; }
            var parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) { return items; }
            parsed.slice(0, MAX_LINES).forEach(function (row) {
                var item = sanitizeItem(row);
                if (item) { items.push(item); }
            });
        } catch (err) {
            items = [];
        }
        return items;
    }

    function write(items) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items.slice(0, MAX_LINES)));
        } catch (err) {
            // Storage unavailable (private mode or quota) — the cart simply stays in memory for this page.
        }
    }

    function keyOf(item) { return String(item.id) + '|' + String(item.size || '').toLowerCase(); }

    function count(items) {
        return (items || read()).reduce(function (sum, item) { return sum + item.qty; }, 0);
    }

    function subtotal(items) {
        return (items || read()).reduce(function (sum, item) { return sum + item.price * item.qty; }, 0);
    }

    function formatMoney(amount, currency) {
        var code = String(currency || 'USD').toUpperCase();
        try {
            return new Intl.NumberFormat(undefined, { style: 'currency', currency: code, minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
        } catch (err) {
            var symbol = SYMBOLS[code] || (code + ' ');
            return symbol + Number(amount).toFixed(2);
        }
    }

    function configFromElement(el) {
        return {
            currency: String((el && el.getAttribute('data-currency')) || 'USD').toUpperCase(),
            flatShipping: num(el && el.getAttribute('data-flat-shipping'), 8),
            freeShipping: num(el && el.getAttribute('data-free-shipping'), 75)
        };
    }

    function shippingFor(sub, cfg) {
        if (sub <= 0) { return 0; }
        if (cfg.freeShipping > 0 && sub >= cfg.freeShipping) { return 0; }
        return cfg.flatShipping;
    }

    /* --------------------------------------------------------------- Badge */
    var lastCount = null;
    function refreshBadge(items) {
        var total = count(items);
        $$('[data-cart-count]').forEach(function (badge) {
            badge.textContent = String(total);
            if (lastCount !== null && lastCount !== total) {
                badge.classList.remove('is-bumped');
                void badge.offsetWidth;
                badge.classList.add('is-bumped');
            }
        });
        lastCount = total;
    }

    /* ----------------------------------------------------------- Mutations */
    function commit(items) {
        write(items);
        refreshBadge(items);
        renderCartPage();
        renderCheckoutPage();
        document.dispatchEvent(new CustomEvent('tbp:cart-updated', { detail: { items: items } }));
    }

    function addItem(product) {
        var item = sanitizeItem(product);
        if (!item) { return false; }
        var items = read();
        var key = keyOf(item);
        var existing = null;
        for (var i = 0; i < items.length; i++) {
            if (keyOf(items[i]) === key) { existing = items[i]; break; }
        }
        if (existing) {
            existing.qty = clampQty(existing.qty + item.qty);
            existing.price = item.price;
            existing.name = item.name;
            if (item.image) { existing.image = item.image; }
        } else {
            if (items.length >= MAX_LINES) { return false; }
            items.push(item);
        }
        commit(items);
        return true;
    }

    function updateQty(key, qty) {
        var items = read();
        var next = [];
        items.forEach(function (item) {
            if (keyOf(item) === key) {
                var q = clampQty(qty);
                if (q > 0) {
                    item.qty = q;
                    next.push(item);
                }
            } else {
                next.push(item);
            }
        });
        commit(next);
    }

    function removeItem(key) {
        commit(read().filter(function (item) { return keyOf(item) !== key; }));
    }

    function clear() {
        commit([]);
    }

    function clearOnSuccess() {
        if (!$('[data-checkout-success]')) { return; }
        write([]);
        refreshBadge([]);
    }

    /* -------------------------------------------------------- Shared builders */
    function buildQtyControl(item, cfg, key) {
        var wrap = document.createElement('div');
        wrap.className = 'qty-control';

        var minus = document.createElement('button');
        minus.type = 'button';
        minus.className = 'qty-btn';
        minus.setAttribute('data-cart-step', '-1');
        minus.setAttribute('data-cart-key', key);
        minus.setAttribute('aria-label', 'Decrease quantity for ' + item.name);
        minus.textContent = '−';

        var input = document.createElement('input');
        input.type = 'number';
        input.min = '1';
        input.max = String(MAX_QTY);
        input.value = String(item.qty);
        input.setAttribute('data-cart-line-qty', '');
        input.setAttribute('data-cart-key', key);
        input.setAttribute('aria-label', 'Quantity for ' + item.name);
        input.inputMode = 'numeric';

        var plus = document.createElement('button');
        plus.type = 'button';
        plus.className = 'qty-btn';
        plus.setAttribute('data-cart-step', '1');
        plus.setAttribute('data-cart-key', key);
        plus.setAttribute('aria-label', 'Increase quantity for ' + item.name);
        plus.textContent = '+';

        wrap.appendChild(minus);
        wrap.appendChild(input);
        wrap.appendChild(plus);
        return wrap;
    }

    function makeMedia(item) {
        var media = document.createElement('a');
        media.className = 'cart-item-media';
        media.href = item.url || '#';
        media.tabIndex = -1;
        media.setAttribute('aria-hidden', 'true');
        if (item.image) {
            var img = document.createElement('img');
            img.src = item.image;
            img.alt = '';
            img.width = 92;
            img.height = 92;
            img.loading = 'lazy';
            media.appendChild(img);
        }
        return media;
    }

    /* ------------------------------------------------------------ Cart page */
    function renderCartPage() {
        var root = $('[data-cart-page]');
        if (!root) { return; }
        var cfg = configFromElement(root);
        var items = read();
        var itemsEl = $('[data-cart-items]', root);
        var loadingEl = $('[data-cart-loading]', root);
        var emptyEl = $('[data-cart-empty]', root);
        var summaryEl = $('[data-cart-summary]', root);
        var continueEl = $('[data-cart-continue]', root);

        if (loadingEl) { loadingEl.hidden = true; }
        var hasItems = items.length > 0;
        if (emptyEl) { emptyEl.hidden = hasItems; }
        if (summaryEl) { summaryEl.hidden = !hasItems; }
        if (continueEl) { continueEl.hidden = !hasItems; }
        if (!itemsEl) { return; }
        itemsEl.hidden = !hasItems;
        itemsEl.textContent = '';

        var sub = 0;
        items.forEach(function (item) {
            var key = keyOf(item);
            var lineTotal = item.price * item.qty;
            sub += lineTotal;

            var row = document.createElement('article');
            row.className = 'cart-item';
            row.setAttribute('data-cart-item', key);
            row.appendChild(makeMedia(item));

            var info = document.createElement('div');
            info.className = 'cart-item-info';

            var title = document.createElement('h2');
            title.className = 'cart-item-title';
            if (item.url) {
                var link = document.createElement('a');
                link.href = item.url;
                link.textContent = item.name;
                title.appendChild(link);
            } else {
                title.textContent = item.name;
            }
            info.appendChild(title);

            var meta = document.createElement('p');
            meta.className = 'cart-item-meta';
            meta.textContent = (item.size ? 'Size: ' + item.size + ' · ' : '') + formatMoney(item.price, cfg.currency) + ' each';
            info.appendChild(meta);

            var controls = document.createElement('div');
            controls.className = 'cart-item-controls';
            controls.appendChild(buildQtyControl(item, cfg, key));

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'cart-item-remove';
            remove.setAttribute('data-cart-remove', '');
            remove.setAttribute('data-cart-key', key);
            remove.setAttribute('aria-label', 'Remove ' + item.name + ' from cart');
            remove.textContent = 'Remove';
            controls.appendChild(remove);
            info.appendChild(controls);
            row.appendChild(info);

            var price = document.createElement('div');
            price.className = 'cart-item-price';
            price.textContent = formatMoney(lineTotal, cfg.currency);
            if (item.qty > 1) {
                var small = document.createElement('small');
                small.textContent = item.qty + ' × ' + formatMoney(item.price, cfg.currency);
                price.appendChild(small);
            }
            row.appendChild(price);
            itemsEl.appendChild(row);
        });

        sub = Math.round(sub * 100) / 100;
        var ship = shippingFor(sub, cfg);
        var total = Math.round((sub + ship) * 100) / 100;

        var subEl = $('[data-cart-subtotal]', root);
        var shipEl = $('[data-cart-shipping]', root);
        var totalEl = $('[data-cart-total]', root);
        var noteEl = $('[data-cart-shipping-note]', root);
        if (subEl) { subEl.textContent = formatMoney(sub, cfg.currency); }
        if (shipEl) { shipEl.textContent = ship === 0 ? 'Free' : formatMoney(ship, cfg.currency); }
        if (totalEl) { totalEl.textContent = formatMoney(total, cfg.currency); }
        if (noteEl) {
            if (ship === 0 && cfg.freeShipping > 0) {
                noteEl.textContent = 'Free demo shipping applied on orders of ' + formatMoney(cfg.freeShipping, cfg.currency) + ' or more.';
            } else if (cfg.freeShipping > 0) {
                var remaining = Math.max(0, cfg.freeShipping - sub);
                noteEl.textContent = 'Flat ' + formatMoney(cfg.flatShipping, cfg.currency) + ' demo shipping. Add ' + formatMoney(remaining, cfg.currency) + ' more to unlock free shipping.';
            } else {
                noteEl.textContent = 'Flat ' + formatMoney(cfg.flatShipping, cfg.currency) + ' demo shipping.';
            }
        }
    }

    /* -------------------------------------------------------- Checkout page */
    function renderCheckoutPage() {
        var root = $('[data-checkout-page]');
        if (!root) { return; }
        var cfg = configFromElement(root);
        var items = read();
        var itemsEl = $('[data-checkout-items]', root);
        var emptyEl = $('[data-checkout-empty]', root);
        var payloadEl = $('[data-checkout-payload]', root);
        var submitEl = $('[data-checkout-submit]', root);
        var formEl = $('[data-checkout-form]', root);
        var hasItems = items.length > 0;

        if (emptyEl) { emptyEl.hidden = hasItems; }
        if (submitEl) { submitEl.disabled = !hasItems; }
        if (formEl) { formEl.classList.toggle('is-empty', !hasItems); }
        if (payloadEl) {
            payloadEl.value = JSON.stringify(items.map(function (item) {
                return { product_id: item.id, quantity: item.qty, size: item.size };
            }));
        }
        if (!itemsEl) { return; }
        itemsEl.textContent = '';

        if (!hasItems) {
            var note = document.createElement('p');
            note.className = 'summary-note';
            note.textContent = 'No items yet.';
            itemsEl.appendChild(note);
            return;
        }

        var sub = 0;
        items.forEach(function (item) {
            var lineTotal = item.price * item.qty;
            sub += lineTotal;
            var row = document.createElement('div');
            row.className = 'checkout-item';

            var media = document.createElement('div');
            media.className = 'checkout-item-media';
            if (item.image) {
                var img = document.createElement('img');
                img.src = item.image;
                img.alt = '';
                img.width = 52;
                img.height = 52;
                img.loading = 'lazy';
                media.appendChild(img);
            }
            row.appendChild(media);

            var info = document.createElement('div');
            var name = document.createElement('p');
            name.className = 'checkout-item-name';
            name.textContent = item.name;
            info.appendChild(name);
            var meta = document.createElement('p');
            meta.className = 'checkout-item-meta';
            meta.textContent = (item.size ? 'Size ' + item.size + ' · ' : '') + 'Qty ' + item.qty;
            info.appendChild(meta);
            row.appendChild(info);

            var price = document.createElement('p');
            price.className = 'checkout-item-total';
            price.textContent = formatMoney(lineTotal, cfg.currency);
            row.appendChild(price);

            itemsEl.appendChild(row);
        });

        sub = Math.round(sub * 100) / 100;
        var ship = shippingFor(sub, cfg);
        var total = Math.round((sub + ship) * 100) / 100;
        var subEl = $('[data-checkout-subtotal]', root);
        var shipEl = $('[data-checkout-shipping]', root);
        var totalEl = $('[data-checkout-total]', root);
        if (subEl) { subEl.textContent = formatMoney(sub, cfg.currency); }
        if (shipEl) { shipEl.textContent = ship === 0 ? 'Free' : formatMoney(ship, cfg.currency); }
        if (totalEl) { totalEl.textContent = formatMoney(total, cfg.currency); }
    }

    /* ------------------------------------------------------------- Events */
    document.addEventListener('click', function (event) {
        var stepBtn = event.target.closest('[data-cart-step]');
        if (stepBtn) {
            var stepKey = stepBtn.getAttribute('data-cart-key') || '';
            var row = stepBtn.closest('[data-cart-item]');
            var input = row ? $('[data-cart-line-qty]', row) : null;
            var current = read().filter(function (i) { return keyOf(i) === stepKey; })[0];
            var base = input ? parseInt(input.value, 10) : (current ? current.qty : 1);
            if (isNaN(base)) { base = 1; }
            var next = clampQty(base + (parseInt(stepBtn.getAttribute('data-cart-step'), 10) || 1));
            updateQty(stepKey, next);
            return;
        }
        var removeBtn = event.target.closest('[data-cart-remove]');
        if (removeBtn) {
            removeItem(removeBtn.getAttribute('data-cart-key') || '');
            if (window.TBP && typeof window.TBP.toast === 'function') { window.TBP.toast('Item removed from cart.'); }
            return;
        }
        if (event.target.closest('[data-cart-clear]')) {
            if (window.confirm('Remove all items from your demo cart?')) {
                clear();
                if (window.TBP && typeof window.TBP.toast === 'function') { window.TBP.toast('Cart cleared.'); }
            }
        }
    });

    document.addEventListener('change', function (event) {
        var input = event.target.closest('[data-cart-line-qty]');
        if (!input) { return; }
        var key = input.getAttribute('data-cart-key') || '';
        var qty = clampQty(input.value);
        input.value = String(qty);
        updateQty(key, qty);
    });

    window.addEventListener('storage', function (event) {
        if (event.key !== STORAGE_KEY) { return; }
        refreshBadge();
        renderCartPage();
        renderCheckoutPage();
    });

    /* -------------------------------------------------------------- Boot */
    function boot() {
        clearOnSuccess();
        refreshBadge();
        renderCartPage();
        renderCheckoutPage();
        // Expose globals once the DOM is ready.
        window.TBPCart = {
            key: STORAGE_KEY,
            getItems: read,
            addItem: addItem,
            updateQty: updateQty,
            removeItem: removeItem,
            clear: clear,
            count: function () { return count(); },
            subtotal: function () { return subtotal(); },
            formatMoney: formatMoney,
            refresh: function () {
                refreshBadge();
                renderCartPage();
                renderCheckoutPage();
            }
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
