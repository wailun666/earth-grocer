(() => {
    const categorySelect = document.getElementById('productCategory');
    const brandSelect = document.getElementById('productBrandId');
    if (!categorySelect || !brandSelect) return;

    const placeholderText = (brandSelect.querySelector('option[value=""]') || {}).textContent || '-- Select Brand --';
    const originalBrands = Array.from(brandSelect.options || [])
        .filter(opt => opt.value !== '')
        .map(opt => ({ value: opt.value, label: opt.textContent }));

    let catToBrands = {};
    let brands = [];
    const initialCategory = categorySelect.dataset.initialCategory || categorySelect.value || '';
    const initialBrand = brandSelect.dataset.initialBrand || brandSelect.value || '';

    try {
        catToBrands = JSON.parse(brandSelect.dataset.catBrands || '{}');
    } catch (e) {
        catToBrands = {};
    }

    try {
        brands = JSON.parse(brandSelect.dataset.brands || '[]');
    } catch (e) {
        brands = [];
    }

    if (!Array.isArray(brands) || brands.length === 0) {
        brands = originalBrands;
    }

    function buildOption(value, label) {
        const opt = document.createElement('option');
        opt.value = value;
        opt.textContent = label;
        return opt;
    }

    function refreshBrands(categoryId, keepValue) {
        if (!Array.isArray(brands) || brands.length === 0) {
            return;
        }

        const allowed = catToBrands[categoryId] || [];
        const useFilter = categoryId !== '' && Array.isArray(allowed) && allowed.length > 0;
        const list = useFilter
            ? brands.filter(brand => allowed.includes(String(brand.value)))
            : brands;

        brandSelect.innerHTML = '';
        brandSelect.appendChild(buildOption('', placeholderText));
        list.forEach(brand => brandSelect.appendChild(buildOption(brand.value, brand.label)));

        const shouldKeep = keepValue && Array.from(brandSelect.options).some(opt => opt.value === keepValue);
        brandSelect.value = shouldKeep ? keepValue : '';
    }

    refreshBrands(initialCategory, initialBrand);

    categorySelect.addEventListener('change', () => {
        refreshBrands(categorySelect.value || '', '');
    });
})();

// Wishlist controls for product detail and related cards
(() => {
    let wishlistProductIds = new Set();
    let wishlistCounts = new Map();

    const parseResponse = async (response) => {
        const contentType = response.headers.get('content-type') || '';
        const text = await response.text();
        const trimmed = (text || '').trim();
        const looksJson = contentType.includes('application/json') || trimmed.startsWith('{') || trimmed.startsWith('[');

        const withMeta = (payload) => {
            if (payload && typeof payload === 'object') {
                payload._http_status = response.status;
                payload._ok = response.ok;
                payload._redirected = !!response.redirected;
                payload._url = response.url || '';
                payload._content_type = contentType;
                return payload;
            }
            return {
                value: payload,
                _http_status: response.status,
                _ok: response.ok,
                _redirected: !!response.redirected,
                _url: response.url || '',
                _content_type: contentType,
            };
        };

        // If the router redirected us to login (302 -> followed by fetch), we'll receive HTML from the login page.
        // Detect it via response.redirected + final URL, and normalize into a consistent "not logged in" shape.
        const finalUrl = response.url || '';
        const redirectedToLogin = response.redirected && /controller=auth&action=login/i.test(finalUrl);
        if (redirectedToLogin) {
            return withMeta({
                success: false,
                logged_in: false,
                message: 'Please login to continue',
                _redirected_to_login: true,
            });
        }

        const tryParse = (payload) => {
            try {
                return JSON.parse(payload);
            } catch (_err) {
                return null;
            }
        };

        if (looksJson) {
            let parsed = tryParse(trimmed);
            if (!parsed) {
                const firstBrace = trimmed.indexOf('{');
                const lastBrace = trimmed.lastIndexOf('}');
                if (firstBrace !== -1 && lastBrace !== -1 && lastBrace > firstBrace) {
                    parsed = tryParse(trimmed.slice(firstBrace, lastBrace + 1));
                }
            }
            if (parsed) return withMeta(parsed);
            console.error('Wishlist JSON parse error', trimmed);
            return withMeta({ success: false, message: 'Invalid JSON response', raw: trimmed });
        }

        return withMeta({ success: response.ok, message: trimmed || 'Unexpected response' });
    };

    const showToast = (msg, type = 'success') => {
        if (typeof window.showAlert === 'function') {
            window.showAlert(msg, type);
            return;
        }
        // Fallback: lightweight toast (avoid native alert)
        try {
            const div = document.createElement('div');
            div.className = 'toast ' + type;
            div.style.cssText = 'position:fixed;top:14px;left:14px;z-index:9999;max-width:420px;';
            div.innerHTML = `
                <div style="padding:12px 14px;border-radius:8px;background:#fff;border:1px solid rgba(0,0,0,0.12);box-shadow:0 10px 25px rgba(0,0,0,0.12);display:flex;gap:10px;align-items:center;">
                    <span style="font-size:18px;">${type === 'error' ? '⚠' : '✓'}</span>
                    <span>${String(msg)}</span>
                </div>
            `;
            document.body.appendChild(div);
            window.setTimeout(() => div.remove(), 4000);
        } catch (_e) {
            console.warn('Toast:', msg);
        }
    };

    const promptLoginIfNeeded = (messageOrData) => {
        const loginUrl = 'index.php?controller=auth&action=login';
        const status = (messageOrData && typeof messageOrData === 'object') ? messageOrData._http_status : null;
        const redirectedToLogin = (messageOrData && typeof messageOrData === 'object')
            ? (messageOrData._redirected_to_login === true || (messageOrData._redirected && /controller=auth&action=login/i.test(messageOrData._url || '')))
            : false;
        const loggedOut = (messageOrData && typeof messageOrData === 'object')
            ? (messageOrData.logged_in === false)
            : false;
        const msg = (messageOrData && typeof messageOrData === 'object')
            ? (messageOrData.message || '')
            : (messageOrData || '');
        const text = String(msg).toLowerCase();

        const authRequired =
            status === 401 ||
            status === 403 ||
            redirectedToLogin ||
            loggedOut ||
            text.includes('login') ||
            text.includes('log in') ||
            text.includes('sign in') ||
            text.includes('signin') ||
            text.includes('unauthorized');

        if (authRequired) {
            showToast('Please login to use wishlist.', 'error');
            // Small delay so user can see the toast before redirecting
            window.setTimeout(() => {
                window.location.href = loginUrl;
            }, 1200);
            return true;
        }
        return false;
    };

    const setWishlistState = (buttonEl, isActive) => {
        if (!buttonEl) return;
        const heartEl = buttonEl.querySelector('.wishlist-heart');
        if (isActive) {
            buttonEl.classList.add('active');
            if (heartEl) {
                heartEl.textContent = '♥';
            } else {
                buttonEl.innerHTML = '♥';
            }
            buttonEl.style.color = '#f44336';
        } else {
            buttonEl.classList.remove('active');
            if (heartEl) {
                heartEl.textContent = '♡';
            } else {
                buttonEl.innerHTML = '♡';
            }
            buttonEl.style.color = '';
        }
    };

    const ensureWishlistBadge = (btn) => {
        if (!btn) return;
        if (!btn.querySelector('.wishlist-heart')) {
            const heart = document.createElement('span');
            heart.className = 'wishlist-heart';
            heart.textContent = '♡';
            btn.appendChild(heart);
        }
        if (!btn.querySelector('.wishlist-count-badge')) {
            const pid = btn.dataset.productId || '';
            const badge = document.createElement('span');
            badge.className = 'wishlist-count-badge';
            badge.dataset.wishlistProductId = pid;
            badge.textContent = '—';
            btn.appendChild(badge);
        }
    };

    const paintWishlistButtons = () => {
        document.querySelectorAll('.wishlist-btn').forEach((btn) => {
            const pid = btn.dataset.productId;
            if (!pid) return;
            ensureWishlistBadge(btn);
            setWishlistState(btn, wishlistProductIds.has(String(pid)));
        });
    };

    const paintWishlistCounts = () => {
        document.querySelectorAll('.wishlist-btn').forEach((btn) => ensureWishlistBadge(btn));

        document.querySelectorAll('.wishlist-count-badge').forEach((el) => {
            const pid = el.dataset.wishlistProductId;
            if (!pid) return;
            const count = wishlistCounts.has(String(pid)) ? Number(wishlistCounts.get(String(pid))) : null;
            if (count === null || Number.isNaN(count)) {
                el.textContent = '—';
                return;
            }
            el.textContent = String(count);
        });
    };

    const collectWishlistCountProductIds = () => {
        const ids = new Set();
        document.querySelectorAll('.wishlist-btn').forEach((btn) => {
            const pid = btn.dataset.productId;
            if (pid) ids.add(String(pid));
        });
        return Array.from(ids);
    };

    const loadWishlistCountsForIds = (ids) => {
        const clean = Array.from(new Set((ids || []).map(String))).filter(Boolean);
        if (!clean.length) {
            wishlistCounts = new Map();
            paintWishlistCounts();
            return Promise.resolve();
        }

        return fetch('index.php?controller=wishlist&action=counts', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ product_ids: clean }),
        })
        .then(parseResponse)
        .then((data) => {
            if (data && data.success && data.counts && typeof data.counts === 'object') {
                clean.forEach((pid) => {
                    const val = Object.prototype.hasOwnProperty.call(data.counts, pid) ? data.counts[pid] : 0;
                    wishlistCounts.set(String(pid), Number(val) || 0);
                });
            } else {
                // Keep placeholders if endpoint fails
                clean.forEach((pid) => {
                    if (!wishlistCounts.has(String(pid))) wishlistCounts.set(String(pid), 0);
                });
            }
            paintWishlistCounts();
        })
        .catch((err) => {
            console.error('Wishlist counts error:', err);
        });
    };

    const refreshWishlistCounts = () => loadWishlistCountsForIds(collectWishlistCountProductIds());

    const loadWishlistProductIds = () => {
        return fetch('index.php?controller=wishlist&action=ids')
            .then(parseResponse)
            .then((data) => {
                wishlistProductIds = new Set();
                if (data && data.logged_in !== false && Array.isArray(data.product_ids)) {
                    wishlistProductIds = new Set((data.product_ids || []).map(String));
                }
                paintWishlistButtons();
                paintWishlistCounts();
            })
            .catch((err) => console.error('Wishlist ids error:', err));
    };

    const toggleWishlist = (productId, buttonElement) => {
        return fetch('index.php?controller=wishlist&action=toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + encodeURIComponent(productId)
        })
        .then(parseResponse)
        .then(data => {
            if (data.success) {
                const inWishlist = !!data.in_wishlist;
                setWishlistState(buttonElement, inWishlist);
                if (inWishlist) {
                    wishlistProductIds.add(String(productId));
                    showToast('Added to wishlist');
                } else {
                    wishlistProductIds.delete(String(productId));
                    showToast('Removed from wishlist');
                }
                // Refresh the global wishlist count for this product
                loadWishlistCountsForIds([productId]);
            } else if (!promptLoginIfNeeded(data)) {
                showToast(data.message || 'Failed to update wishlist', 'error');
            } else {
                // Logged out / unauthorized: ensure UI resets consistently
                wishlistProductIds = new Set();
                paintWishlistButtons();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (!promptLoginIfNeeded(error?.message)) {
                showToast('An error occurred. Please try again.', 'error');
            }
        });
    };

    const handleWishlistClick = (event) => {
        const btn = event.target && event.target.closest ? event.target.closest('.wishlist-btn') : null;
        if (!btn) {
            return;
        }
        const productId = btn.dataset.productId;
        if (productId) {
            toggleWishlist(productId, btn);
        }
    };

    const initWishlist = () => {
        if (!document.querySelector('.wishlist-btn')) {
            return; // Skip pages without wishlist buttons
        }

        document.addEventListener('click', handleWishlistClick);
        // Allow other scripts (e.g., product filters) to request a repaint after re-rendering cards.
        document.addEventListener('earthgrocer:wishlist:refresh', () => {
            paintWishlistButtons();
            refreshWishlistCounts();
        });
        loadWishlistProductIds().finally(() => {
            refreshWishlistCounts();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWishlist);
    } else {
        initWishlist();
    }
})();

// Product catalogue page (app/views/product.php) filtering & rendering
(() => {
    const productGrid = document.getElementById('productGrid');
    const resultCount = document.getElementById('resultCount');
    const searchInput = document.getElementById('searchInput');
    const categorySelect = document.getElementById('categorySelect');
    const newToggle = document.getElementById('newToggle');
    const sortSelect = document.getElementById('sortSelect');
    const columnsSelect = document.getElementById('columnsSelect');
    const clearBrandsBtn = document.getElementById('clearBrands');
    const clearPriceBtn = document.getElementById('clearPrice');
    const resetBtn = document.getElementById('resetFilters');
    const applyBtn = document.getElementById('applyFilters');
    const brandChecklist = document.getElementById('brandChecklist');
    const priceRangeSlider = document.getElementById('priceRangeSlider');
    const priceRangeMin = document.getElementById('priceRangeMin');
    const priceRangeMax = document.getElementById('priceRangeMax');
    const priceMinLabel = document.getElementById('priceMinLabel');
    const priceMaxLabel = document.getElementById('priceMaxLabel');

    // Guard: only run on the product catalogue page where these elements exist.
    if (!productGrid || !resultCount || !searchInput || !categorySelect || !newToggle || !sortSelect ||
        !columnsSelect || !clearBrandsBtn || !clearPriceBtn || !resetBtn || !applyBtn || !brandChecklist ||
        !priceRangeSlider ||
        !priceRangeMin || !priceRangeMax || !priceMinLabel || !priceMaxLabel) {
        return;
    }

    // Guard: require page-provided globals
    if (typeof PRODUCTS === 'undefined' || typeof BRANDS_BY_CAT === 'undefined' || typeof CATEGORY_DESC === 'undefined' ||
        typeof BRAND_MAP === 'undefined' || typeof INITIAL_SELECTED === 'undefined' || typeof ASSET_BASE === 'undefined') {
        console.warn('Product page globals not found; skipping product catalogue init.');
        return;
    }

    const resolveImageUrl = (url) => {
        if (!url) return `${ASSET_BASE}images/logo.png`;
        if (/^https?:\/\//i.test(url)) return url;
        const clean = String(url).replace(/^\/?public\//, '').replace(/^\/+/, '');
        return `${ASSET_BASE}${clean}`;
    };

    let selectedBrandsState = new Set((INITIAL_SELECTED.brands || []).map(String));

    const escapeHtml = (unsafe = '') => String(unsafe)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const getCurrentBrandSelection = () => Array
        .from(brandChecklist.querySelectorAll('input[type="checkbox"]:checked'))
        .map((checkbox) => checkbox.value);

    const buildDetailUrl = (id) => `index.php?controller=product&action=view&id=${encodeURIComponent(id)}`;

    const PRICE_DEFAULT_MIN = 0;
    const PRICE_DATA_MAX = Math.max(
        ...PRODUCTS.map((p) => Number(p.product_price) || 0),
        0
    );
    const PRICE_MAX_LIMIT = Math.max(
        Math.ceil(Math.max(PRICE_DATA_MAX, Number(INITIAL_SELECTED.price_max) || 0)),
        100
    );

    priceRangeMin.min = PRICE_DEFAULT_MIN;
    priceRangeMax.min = PRICE_DEFAULT_MIN;
    priceRangeMin.max = PRICE_MAX_LIMIT;
    priceRangeMax.max = PRICE_MAX_LIMIT;

    const updatePriceLabels = () => {
        priceMinLabel.textContent = Number(priceRangeMin.value).toFixed(2);
        priceMaxLabel.textContent = Number(priceRangeMax.value).toFixed(2);
    };

    const updateRangeFill = () => {
        const min = Number(priceRangeMin.min);
        const max = Number(priceRangeMax.max);
        const range = max - min || 1;
        const start = ((Number(priceRangeMin.value) - min) / range) * 100;
        const end = ((Number(priceRangeMax.value) - min) / range) * 100;
        // Drive the professional track fill via CSS vars on the wrapper (not input backgrounds).
        priceRangeSlider.style.setProperty('--range-start', `${start}%`);
        priceRangeSlider.style.setProperty('--range-end', `${end}%`);
    };

    const enforcePriceOrder = (changed) => {
        if (Number(priceRangeMin.value) > Number(priceRangeMax.value)) {
            if (changed === 'min') {
                priceRangeMax.value = priceRangeMin.value;
            } else {
                priceRangeMin.value = priceRangeMax.value;
            }
        }
    };

    const handlePriceInput = (changed) => {
        enforcePriceOrder(changed);
        updatePriceLabels();
        updateRangeFill();
        applyFilters();
    };

    function getCategoryDescendants(catId) {
        if (!catId) return [];
        return CATEGORY_DESC[catId] || [catId];
    }

    function getBrandsForCategory(catId) {
        if (!catId) {
            return Object.keys(BRAND_MAP);
        }
        const desc = getCategoryDescendants(catId);
        const set = new Set();
        desc.forEach((c) => {
            (BRANDS_BY_CAT[c] || []).forEach((b) => set.add(String(b)));
        });
        return Array.from(set);
    }

    function buildBrandChecklist(categoryId) {
        const availableBrands = getBrandsForCategory(categoryId);

        const selectedForRender = new Set(
            Array.from(selectedBrandsState).filter((id) => availableBrands.includes(String(id)))
        );

        brandChecklist.innerHTML = '';

        if (!availableBrands.length) {
            brandChecklist.innerHTML = '<p class="muted small">No brands for this category yet.</p>';
            return;
        }

        availableBrands
            .sort((a, b) => (BRAND_MAP[a] || '').localeCompare(BRAND_MAP[b] || ''))
            .forEach((brandId) => {
                const label = document.createElement('label');
                label.className = 'checkbox brand-item';

                const input = document.createElement('input');
                input.type = 'checkbox';
                input.value = brandId;
                if (selectedForRender.has(String(brandId))) {
                    input.checked = true;
                }

                const span = document.createElement('span');
                span.textContent = BRAND_MAP[brandId] || 'Brand';

                label.appendChild(input);
                label.appendChild(span);
                brandChecklist.appendChild(label);
            });
    }

    function sortProducts(list, sortKey) {
        const items = list.slice();
        switch (sortKey) {
            case 'price_low':
                return items.sort((a, b) => Number(a.product_price) - Number(b.product_price));
            case 'price_high':
                return items.sort((a, b) => Number(b.product_price) - Number(a.product_price));
            case 'name':
                return items.sort((a, b) => (a.product_name || '').localeCompare(b.product_name || ''));
            case 'newest':
            default:
                return items.sort((a, b) => Number(b.product_id) - Number(a.product_id));
        }
    }

    function renderProducts(items, columns) {
        productGrid.style.setProperty('--columns', columns || 4);

        if (!items.length) {
            productGrid.innerHTML = '<div class="empty-state"><p>No products match your filters.</p></div>';
            resultCount.textContent = '0 products found';
            return;
        }

        const cards = items.map((p) => {
            const detailUrl = buildDetailUrl(p.product_id);
            const promoBadge = String(p.promo_badge || '').trim();
            const originalPrice = Number(p.product_price || 0);
            const discountedPrice = Number((p.discounted_price !== undefined && p.discounted_price !== null) ? p.discounted_price : originalPrice);
            const hasDiscount = promoBadge !== '' && discountedPrice > 0 && discountedPrice < originalPrice;
            const hasNew = !!p.is_new_arrival && promoBadge === '';

            const badges = (promoBadge !== '' || hasNew)
                ? `<div class="badge-stack">
                        ${promoBadge !== '' ? `<span class="badge badge--discount">${escapeHtml(promoBadge)}</span>` : ''}
                        ${hasNew ? '<span class="badge">New</span>' : ''}
                   </div>`
                : '';

            const priceHtml = hasDiscount
                ? `<p class="product-card__price product-card__price--discount">
                        <span class="price-new">RM ${discountedPrice.toFixed(2)}</span>
                        <span class="price-old">RM ${originalPrice.toFixed(2)}</span>
                   </p>`
                : `<p class="product-card__price">RM ${originalPrice.toFixed(2)}</p>`;
            return `
            <article class="product-card" data-product-id="${escapeHtml(p.product_id)}">
                <div class="product-card__image">
                    ${badges}
                    <a class="product-card__link" href="${detailUrl}">
                        <img src="${resolveImageUrl(p.image_url)}"
                             alt="${escapeHtml(p.product_name || '')}"
                             onerror="this.src='${ASSET_BASE}images/logo.png'">
                    </a>
                </div>
                <div class="product-card__body">
                    <span class="product-card__brand">${escapeHtml(p.brand_name || 'Brand')}</span>
                    <h3 class="product-card__title">
                        <a class="product-card__link" href="${detailUrl}">
                            ${escapeHtml(p.product_name || '')}
                        </a>
                    </h3>
                    ${priceHtml}
                </div>
                <div class="product-card__actions">
                    <button type="button" class="add-to-cart-btn" data-product-id="${escapeHtml(p.product_id)}">Add to Cart</button>
                    <button type="button" class="wishlist-btn" data-product-id="${escapeHtml(p.product_id)}" aria-label="Add to wishlist">
                        <span class="wishlist-heart">♡</span>
                        <span class="wishlist-count-badge" data-wishlist-product-id="${escapeHtml(p.product_id)}">—</span>
                    </button>
                </div>
            </article>
        `;
        }).join('');

        productGrid.innerHTML = cards;
        resultCount.textContent = `${items.length} product${items.length === 1 ? '' : 's'} found`;

        // Repaint hearts for newly-rendered wishlist buttons
        document.dispatchEvent(new Event('earthgrocer:wishlist:refresh'));
    }

    function applyFilters() {
        const filters = {
            search: searchInput.value.trim().toLowerCase(),
            category: categorySelect.value,
            brands: getCurrentBrandSelection(),
            newOnly: newToggle.checked,
            sort: sortSelect.value,
            columns: Number(columnsSelect.value) || 4,
            priceMin: Number(priceRangeMin.value),
            priceMax: Number(priceRangeMax.value),
        };

        if (filters.priceMin !== null && filters.priceMax !== null && filters.priceMin > filters.priceMax) {
            [filters.priceMin, filters.priceMax] = [filters.priceMax, filters.priceMin];
        }

        selectedBrandsState = new Set(filters.brands);

        const filtered = PRODUCTS.filter((product) => {
            const productCat = String(product.product_category_id);
            const allowedCats = filters.category
                ? (CATEGORY_DESC[filters.category] || [filters.category])
                : null;
            const matchesCategory = allowedCats ? allowedCats.includes(productCat) : true;
            const matchesBrand = filters.brands.length
                ? filters.brands.includes(String(product.product_brand_id))
                : true;
            const matchesNew = filters.newOnly ? !!product.is_new_arrival : true;
            const haystack = `${product.product_name || ''} ${product.brand_name || ''}`.toLowerCase();
            const matchesSearch = filters.search ? haystack.includes(filters.search) : true;
            const priceValue = Number(product.product_price);
            const matchesMin = filters.priceMin !== null ? priceValue >= filters.priceMin : true;
            const matchesMax = filters.priceMax !== null ? priceValue <= filters.priceMax : true;

            return matchesCategory && matchesBrand && matchesNew && matchesSearch && matchesMin && matchesMax;
        });

        const sorted = sortProducts(filtered, filters.sort);
        renderProducts(sorted, filters.columns);
    }

    function resetFilters() {
        searchInput.value = '';
        categorySelect.value = '';
        newToggle.checked = false;
        sortSelect.value = 'newest';
        columnsSelect.value = INITIAL_SELECTED.columns || 4;
        selectedBrandsState = new Set();
        priceRangeMin.value = PRICE_DEFAULT_MIN;
        priceRangeMax.value = PRICE_MAX_LIMIT;
        updatePriceLabels();
        updateRangeFill();
        buildBrandChecklist('');
        renderProducts(sortProducts(PRODUCTS, 'newest'), columnsSelect.value);
        resultCount.textContent = `${PRODUCTS.length} product${PRODUCTS.length === 1 ? '' : 's'} found`;
    }

    function handleCategoryChange() {
        selectedBrandsState = new Set();
        buildBrandChecklist(categorySelect.value);
        applyFilters();
    }

    // Event wiring
    categorySelect.addEventListener('change', handleCategoryChange);
    sortSelect.addEventListener('change', applyFilters);
    columnsSelect.addEventListener('change', applyFilters);
    newToggle.addEventListener('change', applyFilters);
    priceRangeMin.addEventListener('input', () => handlePriceInput('min'));
    priceRangeMax.addEventListener('input', () => handlePriceInput('max'));
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchInput._debounce);
        searchInput._debounce = window.setTimeout(applyFilters, 200);
    });
    applyBtn.addEventListener('click', applyFilters);
    resetBtn.addEventListener('click', resetFilters);
    clearBrandsBtn.addEventListener('click', () => {
        selectedBrandsState = new Set();
        Array.from(brandChecklist.querySelectorAll('input[type="checkbox"]')).forEach((cb) => { cb.checked = false; });
        applyFilters();
    });
    clearPriceBtn.addEventListener('click', () => {
        priceRangeMin.value = PRICE_DEFAULT_MIN;
        priceRangeMax.value = PRICE_MAX_LIMIT;
        updatePriceLabels();
        updateRangeFill();
        applyFilters();
    });
    brandChecklist.addEventListener('change', (event) => {
        if (event.target.matches('input[type="checkbox"]')) {
            selectedBrandsState = new Set(getCurrentBrandSelection());
            applyFilters();
        }
    });

    // Initial render
    (function init() {
        const initialCategory = INITIAL_SELECTED.category || '';
        categorySelect.value = initialCategory;
        sortSelect.value = INITIAL_SELECTED.sort || 'newest';
        columnsSelect.value = INITIAL_SELECTED.columns || 4;
        newToggle.checked = !!INITIAL_SELECTED.new;
        searchInput.value = INITIAL_SELECTED.search || '';
        const initialMin = Number.isFinite(Number(INITIAL_SELECTED.price_min))
            ? Number(INITIAL_SELECTED.price_min)
            : PRICE_DEFAULT_MIN;
        const initialMax = Number.isFinite(Number(INITIAL_SELECTED.price_max))
            ? Number(INITIAL_SELECTED.price_max)
            : PRICE_MAX_LIMIT;
        priceRangeMin.value = Math.max(PRICE_DEFAULT_MIN, Math.min(initialMin, PRICE_MAX_LIMIT));
        priceRangeMax.value = Math.max(Number(priceRangeMin.value), Math.min(initialMax, PRICE_MAX_LIMIT));
        updatePriceLabels();
        updateRangeFill();
        buildBrandChecklist(initialCategory);
        applyFilters();
    })();
})();