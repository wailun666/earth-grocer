<?php
require_once __DIR__ . '/image_gallery.php';

// Use controller-provided data; fall back to request context for safety.
$isEdit = isset($isEdit) ? (bool)$isEdit : (isset($_GET['id']) && !empty($_GET['id']));
$brand = $brand ?? [];
$brandImages = $brandImages ?? [];
$categories = $categories ?? [];
$brandCategoryIds = $brandCategoryIds ?? [];
$selectedCategoryIds = $selectedCategoryIds ?? ($_SESSION['old_input']['category_ids'] ?? []);
if ($isEdit && empty($selectedCategoryIds) && !empty($brandCategoryIds)) {
    $selectedCategoryIds = $brandCategoryIds;
}
$categoryOptions = array_column($categories, 'category_name', 'category_id');
$selectedCategoryIds = array_map('strval', (array)$selectedCategoryIds);

$formConfig = [
    'title' => $isEdit ? 'Edit Brand' : 'Add New Brand',
    'action' => 'index.php?controller=brand&action=' . ($isEdit ? 'brand_update' : 'brand_create'),
    'enctype' => 'multipart/form-data',
    'back_url' => 'index.php?controller=brand&action=brand_list',
    'submit_text' => $isEdit ? 'Update Brand' : 'Create Brand',
    'extra_css' => ['/earth_grocer/public/css/cms-image-gallery.css'],
    'extra_js' => ['/earth_grocer/public/js/cms-image-gallery.js'],
    'hidden_fields' => $isEdit ? ['brand_id' => $brand['brand_id']] : [],
    'fields' => [
        ['type' => 'text', 'name' => 'brand_name', 'label' => 'Brand Name*', 'required' => true, 'attr' => 'placeholder="Brand name" maxlength="120"'],
        [
            'type' => 'custom',
            'html' => (function() use ($categoryOptions, $selectedCategoryIds) {
                ob_start(); ?>
                <style>
                    .category-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px 12px; padding: 8px 0; }
                    .category-option { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border: 1px solid #e0e0e0; border-radius: 8px; background: #fafafa; }
                    .category-option input { width: auto; accent-color: #4caf50; }
                </style>
                <div class="input-group">
                    <label>Categories*</label>
                    <?php if (!empty($categoryOptions)): ?>
                        <div class="category-grid">
                            <?php foreach ($categoryOptions as $id => $name): ?>
                                <label class="category-option">
                                    <input type="checkbox" name="category_ids[]" value="<?= htmlspecialchars($id) ?>" <?= in_array((string)$id, $selectedCategoryIds, true) ? 'checked' : '' ?>>
                                    <span><?= htmlspecialchars($name) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color:#777; margin:6px 0 0;">No categories available. Please add categories first.</p>
                    <?php endif; ?>
                    <?php if (!empty($_SESSION['errors']['category_ids'])): ?>
                        <div class="error-message" style="color: #c62828; font-size: 12px; margin-top: 5px;"><?= htmlspecialchars($_SESSION['errors']['category_ids']) ?></div>
                    <?php endif; ?>
                </div>
                <?php
                return ob_get_clean();
            })(),
        ],
        ['type' => 'file', 'name' => 'images[]', 'label' => 'Brand Image', 'preview_enabled' => false, 'attr' => 'accept="image/png, image/jpeg, image/webp, image/jpg,image/heic" multiple'],
        [
            'type' => 'custom',
            'html' => renderCmsImageGallery([
                'id_prefix' => 'brandGallery',
                'images' => $brandImages,
                'show_existing' => $isEdit,
                'existing_label' => 'Existing Images',
                'empty_text' => 'No images uploaded yet.',
                'input_selector' => 'input[name="images[]"]',
                'delete_action' => 'index.php?controller=brand&action=brand_delete_image',
                'entity_key' => 'brand_id',
                'entity_id' => $brand['brand_id'] ?? '',
                'confirm_text' => 'Remove this brand image?',
                'base_url' => '/earth_grocer/public',
            ]),
        ],
    ],
];

$formData = $_SESSION['old_input'] ?? $brand;
include __DIR__ . '/general_form.php';
?>
