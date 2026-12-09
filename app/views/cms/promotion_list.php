<?php
$listConfig = [
    'title' => 'Promotion List',
    'add_url' => 'index.php?controller=promotion&action=new',
    'add_text' => 'Add New Promotion',
    'search' => [
        'action' => 'index.php',
        'hidden' => ['controller' => 'promotion', 'action' => 'list'],
        'reset_url' => 'index.php?controller=promotion&action=list',
        'show_export' => true,
        'export_name' => 'PromotionList',
        'fields' => [
            ['type' => 'text', 'name' => 'title', 'label' => 'Promotion Title', 'placeholder' => 'Promotion Title'],
            ['type' => 'text', 'name' => 'code', 'label' => 'Promotion Code', 'placeholder' => 'Promotion Code'],
            ['type' => 'date', 'name' => 'start_date', 'label' => 'Date From'],
            ['type' => 'date', 'name' => 'end_date', 'label' => 'Date To'],
            ['type' => 'select', 'name' => 'trash', 'label' => 'Status', 'options' => ['' => 'All', 'false' => 'Active', 'true' => 'Deactivated']],
        ],
    ],
    'columns' => [
        ['key' => 'promotion_id', 'label' => 'ID'],
        ['key' => 'title', 'label' => 'Title'],
        ['key' => 'code', 'label' => 'Code'],
        ['key' => 'value', 'label' => 'Value', 'render' => fn($row) => $row['type'] === 'Percentage'
            ? htmlspecialchars($row['value']) . '%' : 'RM ' . htmlspecialchars($row['value'])],
        ['key' => 'min_spend', 'label' => 'Min. Spend', 'render' => fn($row) => 'RM ' . htmlspecialchars($row['min_spend'])],
        ['key' => 'start_date', 'label' => 'Start Date'],
        ['key' => 'end_date', 'label' => 'End Date'],
        ['key' => 'trash', 'label' => 'Status', 'render' => fn($row) => !($row['trash'])
            ? '<span style="color: green; font-weight: bold;">Active</span>'
            : '<span style="color: #c62828; font-weight: bold;">Deactivated</span>'],
    ],
    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=promotion&action=edit&id={promotion_id}'],
        ['type' => fn($row) => $row['trash'] ? 'activate' : 'deactivate', 'url'  => 'index.php?controller=promotion&action=update_status&id={promotion_id}', 
            'confirm' => fn($row) => ($row['trash'] ? 'Activate' : 'Deactivate') . ' this promotion?',
        ],
    ],
    'pagination' => [
        'current_page' => $currentPage ?? 1,
        'total_pages' => $totalPages ?? 1,
        'base_url' => 'index.php?controller=promotion&action=list&page=',
    ],
];

$listData = $promotions ?? [];
include __DIR__ . '/general_list.php';
