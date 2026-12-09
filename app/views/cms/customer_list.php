<?php
$listConfig = [
    'title' => 'Member List',
    'add_url' => 'index.php?controller=member&action=customer_add',
    'add_text' => 'Add New Member',
    'search' => [
        'action' => 'index.php',
        'hidden' => ['controller' => 'member', 'action' => 'customer_list'],
        'reset_url' => 'index.php?controller=member&action=customer_list',
        'show_export' => true,
        'export_name' => 'MemberList',
        'fields' => [
            ['type' => 'text', 'name' => 'name', 'label' => 'Name', 'placeholder' => 'Member Name'],
            ['type' => 'text', 'name' => 'email', 'label' => 'Email', 'placeholder' => 'Email Address'],
            ['type' => 'text', 'name' => 'phone_number', 'label' => 'Phone', 'placeholder' => 'Phone Number'],
            ['type' => 'date', 'name' => 'date_start', 'label' => 'Date From'],
            ['type' => 'date', 'name' => 'date_end', 'label' => 'Date To'],
            ['type' => 'select', 'name' => 'account_status', 'label' => 'Status', 'options' => ['' => 'All', 'active' => 'Active', 'deactivated' => 'Deactivated']],
        ],
    ],
    'columns' => [
        ['key' => 'member_id', 'label' => 'ID'],
        ['key' => 'name', 'label' => 'Name'],
        ['key' => 'email', 'label' => 'Email'],
        ['key' => 'phone_number', 'label' => 'Phone'],
        ['key' => 'created_at', 'label' => 'Joined Date'],
        ['key' => 'account_status', 'label' => 'Status', 'render' => fn($row) => empty($row['trash']) 
            ? '<span style="color: green; font-weight: bold;">Active</span>'
            : '<span style="color: #c62828; font-weight: bold;">Deactivated</span>'],
    ],
    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=member&action=customer_edit&id={member_id}'],
        ['type' => 'toggle', 'render' => fn($row) => empty($row['trash']) 
            ? ['url' => 'index.php?controller=member&action=customer_deactivate&id=' . $row['member_id'], 'label' => 'Deactivate', 'color' => '#c62828', 'confirm' => 'Deactivate this member?']
            : ['url' => 'index.php?controller=member&action=customer_activate&id=' . $row['member_id'], 'label' => 'Activate', 'color' => '#4CAF50', 'confirm' => 'Activate this member?']
        ],
    ],
    'pagination' => [
        'current_page' => $currentPage ?? 1,
        'total_pages' => $totalPages ?? 1,
        'base_url' => 'index.php?controller=member&action=customer_list&page=',
    ],
];

$listData = $customers ?? [];
include __DIR__ . '/general_list.php';
