<?php

$listConfig = [
    'title' => 'Membership Levels',
    'add_url' => 'index.php?controller=membershipLevel&action=level_add',
    'add_text' => 'Add New Level',
    'back_url' => 'index.php?controller=dashboard&action=index',
    'columns' => [
        ['key' => 'level_id', 'label' => 'ID', 'width' => '80px'],
        ['key' => 'level_name', 'label' => 'Level Name'],
        [
            'key' => 'min_spend', 
            'label' => 'Min Spend (RM)', 
            'render' => function($row) {
                return 'RM ' . number_format($row['min_spend'], 2);
            }
        ],
        [
            'key' => 'benefits', 
            'label' => 'Benefits',
            'render' => function($row) {
                $benefits = $row['benefits'] ?? '';
                return strlen($benefits) > 100 ? substr($benefits, 0, 100) . '...' : $benefits;
            }
        ],
    ],
    'actions' => [
        ['type' => 'edit', 'url' => 'index.php?controller=membershipLevel&action=level_edit&id={level_id}'],
        ['type' => 'delete', 'url' => 'index.php?controller=membershipLevel&action=level_delete&id={level_id}', 'confirm' => 'Are you sure you want to delete this membership level?']
    ]
];

$listData = $levels;
include __DIR__ . '/general_list.php';
