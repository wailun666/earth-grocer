<?php
require_once __DIR__ . '/../../helpers/HtmlHelper.php';
require_once __DIR__ . '/../../helpers/Icons.php';

$statusOptions = [
    '' => '--Select Status--',
    'Pending'=> 'Pending',
    'Processing' => 'Processing',
    'Shipped' => 'Shipped',
    'Delivered' => 'Delivered',
    'Completed' => 'Completed',
    'Cancelled' => 'Cancelled',
];

$listConfig = [
    'title' => 'Order Management',
    'add_url' => 'index.php?controller=order&action=cms_create_order',
    'add_text' => 'Add New Order',

    'search' => [
        'action' => 'index.php', 
        'method' => 'GET',
        'hidden' => ['controller' => 'order', 'action' => 'cms_order_list'], 
        'reset_url' => 'index.php?controller=order&action=cms_order_list',
        'show_export' => true,
        'export_name' => 'OrderList',
        ''=> '',
        'fields' => [
            [
                'type' => 'text', 
                'name' => 'order_id', 
                'label' => 'Order ID', 
                'placeholder' => 'e.g. 1001', 
                'value' => $filters['order_id']
            ],
            [
                'type' => 'text', 
                'name' => 'customer_name', 
                'label' => 'Customer Name', 
                'placeholder' => 'e.g. John Doe', 
                'value' => $filters['customer_name'] 
            ],
            [
                'type' => 'select', 
                'name' => 'status', 
                'label' => 'Order Status', 
                'options' => $statusOptions, 
                'value' => $filters['status'] 
            ],
            [
                'type' => 'number', 
                'name' => 'min_amount', 
                'label' => 'Min Amount (RM)', 
                'placeholder' => 'e.g. 50.00', 
                'value' => $filters['min_amount'],
                'attr' => 'step="1" min="0"'
            ],
            [
                'type' => 'date', 
                'name' => 'date_start', 
                'label' => 'Date From', 
                'value' => $filters['date_start'] 
            ],
            [
                'type' => 'date', 
                'name' => 'date_end', 
                'label' => 'Date To', 
                'value' => $filters['date_end'] 
            ],
        ],
    ],
    
    'columns' => [
        ['key' => 'order_id', 'label' => 'Order ID', 'width' => '80px'],
        ['key' => 'created_at', 'label' => 'Date', 
            'render' => fn($row) => date('Y-m-d H:i', strtotime($row['created_at']))
        ],
        ['key' => 'member_name', 'label' => 'Customer Name',
            'render' => fn($row) => !empty($row['member_name']) ? $row['member_name'] : $row['receiver_name']
        ],
        ['key' => 'total_amount', 'label' => 'Total Amount', 'width' => '120px', 
            'render' => fn($row) => 'RM' . number_format($row['total_amount']?? 0, 2)
        ],
        ['key' => 'order_status', 'label' => 'Status', 'width' => '130px', 
            'render' => function($row) {
                $status = htmlspecialchars($row['order_status']);
                $lowerStatus = strtolower($status);
                
                $statusClass = match ($lowerStatus) {
                    'completed' => 'status-completed',
                    'cancelled' => 'status-cancelled',
                    'shipped'   => 'status-shipped',
                    'pending' => 'status-pending',
                    default => 'status-processing', 
                };
                return "<span class='status-badge $statusClass'>$status</span>";
            }
        ],
    ],

    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=order&action=cms_update_order&order_id={order_id}', 'label' => 'Update'],
    ],
    'pagination' => [
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'base_url' => 'index.php?controller=order&action=cms_order_list&' . http_build_query($filters) . '&page=',
    ],
];
$listData = json_decode(json_encode($orders), true);

include __DIR__ . '/general_list.php';