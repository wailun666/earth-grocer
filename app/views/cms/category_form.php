<?php
// Use controller-provided data; fall back gracefully for safety.
$isEdit = isset($isEdit) ? (bool)$isEdit : (isset($_GET['id']) && !empty($_GET['id']));
$category = $category ?? [];
$parentOptions = $parentOptions ?? [];

$formConfig = [
    'title' => $isEdit ? 'Edit Category' : 'Add New Category',
    'action' => 'index.php?controller=category&action=' . ($isEdit ? 'category_update' : 'category_create'),
    'back_url' => 'index.php?controller=category&action=category_list',
    'submit_text' => $isEdit ? 'Update Category' : 'Create Category',
    'hidden_fields' => $isEdit ? ['category_id' => $category['category_id']] : [],
    'fields' => [
        ['type' => 'text', 'name' => 'category_name', 'label' => 'Category Name*', 'required' => true, 'attr' => 'placeholder="Category name" maxlength="120"'],
        ['type' => 'select', 'name' => 'parent_id', 'label' => 'Parent Category', 'options' => $parentOptions],
        [
            'type' => 'custom',
            'html' => '<small style="color:#777;">Leave parent empty to create a top-level category.</small>'
        ]
    ],
];

$formData = $_SESSION['old_input'] ?? $category;
include __DIR__ . '/general_form.php';

