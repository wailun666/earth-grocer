<?php require_once __DIR__ . '/../helpers/HtmlHelper.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="public/css/home.css">
    <link rel="stylesheet" href="public/css/product.css">
</head>

<body>
    <?php include __DIR__ . '/header.php' ?>
    <?php flash_alert() ?>
    <?php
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

    <div class="home-page-wrapper">
        <!-- promotion slideshow -->
        <div class="section-card">
            <div class="slideshow-container">
                <div class="slides-wrapper">
                    <?php foreach ($promotion as $p): ?>
                        <div class="slides">
                            <img src="<?= 'public/images/banner/' . $p['banner'] ?>" alt="<?= $p['description'] ?>">
                        </div>
                    <?php endforeach; ?>
                </div>

                <a class="prev" onclick="plusSlides(-1)">&#10094;</a>
                <a class="next" onclick="plusSlides(1)">&#10095;</a>
            </div>

            <div class="dots-wrapper">
                <?php
                $count = 0;
                foreach ($promotion as $p):
                ?>
                    <span class="dot" onclick="currentSlide(<?= ++$count ?>)"></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Top Selling (layout only; data ordering handled elsewhere) -->
        <div class="section-card">
            <?php $topSelling = $topSelling ?? []; ?>
            <?php if (!empty($topSelling)): ?>
                <div class="product-pager" data-page-size="5">
                    <div class="section-header-row">
                        <h2>Top Selling</h2>
                        <div class="section-header-actions">
                            <div class="product-pager__controls" aria-label="Top Selling navigation">
                                <button type="button" class="product-pager__btn product-pager__prev" aria-label="Previous products">&#10094;</button>
                                <button type="button" class="product-pager__btn product-pager__next" aria-label="Next products">&#10095;</button>
                            </div>
                        </div>
                    </div>

                    <div class="product-grid" style="--columns: 5;">
                        <?php foreach ($topSelling as $prod): ?>
                            <?php $detailUrl = "index.php?controller=product&action=view&id=" . urlencode($prod['product_id']); ?>
                            <?php $img = $resolveImage($prod['image_url'] ?? ''); ?>
                            <?php $promoBadge = (string)($prod['promo_badge'] ?? ''); ?>
                            <?php $originalPrice = (float)($prod['product_price'] ?? 0); ?>
                            <?php $discountedPrice = (float)($prod['discounted_price'] ?? $originalPrice); ?>
                            <article class="product-card" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>">
                                <div class="product-card__image">
                                    <?php if ($promoBadge !== ''): ?>
                                        <span class="badge badge--discount"><?= htmlspecialchars($promoBadge) ?></span>
                                    <?php endif; ?>
                                    <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                        <img src="<?= htmlspecialchars($img) ?>"
                                             alt="<?= htmlspecialchars($prod['product_name']) ?>"
                                             onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                                    </a>
                                </div>

                                <div class="product-card__body">
                                    <span class="product-card__brand"><?= htmlspecialchars($prod['brand_name'] ?? 'Brand') ?></span>
                                    <h3 class="product-card__title">
                                        <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                            <?= htmlspecialchars($prod['product_name']) ?>
                                        </a>
                                    </h3>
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
                                    <button type="button" class="add-to-cart-btn" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>">Add to Cart</button>
                                    <button type="button" class="wishlist-btn" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>" aria-label="Add to wishlist">
                                        <span class="wishlist-heart">♡</span>
                                        <span class="wishlist-count-badge" data-wishlist-product-id="<?= htmlspecialchars($prod['product_id']) ?>">—</span>
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="muted">No products available.</p>
            <?php endif; ?>
        </div>

        <!-- New Arrivals (layout only) -->
        <div class="section-card">
            <?php $newArrivals = $newArrivals ?? []; ?>
            <?php if (!empty($newArrivals)): ?>
                <div class="product-pager" data-page-size="5">
                    <div class="section-header-row">
                        <h2>New Arrivals</h2>
                        <div class="section-header-actions">
                            <a class="home-link-top" href="index.php?controller=product&action=shop&sort=newest">Browse all</a>
                            <div class="product-pager__controls" aria-label="New Arrivals navigation">
                                <button type="button" class="product-pager__btn product-pager__prev" aria-label="Previous products">&#10094;</button>
                                <button type="button" class="product-pager__btn product-pager__next" aria-label="Next products">&#10095;</button>
                            </div>
                        </div>
                    </div>

                    <div class="product-grid" style="--columns: 5;">
                        <?php foreach ($newArrivals as $prod): ?>
                            <?php $detailUrl = "index.php?controller=product&action=view&id=" . urlencode($prod['product_id']); ?>
                            <?php $img = $resolveImage($prod['image_url'] ?? ''); ?>
                            <?php $promoBadge = (string)($prod['promo_badge'] ?? ''); ?>
                            <?php $originalPrice = (float)($prod['product_price'] ?? 0); ?>
                            <?php $discountedPrice = (float)($prod['discounted_price'] ?? $originalPrice); ?>
                            <article class="product-card" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>">
                                <div class="product-card__image">
                                    <?php if ($promoBadge !== ''): ?>
                                        <span class="badge badge--discount"><?= htmlspecialchars($promoBadge) ?></span>
                                    <?php endif; ?>
                                    <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                        <img src="<?= htmlspecialchars($img) ?>"
                                             alt="<?= htmlspecialchars($prod['product_name']) ?>"
                                             onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                                    </a>
                                </div>
                                <div class="product-card__body">
                                    <span class="product-card__brand"><?= htmlspecialchars($prod['brand_name'] ?? 'Brand') ?></span>
                                    <h3 class="product-card__title">
                                        <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                            <?= htmlspecialchars($prod['product_name']) ?>
                                        </a>
                                    </h3>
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
                                    <button type="button" class="add-to-cart-btn" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>">Add to Cart</button>
                                    <button type="button" class="wishlist-btn" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>" aria-label="Add to wishlist">
                                        <span class="wishlist-heart">♡</span>
                                        <span class="wishlist-count-badge" data-wishlist-product-id="<?= htmlspecialchars($prod['product_id']) ?>">—</span>
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="muted">No products available.</p>
            <?php endif; ?>
        </div>

        <!-- Discover Products -->
        <div class="section-card">
            <?php $discountItems = $discountProducts ?? []; ?>
            <?php if (!empty($discountItems)): ?>
                <div class="product-pager" data-page-size="5">
                    <div class="section-header-row">
                        <h2>Discount Items</h2>
                        <div class="section-header-actions">
                            <a class="home-link-top" href="index.php?controller=product&action=shop">Browse all</a>
                            <div class="product-pager__controls" aria-label="Discover Products navigation">
                                <button type="button" class="product-pager__btn product-pager__prev" aria-label="Previous products">&#10094;</button>
                                <button type="button" class="product-pager__btn product-pager__next" aria-label="Next products">&#10095;</button>
                            </div>
                        </div>
                    </div>

                    <div class="product-grid" style="--columns: 5;">
                        <?php foreach ($discountItems as $prod): ?>
                            <?php $detailUrl = "index.php?controller=product&action=view&id=" . urlencode($prod['product_id']); ?>
                            <?php $img = $resolveImage($prod['image_url'] ?? ''); ?>
                            <?php $promoBadge = (string)($prod['promo_badge'] ?? ''); ?>
                            <?php $originalPrice = (float)($prod['product_price'] ?? 0); ?>
                            <?php $discountedPrice = (float)($prod['discounted_price'] ?? $originalPrice); ?>
                            <article class="product-card" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>">
                                <div class="product-card__image">
                                    <?php if ($promoBadge !== ''): ?>
                                        <span class="badge badge--discount"><?= htmlspecialchars($promoBadge) ?></span>
                                    <?php endif; ?>
                                    <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                        <img src="<?= htmlspecialchars($img) ?>"
                                             alt="<?= htmlspecialchars($prod['product_name']) ?>"
                                             onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                                    </a>
                                </div>
                                <div class="product-card__body">
                                    <span class="product-card__brand"><?= htmlspecialchars($prod['brand_name'] ?? 'Brand') ?></span>
                                    <h3 class="product-card__title">
                                        <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                            <?= htmlspecialchars($prod['product_name']) ?>
                                        </a>
                                    </h3>
                                    <p class="product-card__price product-card__price--discount">
                                        <span class="price-new">RM <?= number_format($discountedPrice, 2) ?></span>
                                        <span class="price-old">RM <?= number_format($originalPrice, 2) ?></span>
                                    </p>
                                </div>
                                <div class="product-card__actions">
                                    <button type="button" class="add-to-cart-btn" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>">Add to Cart</button>
                                    <button type="button" class="wishlist-btn" data-product-id="<?= htmlspecialchars($prod['product_id']) ?>" aria-label="Add to wishlist">
                                        <span class="wishlist-heart">♡</span>
                                        <span class="wishlist-count-badge" data-wishlist-product-id="<?= htmlspecialchars($prod['product_id']) ?>">—</span>
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="muted">No discount items available.</p>
            <?php endif; ?>
        </div>
    </div>

    <script src="public/js/addToCart.js"></script>

    <script src="public/js/product.js"></script>
    <script>
        // promotion banner slideshow
        let slideIndex = 0;
        const slidesWrapper = document.querySelector('.slides-wrapper');
        const slides = document.querySelectorAll('.slides');
        const dots = document.querySelectorAll('.dot');
        let slideInterval;

        function showSlides(n) {
            if (!slidesWrapper || !slides || slides.length === 0) return;
            slideIndex = (n + slides.length) % slides.length;

            slidesWrapper.style.transform = `translateX(-${slideIndex * 100}%)`;

            if (dots && dots.length > 0) {
                dots.forEach(dot => dot.classList.remove('active'));
                if (dots[slideIndex]) dots[slideIndex].classList.add('active');
            }

            clearInterval(slideInterval);
            slideInterval = setInterval(() => plusSlides(1), 5000);
        }

        function plusSlides(n) {
            showSlides(slideIndex + n);
        }

        function currentSlide(n) {
            showSlides(n - 1);
        }

        showSlides(slideIndex);


        // product pager: show 5 items per section, next/prev if more than 5
        function initProductPagers() {
            const pagers = document.querySelectorAll('.product-pager');
            if (!pagers || pagers.length === 0) return;

            pagers.forEach((pagerEl) => {
                const pageSize = parseInt(pagerEl.dataset.pageSize || '5', 10) || 5;
                const cards = Array.from(pagerEl.querySelectorAll('.product-card'));
                const prevBtn = pagerEl.querySelector('.product-pager__prev');
                const nextBtn = pagerEl.querySelector('.product-pager__next');

                if (!prevBtn || !nextBtn) return;

                const totalPages = Math.ceil(cards.length / pageSize);
                let page = 0;

                const render = () => {
                    const start = page * pageSize;
                    const end = start + pageSize;

                    cards.forEach((card, idx) => {
                        card.style.display = (idx >= start && idx < end) ? '' : 'none';
                    });

                    const showControls = totalPages > 1;
                    prevBtn.style.display = showControls ? '' : 'none';
                    nextBtn.style.display = showControls ? '' : 'none';

                    prevBtn.disabled = page <= 0;
                    nextBtn.disabled = page >= totalPages - 1;
                };

                prevBtn.addEventListener('click', () => {
                    if (page > 0) {
                        page -= 1;
                        render();
                    }
                });

                nextBtn.addEventListener('click', () => {
                    if (page < totalPages - 1) {
                        page += 1;
                        render();
                    }
                });

                render();
            });
        }

        initProductPagers();
    </script>
    <?php include __DIR__ . '/footer.php' ?>
</body>

