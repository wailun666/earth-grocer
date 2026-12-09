<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details | Earth Grocer</title>
    <link rel="stylesheet" href="public/css/product.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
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

    $galleryImages = array_map($resolveImage, $images ?? []);
    if (empty($galleryImages)) {
        $galleryImages[] = $assetBase . 'images/logo.png';
    }

    $stockStatus = $product['stock_status'] ?? 'in_stock';
    $stockLabels = [
        'in_stock' => 'In stock',
        'low_stock' => 'Low stock',
        'out_of_stock' => 'Out of stock',
    ];
    $stockLabel = $stockLabels[$stockStatus] ?? ucfirst(str_replace('_', ' ', $stockStatus));
    $stockClass = match ($stockStatus) {
        'out_of_stock' => 'status-out',
        'low_stock' => 'status-low',
        default => 'status-in'
    };

    $relatedProducts = $related ?? [];
    $categoryName = $categoryName ?? '';
?>

<main class="product-detail-page">
    <div class="product-detail-header">
        <a class="back-link" href="index.php?controller=product&action=shop">← Back to products</a>
    </div>

    <div class="product-detail-layout">
        <section class="product-gallery">
            <div class="main-image-frame">
                <img id="mainImage"
                     src="<?= htmlspecialchars($galleryImages[0]) ?>"
                     alt="<?= htmlspecialchars($product['product_name'] ?? 'Product image') ?>"
                     onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
            </div>
            <div class="thumbnail-row">
                <?php foreach ($galleryImages as $index => $img): ?>
                    <button type="button"
                        class="thumbnail <?= $index === 0 ? 'is-active' : '' ?>"
                        data-index="<?= (int)$index ?>">
                        <img src="<?= htmlspecialchars($img) ?>"
                             alt="Preview <?= $index + 1 ?>"
                             onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="product-info">
            <?php
                $brandId = (string)($product['product_brand_id'] ?? '');
                $brandName = $product['brand_name'] ?? 'Brand';
                $brandUrl = $brandId !== ''
                    ? 'index.php?controller=product&action=shop&brand[]=' . urlencode($brandId)
                    : '#';
            ?>
            <a class="product-card__brand"
               href="<?= htmlspecialchars($brandUrl) ?>">
                <?= htmlspecialchars($brandName) ?>
            </a>
            <h1 class="product-detail__title"><?= htmlspecialchars($product['product_name'] ?? '') ?></h1>
            <p class="product-detail__description">
                <?= nl2br(htmlspecialchars($product['product_description'] ?? 'No description available yet.')) ?>
            </p>

            <div class="product-detail__meta">
                <span class="status-badge <?= $stockClass ?>"><?= htmlspecialchars($stockLabel) ?></span>
                <?php
                    $catId = (string)($product['product_category_id'] ?? '');
                    $catName = $categoryName ?? '';
                    $catUrl = $catId !== ''
                        ? 'index.php?controller=product&action=shop&category=' . urlencode($catId)
                        : '#';
                ?>
                <?php if (!empty($catName)): ?>
                    <a class="meta-pill" href="<?= htmlspecialchars($catUrl) ?>">Category: <?= htmlspecialchars($catName) ?></a>
                <?php endif; ?>
            </div>

            <?php
                $promoBadge = (string)($product['promo_badge'] ?? '');
                $originalPrice = (float)($product['product_price'] ?? 0);
                $discountedPrice = (float)($product['discounted_price'] ?? $originalPrice);
            ?>
            <?php if ($promoBadge !== '' && $discountedPrice < $originalPrice): ?>
                <p class="product-detail__price product-detail__price--discount">
                    <span class="price-new">RM <?= number_format($discountedPrice, 2) ?></span>
                    <span class="price-old">RM <?= number_format($originalPrice, 2) ?></span>
                </p>
            <?php else: ?>
                <p class="product-detail__price">RM <?= number_format($originalPrice, 2) ?></p>
            <?php endif; ?>

            <div class="product-detail__controls">
                <label for="quantityInput">Quantity</label>
                <div class="quantity-control">
                    <button type="button" class="quantity-btn" data-step="-1" aria-label="Decrease quantity">−</button>
                    <input id="quantityInput" type="number" min="1" value="1">
                    <button type="button" class="quantity-btn" data-step="1" aria-label="Increase quantity">+</button>
                </div>
            </div>

            <div class="product-detail__actions">
                <button
                    type="button"
                    class="add-to-cart-btn"
                    data-product-id="<?= htmlspecialchars($product['product_id'] ?? '') ?>"
                    data-quantity-input="quantityInput"
                >Add to Cart</button>
                <button type="button" class="wishlist-btn" data-product-id="<?= htmlspecialchars($product['product_id'] ?? '') ?>" aria-label="Add to wishlist">
                    <span class="wishlist-heart">♡</span>
                    <span class="wishlist-count-badge" data-wishlist-product-id="<?= htmlspecialchars($product['product_id'] ?? '') ?>">—</span>
                </button>
            </div>
        </section>
    </div>

    <div class="product_review">
        <div class="reviews-container">
            <h2 class="reviews-title">Customer Reviews</h2>
            <?php if (!empty($reviews)): ?>
                <div class="review-summary">
                    <div class="summary-box">
                        <span class="average-score"><?= number_format($averageRating, 1) ?></span>
                        <div class="summary-stars">
                            <?php 
                            $fullStars = floor($averageRating);
                            $hasHalfStar = ($averageRating - $fullStars) >= 0.5;
                            echo str_repeat('★', $fullStars);
                            if ($hasHalfStar) echo '⯪';
                            echo str_repeat('☆', 5 - ceil($averageRating));
                            ?>
                        </div>
                        <p class="total-count">Based on <?= $totalReviews ?> reviews</p>
                    </div>
                </div>
            <?php foreach ($reviews as $review): ?>

            <div class="review-item">
                <div class="review-header">
                    <div class="review-meta">
                        <span class="reviewer-name">
                        <?php 
                        $isOwnReview = (isset($_SESSION['member_id']) && $review->member_id == $_SESSION['member_id']);
        
                        if ($isOwnReview): ?>
                            <span class="user-own-icon">&#128100;</span>
                        <?php endif; ?>
                        <?php
                            if ($review->is_anonymous) {
                                $name = htmlspecialchars($review->username ?? 'Guest');
                                echo mb_substr($name, 0, 2) . 'xxxx'; 
                            } else {
                                echo htmlspecialchars($review->username ?? 'Guest');
                            }
                            ?>
                        </span>
                        <span class="review-date">
                            Reviewed on <?= date('d M Y', strtotime($review->updated_at)) ?>
                        </span>
                    </div>

                    <div class="review-rating">
                        <span class="stars"><?= str_repeat('★', (int)$review->rating_score) . str_repeat('☆', 5 - (int)$review->rating_score) ?></span>
                    </div>

                </div>

                <div class="review-content">
                    <p><?= nl2br(htmlspecialchars($review->review_text)) ?></p>
                </div>

                <?php if (!empty($review->admin_reply)): ?>
                    <div class="admin-reply">
                        <strong>Reply By Earth Grocer:</strong> <?= htmlspecialchars($review->admin_reply) ?>
                    </div>
                <?php endif; ?>
            </div>

                <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-reviews">No reviews for this product yet. Be the first to review!</p>
                <?php endif; ?>
        </div>
    </div>

    <section class="related-section">
        <div class="section-header-row">
            <h2>You might want this</h2>
        </div>
        <?php if (!empty($relatedProducts)): ?>
            <div class="product-grid related-grid">
                <?php foreach ($relatedProducts as $rel): ?>
                    <?php $detailUrl = "index.php?controller=product&action=view&id=" . urlencode($rel['product_id']); ?>
                    <article class="product-card">
                        <div class="product-card__image">
                            <?php $promoBadge = (string)($rel['promo_badge'] ?? ''); ?>
                            <?php if ($promoBadge !== ''): ?>
                                <div class="badge-stack">
                                    <span class="badge badge--discount"><?= htmlspecialchars($promoBadge) ?></span>
                                </div>
                            <?php endif; ?>
                            <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                <img src="<?= htmlspecialchars($resolveImage($rel['image_url'] ?? null)) ?>"
                                     alt="<?= htmlspecialchars($rel['product_name'] ?? '') ?>"
                                     onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                            </a>
                        </div>
                        <div class="product-card__body">
                            <span class="product-card__brand"><?= htmlspecialchars($rel['brand_name'] ?? 'Brand') ?></span>
                            <h3 class="product-card__title">
                                <a class="product-card__link" href="<?= htmlspecialchars($detailUrl) ?>">
                                    <?= htmlspecialchars($rel['product_name'] ?? '') ?>
                                </a>
                            </h3>
                            <?php
                                $originalPrice = (float)($rel['product_price'] ?? 0);
                                $discountedPrice = (float)($rel['discounted_price'] ?? $originalPrice);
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
                            <button type="button" class="add-to-cart-btn" data-product-id="<?= htmlspecialchars($rel['product_id'] ?? '') ?>">Add to Cart</button>
                            <button type="button" class="wishlist-btn" data-product-id="<?= htmlspecialchars($rel['product_id'] ?? '') ?>" aria-label="Add to wishlist">
                                <span class="wishlist-heart">♡</span>
                                <span class="wishlist-count-badge" data-wishlist-product-id="<?= htmlspecialchars($rel['product_id'] ?? '') ?>">—</span>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">No related products yet.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script>
    const ASSET_BASE = <?= json_encode($assetBase, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const GALLERY_IMAGES = <?= json_encode($galleryImages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    (function setupGallery() {
        const mainImage = document.getElementById('mainImage');
        const thumbnails = Array.from(document.querySelectorAll('.thumbnail'));
        let index = 0;

        const setActive = (nextIndex) => {
            if (!GALLERY_IMAGES.length) {
                return;
            }
            index = (nextIndex + GALLERY_IMAGES.length) % GALLERY_IMAGES.length;
            mainImage.src = GALLERY_IMAGES[index];
            thumbnails.forEach((thumb) => {
                thumb.classList.toggle('is-active', Number(thumb.dataset.index) === index);
            });
        };

        const nextSlide = () => setActive(index + 1);
        let timer = GALLERY_IMAGES.length > 1 ? setInterval(nextSlide, 4000) : null;

        thumbnails.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                if (timer) {
                    clearInterval(timer);
                }
                setActive(Number(thumb.dataset.index));
                if (GALLERY_IMAGES.length > 1) {
                    timer = setInterval(nextSlide, 4000);
                }
            });
        });
    })();

    (function setupQuantity() {
        const input = document.getElementById('quantityInput');
        const buttons = document.querySelectorAll('.quantity-btn');

        const clamp = (value) => Math.max(1, value);

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const step = Number(btn.dataset.step) || 1;
                const next = clamp(Number(input.value || 1) + step);
                input.value = next;
            });
        });

        input.addEventListener('change', () => {
            input.value = clamp(Number(input.value || 1));
        });
    })();
</script>
<script src="public/js/product.js"></script>
<script src="public/js/addToCart.js"></script>
</body>
</html>
