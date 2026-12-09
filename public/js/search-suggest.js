(() => {
    const form = document.querySelector('.search-form');
    const input = form ? form.querySelector('.search-input') : null;
    const dropdown = form ? form.querySelector('.search-dropdown') : null;
    if (!form || !input || !dropdown) return;

    const limit = 4;
    let controller = null;
    let hideTimer = null;

    function clearDropdown() {
        dropdown.innerHTML = '';
        dropdown.style.display = 'none';
    }

    function showDropdown(html) {
        dropdown.innerHTML = html;
        dropdown.style.display = 'block';
    }

    function buildItem(item) {
        const detailUrl = `index.php?controller=product&action=view&id=${encodeURIComponent(item.id)}`;
        const price = Number(item.price || 0).toFixed(2);
        const brand = item.brand ? `<span class="ss-brand">${escapeHtml(item.brand)}</span>` : '';
        const img = item.image_url ? escapeHtml(item.image_url) : 'public/images/logo.png';
        return `
            <a class="ss-item" href="${detailUrl}">
                <img src="${img}" alt="${escapeHtml(item.name)}" onerror="this.src='public/images/logo.png'">
                <div class="ss-meta">
                    <div class="ss-name">${escapeHtml(item.name)}</div>
                    <div class="ss-sub">${brand}<span class="ss-price">RM ${price}</span></div>
                </div>
            </a>
        `;
    }

    function escapeHtml(str = '') {
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function fetchSuggestions(term) {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();
        const url = `index.php?controller=product&action=search_suggest&q=${encodeURIComponent(term)}&limit=${limit}`;
        const res = await fetch(url, { signal: controller.signal });
        if (!res.ok) throw new Error('Network error');
        return res.json();
    }

    function render(data, term) {
        const items = data.items || [];
        const total = data.total || 0;

        if (!items.length) {
            showDropdown('<div class="ss-empty">No matches</div>');
            return;
        }

        const listHtml = items.map(buildItem).join('');
        const more = total > limit
            ? `<a class="ss-more" href="index.php?controller=product&action=shop&search=${encodeURIComponent(term)}">
                    See all results (${total})
               </a>`
            : '';
        showDropdown(listHtml + more);
    }

    let debounceId = null;
    input.addEventListener('input', () => {
        const term = input.value.trim();
        if (debounceId) clearTimeout(debounceId);

        if (term.length < 2) {
            clearDropdown();
            return;
        }

        debounceId = setTimeout(async () => {
            try {
                const data = await fetchSuggestions(term);
                render(data, term);
            } catch (e) {
                if (e.name !== 'AbortError') {
                    clearDropdown();
                }
            }
        }, 200);
    });

    input.addEventListener('focus', () => {
        if (dropdown.innerHTML.trim()) {
            dropdown.style.display = 'block';
        }
    });

    input.addEventListener('blur', () => {
        hideTimer = setTimeout(clearDropdown, 150);
    });

    dropdown.addEventListener('mousedown', () => {
        if (hideTimer) clearTimeout(hideTimer);
    });

    // Submit form on Enter to go to full search page
    form.addEventListener('submit', (e) => {
        if (!input.value.trim()) {
            e.preventDefault();
        }
    });
})();

