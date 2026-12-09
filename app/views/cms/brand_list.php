<?php
$listConfig = [
    'title' => 'Brand List',
    'add_url' => 'index.php?controller=brand&action=brand_add',
    'add_text' => 'Add New Brand',
    'search' => [
        'action' => 'index.php',
        'hidden' => ['controller' => 'brand', 'action' => 'brand_list'],
        'reset_url' => 'index.php?controller=brand&action=brand_list',
        'show_export' => true,
        'export_name' => 'BrandList',
        'fields' => [
            ['type' => 'text', 'name' => 'brand_name', 'label' => 'Brand Name', 'placeholder' => 'Search by brand name'],
            ['type' => 'date', 'name' => 'date_start', 'label' => 'Created From'],
            ['type' => 'date', 'name' => 'date_end', 'label' => 'Created To'],
            ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => [
                'all' => 'All',
                '' => 'Active',               
                'trashed' => 'Deactivated'
            ]],
        ],
    ],
    'columns' => [
        ['key' => 'brand_id', 'label' => 'ID'],
        ['key' => 'brand_name', 'label' => 'Brand Name'],
        ['key' => 'created_at', 'label' => 'Created At'],
        ['key' => 'trash', 'label' => 'Status', 'render' => fn($row) => !empty($row['trash'])
            ? '<span style="color: #c62828; font-weight: bold;">Deactivated</span>'
            : '<span style="color: green; font-weight: bold;">Active</span>'
        ],
    ],
    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=brand&action=brand_edit&id={brand_id}'],
        ['type' => fn($row) => !empty($row['trash']) ? 'activate' : 'deactivate',
            'url'  => 'index.php?controller=brand&action=brand_update_status&id={brand_id}',
            'confirm' => fn($row) => (!empty($row['trash']) ? 'Activate' : 'Deactivate') . ' this brand?',
        ],
    ],
    'pagination' => [
        'current_page' => $currentPage ?? 1,
        'total_pages' => $totalPages ?? 1,
        'base_url' => 'index.php?controller=brand&action=brand_list&page=',
    ],
];

$listData = $brands ?? [];
include __DIR__ . '/general_list.php';

