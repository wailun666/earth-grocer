<?php
$product = $product ?? null;
$categories = $categories ?? [];
$brands = $brands ?? [];
$brandsByCategory = $brandsByCategory ?? [];
$latestId = $latestId ?? null;
$isEdit = !empty($product);
$productImages = $productImages ?? [];

require_once __DIR__ . '/image_gallery.php';

// Map selects
$selectedCategory = '';
$selectedBrand = '';
if ($isEdit) {
    $selectedCategory = $product['category_id'] ?? ($product['product_category_id'] ?? '');
    $selectedBrand = $product['brand_id'] ?? ($product['product_brand_id'] ?? '');
}

$brandOptions = ['' => '-- Select Brand --'] + array_column($brands, 'brand_name', 'brand_id');
$categoryOptions = ['' => '-- Select Category --'] + array_column($categories, 'category_name', 'category_id');

$brandListForJs = $brandListForJs ?? [];
$categoryListForJs = $categoryListForJs ?? [];

$initialCategoryValue = (string)(($_SESSION['old_input']['category_id'] ?? $selectedCategory) ?? '');
$initialBrandValue = (string)(($_SESSION['old_input']['product_brand_id'] ?? $selectedBrand) ?? '');

$formConfig = [
    'title' => $isEdit ? 'Edit Product' : 'Add New Product',
    'action' => 'index.php?controller=product&action=' . ($isEdit ? 'update' : 'create'),
    'enctype' => 'multipart/form-data',
    'back_url' => 'index.php?controller=product&action=list',
    'submit_text' => $isEdit ? 'Update Product' : 'Create Product',
    'extra_css' => ['/earth_grocer/public/css/cms-image-gallery.css'],
    'extra_js' => [
        '/earth_grocer/public/js/cms-image-gallery.js',
        '/earth_grocer/public/js/product.js',
    ],
    'hidden_fields' => $isEdit ? [
        'product_id' => $product['product_id'],
        'product_sku' => $product['product_sku'],
        'latest_id' => $latestId + 1
    ] : [],
    'fields' => [
        [
            'type' => 'custom',
            'html' => '
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:12px;">
                    <div class="input-group">
                        <label>Product ID</label>
                        <input type="text" value="' . htmlspecialchars($isEdit ? ($product['product_id'] ?? '') : ($latestId + 1)) . '" readonly style="background:#f3f4f6; cursor: not-allowed;">
                    </div>
                    <div class="input-group">
                        <label>Product SKU</label>
                        <input type="text" value="' . htmlspecialchars($isEdit ? ($product['product_sku'] ?? '') : 'Auto-generated on save') . '" readonly style="background:#f3f4f6; cursor: not-allowed;">
                    </div>
                </div>
            '
        ],
        [
            'type' => 'custom',
            'html' => '
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:12px; align-items:end;">
                    <div class="input-group">
                        <label for="productCategory">Product Category*</label>
                        <select
                            id="productCategory"
                            name="category_id"
                            ' . (($isEdit ? 'disabled style="background:#f3f4f6; cursor: not-allowed;"' : '') . '  required') . '
                            data-initial-category="' . htmlspecialchars($initialCategoryValue, ENT_QUOTES, 'UTF-8') . '"
                        >
                            ' . implode('', array_map(function($value, $label) use ($selectedCategory) {
                                $selected = ((string)$value === (string)$selectedCategory) ? "selected" : "";
                                return "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($label) . "</option>";
                            }, array_keys($categoryOptions), $categoryOptions)) . '
                        </select>
                    </div>
                    <div class="input-group">
                        <label for="productBrandId">Product Brand*</label>
                        <select
                            id="productBrandId"
                            name="product_brand_id"
                            ' . (($isEdit ? 'disabled style="background:#f3f4f6; cursor: not-allowed;"' : '') . 'required') . '
                            data-cat-brands="' . htmlspecialchars(json_encode($brandsByCategory), ENT_QUOTES, 'UTF-8') . '"
                            data-brands="' . htmlspecialchars(json_encode($brandListForJs), ENT_QUOTES, 'UTF-8') . '"
                            data-initial-brand="' . htmlspecialchars($initialBrandValue, ENT_QUOTES, 'UTF-8') . '"
                        >
                            ' . implode('', array_map(function($value, $label) use ($selectedBrand) {
                                $selected = ((string)$value === (string)$selectedBrand) ? "selected" : "";
                                return "<option value=\"" . htmlspecialchars($value) . "\" $selected>" . htmlspecialchars($label) . "</option>";
                            }, array_keys($brandOptions), $brandOptions)) . '
                        </select>
                    </div>
                </div>
                ' . ($isEdit
                    ? (
                        '<input type="hidden" name="category_id" value="' . htmlspecialchars($selectedCategory) . '">' .
                        '<input type="hidden" name="product_brand_id" value="' . htmlspecialchars($selectedBrand) . '">'
                    )
                    : ''
                ) . '
            '
        ],
        ['type' => 'text', 'name' => 'product_name', 'label' => 'Product Name*', 'required' => true, 'attr' => 'placeholder="Product name"'],
        ['type' => 'number', 'name' => 'product_price', 'label' => 'Product Price (RM)*', 'required' => true, 'attr' => 'step="0.01" min="0.01" max="9999.99"'],
        ['type' => 'number', 'name' => 'product_quantity', 'label' => 'Product Quantity*', 'required' => !$isEdit, 'attr' => ($isEdit ? 'readonly style="background:#f3f4f6; cursor: not-allowed;"' : '') . ' min="1" max="9999" step="1"'],
        ['type' => 'textarea', 'name' => 'product_description', 'label' => 'Product Description', 'attr' => 'rows="4" placeholder="Describe the product"'],
        [
            'type' => 'custom',
            'html' => $isEdit ? '
                <div class="input-group" style="margin-top:10px;">
                    <label>Stock Adjustment</label>
                    <div style="display:flex; gap:16px; align-items:center; flex-wrap:wrap;">
                        <label style="display:flex; align-items:center; gap:6px;">
                            <input type="radio" name="stockType" value="in" checked style="width:auto;"> Stock In
                        </label>
                        <label style="display:flex; align-items:center; gap:6px;">
                            <input type="radio" name="stockType" value="out" style="width:auto;"> Stock Out
                        </label>
                        <input type="number" name="stockValue" placeholder="Enter quantity" style="min-width:160px;">
                    </div>
                </div>
            ' : ''
        ],
        ['type' => 'file', 'name' => 'images[]', 'label' => 'Product Images', 'preview_enabled' => false, 'attr' => 'accept="image/jpeg,image/png,image/webp,image/jpg,image/heic" multiple'],
        [
            'type' => 'custom',
            'html' => renderCmsImageGallery([
                'id_prefix' => 'productGallery',
                'images' => $productImages,
                'show_existing' => $isEdit,
                'existing_label' => 'Existing Images',
                'empty_text' => 'No images uploaded yet.',
                'input_selector' => 'input[name="images[]"]',
                'delete_action' => 'index.php?controller=product&action=delete_image',
                'entity_key' => 'product_id',
                'entity_id' => $product['product_id'] ?? '',
                'confirm_text' => 'Remove this product image?',
                'base_url' => '/earth_grocer/public',
            ]),
        ],
    ],
];

$formData = $_SESSION['old_input'] ?? $product ?? [];
// ensure selects sticky
if (!isset($formData['product_brand_id']) && $selectedBrand) {
    $formData['product_brand_id'] = $selectedBrand;
}
if (!isset($formData['category_id']) && $selectedCategory) {
    $formData['category_id'] = $selectedCategory;
}

require __DIR__ . '/general_form.php';

?>
