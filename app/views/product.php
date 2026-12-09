<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | Earth Grocer</title>
    <link rel="stylesheet" href="public/css/product.css">
</head>

<body>
    <?php include __DIR__ . '/header.php'; ?>
    <?php
        // Ensure asset paths consistently include the public directory
        $assetBase = '/earth_grocer/public/';
        $resolveImage = function ($imgUrl) use ($assetBase) {
            if (empty($imgUrl)) {
                return $assetBase . 'images/logo.png';
            }
            if (preg_match('#^https?://#i', $imgUrl)) {
                return $imgUrl;
            }
            $cleanPath = ltrim($imgUrl, '/');
            $cleanPath = preg_replace('#^public/#', '', $cleanPath);
            return rtrim($assetBase, '/') . '/' . $cleanPath;
        };
    ?>

    <main class="product-page">
        <aside class="filter-panel">
            <div class="filter-card filter-card__title">
                <p class="eyebrow">Filters</p>
                <h2>Find your groceries</h2>
                <p class="muted">Search, pick a category, then refine brands.</p>
            </div>

            <div class="filter-card">
                <label for="searchInput">Search</label>
                <div class="input-wrap">
                    <input type="text" id="searchInput" placeholder="Search by name or brand"
                        value="<?= htmlspecialchars($selected['search'] ?? '') ?>">
                </div>
            </div>

            <div class="filter-card">
                <label for="categorySelect">Category</label>
                <select id="categorySelect">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['category_id']) ?>"
                            <?= ((string)($selected['category'] ?? '') === (string)$cat['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-card">
                <div class="filter-card__header">
                    <span>Brands</span>
                    <button type="button" class="link-btn" id="clearBrands">Clear</button>
                </div>
                <div id="brandChecklist" class="brand-checklist"></div>
            </div>

            <div class="filter-card">
                <div class="filter-card__header">
                    <span>Price range (RM)</span>
                    <button type="button" class="link-btn" id="clearPrice">Clear</button>
                </div>
                <div class="price-range">
                    <div class="price-range__values">
                        <span>RM <strong id="priceMinLabel">0.00</strong> — RM <strong id="priceMaxLabel">0.00</strong></span>
                    </div>
                    <div class="range-slider" id="priceRangeSlider">
                        <input type="range" id="priceRangeMin" min="0" max="1000" step="1">
                        <input type="range" id="priceRangeMax" min="0" max="1000" step="1">
                    </div>
                </div>
            </div>

            <div class="filter-card filter-card__inline">
                <label class="checkbox">
                    <input type="checkbox" id="newToggle" <?= !empty($selected['new']) ? 'checked' : '' ?>>
                    <span>New arrivals only</span>
                </label>
            </div>

            <div class="filter-actions">
                <button type="button" class="btn-secondary" id="resetFilters">Reset</button>
                <button type="button" class="btn-primary" id="applyFilters">Apply</button>
            </div>
        </aside>

        <section class="product-content">
            <div class="toolbar">
                <div>
                    <p class="eyebrow">Earth Grocer catalogue</p>
                    <h1>Products</h1>
                    <p class="muted" id="resultCount"></p>
                </div>
                <div class="toolbar-controls">
                    <label class="control">
                        <span>Items per row</span>
                        <select id="columnsSelect">
                            <?php for ($i = 2; $i <= 6; $i++): ?>
                                <option value="<?= $i ?>" <?= ((int)($selected['columns'] ?? 4) === $i) ? 'selected' : '' ?>>
                                    <?= $i ?> / row
                                </option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label class="control">
                        <span>Sort by</span>
                        <select id="sortSelect">
                            <?php
                            $sortOptions = [
                                'newest' => 'Newest',
                                'price_low' => 'Price: Low to High',
                                'price_high' => 'Price: High to Low',
                                'name' => 'Name A-Z',
                            ];
                            foreach ($sortOptions as $value => $label):
                                ?>
                                <option value="<?= $value ?>" <?= (($selected['sort'] ?? 'newest') === $value) ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </div>

            <div id="productGrid" class="product-grid" style="--columns: <?= (int)($selected['columns'] ?? 4) ?>">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                        <?php $detailUrl = "index.php?controller=product&action=view&id=" . urlencode($product['product_id']); ?>
                        <article class="product-card" data-product-id="<?= $product['product_id'] ?>">
                            <div class="product-card__image">
                                <?php $promoBadge = (string)($product['promo_badge'] ?? ''); ?>
                                <?php if ($promoBadge !== '' || (!empty($product['is_new_arrival']) && $promoBadge === '')): ?>
                                    <div class="badge-stack">
                                        <?php if ($promoBadge !== ''): ?>
                                            <span class="badge badge--discount"><?= htmlspecialchars($promoBadge) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($product['is_new_arrival']) && $promoBadge === ''): ?>
                                            <span class="badge">New</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php
                                    $imgUrl = is_array($product['image_url']) ? ($product['image_url'] ?? '') : ($product['image_url'] ?? '');
                                    $src = $resolveImage($imgUrl);
                                ?>

                                <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                    <img src="<?= htmlspecialchars($src) ?>"
                                        alt="<?= htmlspecialchars($product['product_name']) ?>"
                                        onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                                </a>
                            </div>
                            <div class="product-card__body">
                                <span class="product-card__brand"><?= htmlspecialchars($product['brand_name'] ?? '') ?></span>
                                <h3 class="product-card__title">
                                    <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                        <?= htmlspecialchars($product['product_name']) ?>
                                    </a>
                                </h3>
                                <?php
                                    $originalPrice = (float)($product['product_price'] ?? 0);
                                    $discountedPrice = (float)($product['discounted_price'] ?? $originalPrice);
                                ?>
                                <?php if ($promoBadge !== '' && $discountedPrice < $originalPrice): ?>
                                    <p class="product-card__price product-card__price--discount">
                                        <span class="price-new">RM <?= number_format($discountedPrice, 2) ?></span>
                                        <span class="price-old">RM <?= number_format($originalPrice, 2) ?></span>
                                    </p>
                                <?php else: ?>
                                    <p class="product-card__price">RM <?= number_format($originalPrice, 2) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="product-card__actions">
                                <button type="button" class="add-to-cart-btn" data-product-id="<?= htmlspecialchars($product['product_id']) ?>">Add to Cart</button>
                                <button type="button" class="wishlist-btn" data-product-id="<?= htmlspecialchars($product['product_id']) ?>" aria-label="Add to wishlist">
                                    <span class="wishlist-heart">♡</span>
                                    <span class="wishlist-count-badge" data-wishlist-product-id="<?= htmlspecialchars($product['product_id']) ?>">—</span>
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No products found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>

    <script>
        const PRODUCTS = <?= json_encode(array_values($products ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const BRANDS_BY_CAT = <?= json_encode($brandsByCategory ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const CATEGORY_DESC = <?= json_encode($categoryDescendants ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const BRAND_MAP = <?= json_encode($brandMap ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const INITIAL_SELECTED = <?= json_encode($selected ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        const ASSET_BASE = <?= json_encode($assetBase, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    </script>
    <script src="public/js/product.js"></script>
    <script src="public/js/addToCart.js"></script>
</body>

</html>
