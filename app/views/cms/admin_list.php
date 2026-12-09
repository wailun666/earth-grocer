<?php
require_once __DIR__ . '/../../helpers/HtmlHelper.php';
require_once __DIR__ . '/../../helpers/Icons.php';
$listConfig = [
    'title' => 'Admin List',
    'add_url' => 'index.php?controller=admin&action=admin_create',
    'add_text' => 'Add New Admin',

    'search' => [
        'action' => 'index.php',
        'method' => 'GET',
        'hidden' => ['controller' => 'admin', 'action' => 'admin_list'],
        'reset_url' => 'index.php?controller=admin&action=admin_list',
        'show_export' => true,      
        'export_name' => 'AdminList',
        
        'fields' => [
            [
                'type' => 'text', 
                'name' => 'name', 
                'label' => 'Admin Name', 
                'placeholder' => 'e.g. Wanda',
                'value' => $filters['name']
            ],
            [
                'type' => 'text', 
                'name' => 'email', 
                'label' => 'Email', 
                'placeholder' => 'e.g. admin@mail.com',
                'value' => $filters['email']
            ],
            [
                'type' => 'select', 
                'name' => 'role', 
                'label' => 'Role', 
                'value' => $filters['role'],
                'options' => [
                    '' => '-- Select Role --',//later change
                    'SuperAdmin' => 'Super Administrator',
                    'Accountant' => 'Accountant',
                    'Cashier' => 'Cashier',
                    'Warehouse' => 'Warehouse Staff',
                    'Manager' => 'Store Manager'
                ]
            ],
            [
                'type' => 'select', 
                'name' => 'status', 
                'label' => 'Account Status', 
                'value' => $filters['status'] ?? '',
                'options' => [
                    '' => '-- All Status --',
                    'active' => 'Active',
                    'deactivated' => 'Deactivated'
                ]
            ],
        ],
    ],
    
    'columns' => [
        ['key' => 'admin_id', 'label' => 'ID', 'width' => '50px'],
        ['key' => 'username', 'label' => 'Username'],
        ['key' => 'name', 'label' => 'Name'],
        ['key' => 'email', 'label' => 'Email'],
        ['key' => 'role', 'label' => 'Role'],
        ['key' => 'phone_number', 'label' => 'Phone'],
        
        [
            'key' => 'trash', 
            'label' => 'Status', 
            'render' => function($row) {
                $isTrashed = isset($row['trash']) && $row['trash'] == 1;
                
                if ($isTrashed) {
                    return '<span style="color: #c62828;font-weight: bold;">Deactivated</span>';
                } else {
                    return '<span style="color:green; font-weight: bold;">Active</span>';
                }
            }
        ],
        [
            'key' => 'updated_at', 
            'label' => 'Last Login', 
            'render' => function($row) {
                $date = $row['updated_at'] ?? $row['created_at'] ?? null;
                return $date ? date('Y-m-d H:i', strtotime($date)) : '-';
            }
        ],
    ],

    'pagination' => [
        'current_page' => $currentPage ?? 1, 
        'total_pages' => $totalPages ?? 1,
        'base_url' => 'index.php?controller=admin&action=admin_list&' . http_build_query($filters) . '&page=',
    ],
];

$listData = json_decode(json_encode($admins), true);

include __DIR__ . '/general_list.php';
?>