<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brands | Earth Grocer</title>
    <link rel="stylesheet" href="public/css/brand.css">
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
            $cleanPath = ltrim((string)$imgUrl, '/');
            $cleanPath = preg_replace('#^public/#', '', $cleanPath);
            return rtrim($assetBase, '/') . '/' . $cleanPath;
        };

        $getInitial = function (string $name): string {
            $trimmed = trim($name);
            if ($trimmed === '') {
                return '#';
            }

            if (function_exists('mb_substr')) {
                $ch = mb_substr($trimmed, 0, 1, 'UTF-8');
            } else {
                $ch = substr($trimmed, 0, 1);
            }

            $upper = strtoupper($ch);
            if ($upper !== '' && ctype_alpha($upper)) {
                return $upper;
            }
            if ($upper !== '' && ctype_digit($upper)) {
                return '0-9';
            }
            return '#';
        };

        // Group brands by first letter.
        $grouped = [];
        foreach (($brands ?? []) as $brand) {
            $name = (string)($brand['brand_name'] ?? '');
            $initial = $getInitial($name);
            if (!isset($grouped[$initial])) {
                $grouped[$initial] = [];
            }
            $grouped[$initial][] = $brand;
        }

        // Sort groups: A-Z first, then 0-9, then '#'
        $order = array_merge(range('A', 'Z'), ['0-9', '#']);
        $sortedGrouped = [];
        foreach ($order as $key) {
            if (isset($grouped[$key])) {
                $sortedGrouped[$key] = $grouped[$key];
            }
        }
        // Include any unexpected keys (e.g., non-latin initials) at the end.
        foreach ($grouped as $k => $v) {
            if (!isset($sortedGrouped[$k])) {
                $sortedGrouped[$k] = $v;
            }
        }
    ?>

    <main class="brand-page" id="top">
        <section class="brand-hero">
            <p class="eyebrow">Explore</p>
            <h1>Brands</h1>
            <p class="muted">Tap a brand to browse its products.</p>
        </section>

        <?php if (!empty($sortedGrouped)): ?>
            <nav class="alpha-index" aria-label="Browse brands by alphabet">
                <?php foreach (array_merge(range('A', 'Z'), ['0-9', '#']) as $letter): ?>
                    <?php if (isset($sortedGrouped[$letter])): ?>
                        <a class="alpha-index__item" href="#letter-<?= htmlspecialchars($letter) ?>"><?= htmlspecialchars($letter) ?></a>
                    <?php else: ?>
                        <span class="alpha-index__item is-disabled"><?= htmlspecialchars($letter) ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <?php foreach ($sortedGrouped as $letter => $items): ?>
                <section class="alpha-group" id="letter-<?= htmlspecialchars($letter) ?>" aria-label="Brands starting with <?= htmlspecialchars($letter) ?>">
                    <div class="alpha-group__header">
                        <h2 class="alpha-title"><?= htmlspecialchars($letter) ?></h2>
                        <a class="alpha-back" href="#top">Back to top</a>
                    </div>
                    <div class="brand-grid">
                        <?php foreach ($items as $brand): ?>
                            <?php
                                $id = (string)($brand['brand_id'] ?? '');
                                $name = (string)($brand['brand_name'] ?? 'Brand');
                                $img = $resolveImage($brand['image_url'] ?? '');
                                $url = $id !== ''
                                    ? 'index.php?controller=product&action=shop&brand[]=' . urlencode($id)
                                    : 'index.php?controller=product&action=shop';
                            ?>
                            <a class="brand-card" href="<?= htmlspecialchars($url) ?>" aria-label="<?= htmlspecialchars($name) ?>">
                                <div class="brand-card__img">
                                    <img src="<?= htmlspecialchars($img) ?>"
                                        alt="<?= htmlspecialchars($name) ?>"
                                        loading="lazy"
                                        onerror="this.src='<?= htmlspecialchars($assetBase) ?>images/logo.png'">
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php else: ?>
            <section class="empty-state">
                <p>No brands found.</p>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>

</html>


