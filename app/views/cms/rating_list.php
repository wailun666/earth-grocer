<?php
    $filters = $filters ?? ['product_name' => '', 'rating_score' => '', 'reply_status' => '', 'review_text' => ''];

    $listConfig = [
        'title' => 'Review & Ratings',
        'add_url' => null, 
        'search' => [
            'action' => 'index.php',
            'hidden' => ['controller' => 'rating', 'action' => 'rating_list'],
            'reset_url' => 'index.php?controller=rating&action=rating_list',
            'show_export' => true,           
            'export_name' => 'RatingList',
            'fields' => [
                ['type' => 'text', 'name' => 'product_name', 'label' => 'Product Name', 'placeholder' => 'Teh Oh Limau Ice','value' => $filters['product_name']],
                ['type' => 'select', 'name' => 'rating_score', 'label' => 'Rating', 'value' => $filters['rating_score'], 
                'options' => ['' => '-- All --', '5' => '★★★★★ ', '4' => '★★★★', '3' => '★★★', '2' => '★★', '1' => '★']],
                ['type' => 'select', 'name' => 'reply_status', 'label' => 'Status', 'value' => $filters['reply_status'], 
                'options' => ['' => '-- All --', 'Replied' => 'Replied', 'Pending' => 'Pending']],
            ],
        ],
        'columns' => [
            ['key' => 'rating_id', 'label' => 'ID', 'width' => '60px'],
            ['key' => 'product_name', 'label' => 'Product / Customer','width' => '180px', 'render' => function($row) {
                return '<strong>' . htmlspecialchars($row['product_name']) . '</strong><br>' .
                    '<small>👤 ' . htmlspecialchars($row['customer_name'] ?? 'Guest') . '</small>';
            }],
            ['key' => 'rating_score', 'label' => 'Rating', 'width' => '160px','render' => function($row) {
                return '<span style="color:#ffc107;">' . str_repeat('★', (int)$row['rating_score']) . '</span> (' . $row['rating_score'] . ')';
            }],
            ['key' => 'review_text', 'label' => 'Review','width' => '250px', 'render' => function($row) {
                return '<div style="font-style:italic; font-size:0.9em;">"' . htmlspecialchars($row['review_text']) . '"</div>';
            }],
            ['key' => 'admin_reply', 'label' => 'Reply Status', 'width' => '100px','render' => function($row) {
                $replied = !empty($row['admin_reply']);
                $color = $replied ? 'green' : 'orange';
                $text = $replied ? 'Replied' : 'Pending';
                return "<span style='color:$color; font-weight:bold;'>$text</span>";
            }],
            ['key' => 'created_at', 'label' => 'Date','width' => '120px'],
        ],
        'actions' => [
            ['type' => 'edit', 'url' => 'index.php?controller=rating&action=rating_update&id={rating_id}', 'label' => 'Reply'],
        ],
        'pagination' => [
            'current_page' => $currentPage ?? 1,
            'total_pages' => $totalPages ?? 1,
            'base_url' => 'index.php?controller=rating&action=rating_list&' . http_build_query($filters) . '&page=',
        ],
    ];

    $listData = $ratings ?? [];
    include __DIR__ . '/general_list.php';