<?php
// Build parent options for display (id => name) for quick lookup
$parentLookup = [];
if (!empty($parentOptions)) {
    foreach ($parentOptions as $pid => $pname) {
        if ($pid === '') continue;
        $parentLookup[$pid] = $pname;
    }
}

$listConfig = [
    'title' => 'Category List',
    'add_url' => 'index.php?controller=category&action=category_add',
    'add_text' => 'Add New Category',
    'search' => [
        'action' => 'index.php',
        'hidden' => ['controller' => 'category', 'action' => 'category_list'],
        'reset_url' => 'index.php?controller=category&action=category_list',
        'show_export' => true,
        'export_name' => 'CategoryList',
        'fields' => [
            ['type' => 'text', 'name' => 'category_name', 'label' => 'Category Name', 'placeholder' => 'Search by name'],
            ['type' => 'select', 'name' => 'parent_id', 'label' => 'Parent', 'options' => $parentOptions ?? ['' => '-- All parents --']],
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
        ['key' => 'category_id', 'label' => 'ID'],
        ['key' => 'category_name', 'label' => 'Category Name'],
        ['key' => 'parent_name', 'label' => 'Parent', 'render' => fn($row) => $row['parent_name'] ? htmlspecialchars($row['parent_name']) : '<span style="color:#777;">(Top-level)</span>'],
        ['key' => 'created_at', 'label' => 'Created At'],
        ['key' => 'trash', 'label' => 'Status', 'render' => fn($row) => !empty($row['trash'])
            ? '<span style="color: #c62828; font-weight: bold;">Deactivated</span>'
            : '<span style="color: green; font-weight: bold;">Active</span>'
        ],
    ],
    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=category&action=category_edit&id={category_id}'],
        ['type' => fn($row) => !empty($row['trash']) ? 'activate' : 'deactivate',
            'url'  => 'index.php?controller=category&action=category_update_status&id={category_id}',
            'confirm' => fn($row) => (!empty($row['trash']) ? 'Activate' : 'Deactivate') . ' this category?',
        ],
    ],
    'pagination' => [
        'current_page' => $currentPage ?? 1,
        'total_pages' => $totalPages ?? 1,
        'base_url' => 'index.php?controller=category&action=category_list&page=',
    ],
];

$listData = $categories ?? [];
include __DIR__ . '/general_list.php';

