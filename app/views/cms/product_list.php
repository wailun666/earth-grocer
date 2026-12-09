<?php
$products = $products ?? [];
$brands = $brands ?? [];
$categories = $categories ?? [];
$searchName = $searchName ?? ($_GET['name'] ?? '');
$brand = $brand ?? ($_GET['brand'] ?? '');
$category = $category ?? ($_GET['category'] ?? '');
$stock = $stock ?? ($_GET['stock'] ?? '');

// Build quick lookups
$brandLookup = [];
foreach ($brands as $b) {
    $brandLookup[$b['brand_id']] = $b['brand_name'] ?? '';
}
$categoryLookup = [];
foreach ($categories as $c) {
    $categoryLookup[$c['category_id']] = $c['category_name'] ?? '';
}

$brandOptionsList = is_array($brands) ? array_column($brands, 'brand_name', 'brand_id') : [];
$categoryOptionsList = is_array($categories) ? array_column($categories, 'category_name', 'category_id') : [];

$listConfig = [
    'title' => 'Product List',
    'add_url' => 'index.php?controller=product&action=new',
    'add_text' => 'Add New Product',
    'search' => [
        'action' => 'index.php',
        'hidden' => ['controller' => 'product', 'action' => 'list'],
        'reset_url' => 'index.php?controller=product&action=list',
        'show_export' => true,
        'export_name' => 'ProductList',
        'fields' => [
            ['type' => 'text', 'name' => 'name', 'label' => 'Product Name', 'placeholder' => 'Search name', 'value' => $searchName],
            ['type' => 'select', 'name' => 'brand', 'label' => 'Brand', 'options' => ['' => '-- All Brands --'] + $brandOptionsList],
            ['type' => 'select', 'name' => 'category', 'label' => 'Category', 'options' => ['' => '-- All Categories --'] + $categoryOptionsList],
            ['type' => 'select', 'name' => 'stock', 'label' => 'Stock Status', 'options' => [
                '' => '-- All --',
                'in_stock' => 'In Stock',
                'low_stock' => 'Low Stock',
                'out_of_stock' => 'Out of Stock'
            ]],
            ['type' => 'select', 'name' => 'product_status', 'label' => 'Product Status', 'options' => [
                'all' => 'All',
                '' => 'Active',
                'inactive' => 'Deactivated'
            ]],
        ],
    ],
    'columns' => [
        ['key' => 'product_id', 'label' => 'ID'],
        ['key' => 'product_brand_id', 'label' => 'Brand', 'render' => fn($row) => htmlspecialchars($brandLookup[$row['product_brand_id']] ?? '')],
        ['key' => 'trash', 'label' => 'Status', 'render' => fn($row) => !empty($row['trash'])
            ? '<span style="color: #c62828; font-weight: bold;">Deactivated</span>'
            : '<span style="color: green; font-weight: bold;">Active</span>'
        ],
        ['key' => 'product_name', 'label' => 'Name'],
        ['key' => 'product_category_id', 'label' => 'Category', 'render' => fn($row) => htmlspecialchars($categoryLookup[$row['product_category_id']] ?? '')],
        ['key' => 'product_quantity', 'label' => 'Quantity'],
        ['key' => 'product_price', 'label' => 'Price', 'render' => fn($row) => 'RM' . htmlspecialchars(number_format((float)$row['product_price'], 2))],
    ],
    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=product&action=edit&id={product_id}'],
        ['type' => fn($row) => !empty($row['trash']) ? 'activate' : 'deactivate',
            'url'  => 'index.php?controller=product&action=product_update_status&id={product_id}',
            'confirm' => fn($row) => (!empty($row['trash']) ? 'Activate' : 'Deactivate') . ' this product?',
        ],
    ],
    'pagination' => [
        'current_page' => $page ?? $currentPage ?? 1,
        'total_pages' => $totalPages ?? 1,
        'base_url' => 'index.php?controller=product&action=list&page=',
    ],
];

$listData = $products ?? [];
require_once __DIR__ . '/general_list.php';
