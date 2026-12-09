<?php
/**
 * Shared CMS image gallery partial.
 *
 * Usage:
 * echo renderCmsImageGallery([
 *     'id_prefix' => 'productGallery',
 *     'images' => $productImages,               // array of ['image_id' => ?, 'image_url' => ?]
 *     'show_existing' => $isEdit,               // bool
 *     'existing_label' => 'Existing Images',    // optional label
 *     'empty_text' => 'No images uploaded yet.',// optional empty state
 *     'input_selector' => 'input[name="images[]"]',
 *     'delete_action' => 'index.php?controller=product&action=delete_image',
 *     'entity_key' => 'product_id',             // POST field name for owning entity
 *     'entity_id' => $product['product_id'] ?? '', // owning entity id
 *     'confirm_text' => 'Remove this image?',   // optional confirmation text
 *     'base_url' => '/earth_grocer/public',     // optional base for relative URLs
 * ]);
 */
if (!function_exists('renderCmsImageGallery')) {
    function renderCmsImageGallery(array $config = []): string
    {
        $idPrefix = $config['id_prefix'] ?? 'cmsGallery';
        $images = $config['images'] ?? [];
        $showExisting = !empty($config['show_existing']);
        $existingLabel = $config['existing_label'] ?? 'Existing Images';
        $emptyText = $config['empty_text'] ?? 'No images uploaded yet.';
        $inputSelector = $config['input_selector'] ?? 'input[name="images[]"]';
        $deleteAction = $config['delete_action'] ?? '';
        $entityKey = $config['entity_key'] ?? '';
        $entityId = $config['entity_id'] ?? '';
        $confirmText = $config['confirm_text'] ?? 'Remove this image?';
        $baseUrl = rtrim($config['base_url'] ?? '/earth_grocer/public', '/');
        $lightboxId = $idPrefix . '-lightbox';
        $existingId = $idPrefix . '-existing';
        $previewId = $idPrefix . '-preview';

        $normalizeUrl = function ($url) use ($baseUrl): string {
            $path = trim((string)$url);
            if ($path === '') {
                return '';
            }
            if (preg_match('#^https?://#i', $path)) {
                return $path;
            }

            $path = ltrim($path, '/');
            $path = preg_replace('#^earth_grocer/#i', '', $path);
            $path = preg_replace('#^public/#i', '', $path);

            return $baseUrl . '/' . $path;
        };

        $normalized = [];
        foreach ($images as $img) {
            $imageUrl = is_array($img) ? ($img['image_url'] ?? '') : $img;
            $imageId = is_array($img) ? ($img['image_id'] ?? null) : null;
            $src = $normalizeUrl($imageUrl);
            if ($src === '') {
                continue;
            }
            $normalized[] = [
                'id' => $imageId,
                'url' => $src,
            ];
        }

        ob_start();
        ?>
        <div class="cms-gallery"
             data-input-selector="<?= htmlspecialchars($inputSelector) ?>"
             data-delete-action="<?= htmlspecialchars($deleteAction) ?>"
             data-entity-key="<?= htmlspecialchars($entityKey) ?>"
             data-entity-id="<?= htmlspecialchars($entityId) ?>"
             data-confirm-text="<?= htmlspecialchars($confirmText) ?>">
            <div class="cms-gallery__previews"
                 id="<?= htmlspecialchars($previewId) ?>"
                 data-gallery-previews
                 aria-live="polite"></div>

            <?php if ($showExisting): ?>
                <label class="cms-gallery__label"><?= htmlspecialchars($existingLabel) ?></label>
                <?php if (!empty($normalized)): ?>
                    <div class="cms-gallery__list"
                         id="<?= htmlspecialchars($existingId) ?>"
                         data-gallery-existing>
                        <?php foreach ($normalized as $img): ?>
                            <div class="cms-gallery__item">
                                <img class="cms-gallery__img"
                                     src="<?= htmlspecialchars($img['url']) ?>"
                                     alt="Existing image"
                                     data-full="<?= htmlspecialchars($img['url']) ?>">
                                <?php if (!empty($img['id'])): ?>
                                    <button type="button"
                                            class="cms-gallery__remove"
                                            data-image-id="<?= htmlspecialchars($img['id']) ?>"
                                            data-entity-id="<?= htmlspecialchars($entityId) ?>"
                                            aria-label="Remove image">&times;</button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="cms-gallery__empty"><?= htmlspecialchars($emptyText) ?></p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="cms-gallery__lightbox"
                 id="<?= htmlspecialchars($lightboxId) ?>"
                 data-gallery-lightbox
                 role="dialog"
                 aria-modal="true"
                 aria-label="Image preview">
                <button type="button"
                        class="cms-gallery__nav prev"
                        data-gallery-prev
                        aria-label="Previous image">&#10094;</button>
                <img src="" alt="Preview">
                <button type="button"
                        class="cms-gallery__nav next"
                        data-gallery-next
                        aria-label="Next image">&#10095;</button>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
