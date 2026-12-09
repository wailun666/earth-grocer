<?php

// Convert database paths (public/images/...) to absolute web paths (/earth_grocer/public/images/...)
$imageOpenPreview = '';
if ($isEdit && !empty($level['image_open'])) {
    $imageOpenPreview = '/earth_grocer/' . $level['image_open'];
}

$imageClosedPreview = '';
if ($isEdit && !empty($level['image_closed'])) {
    $imageClosedPreview = '/earth_grocer/' . $level['image_closed'];
}

$formConfig = [
    'title' => $isEdit ? 'Edit Membership Level' : 'Add New Membership Level',
    'action' => 'index.php?controller=membershipLevel&action=' . ($isEdit ? 'level_update' : 'level_create'),
    'back_url' => 'index.php?controller=membershipLevel&action=level_list',
    'submit_text' => $isEdit ? 'Update Level' : 'Create Level',
    'hidden_fields' => $isEdit ? ['level_id' => $level['level_id']] : [],
    'enctype' => 'multipart/form-data',
    'fields' => [
        ['type' => 'text', 'name' => 'level_name', 'label' => 'Level Name*', 'required' => true, 'attr' => 'placeholder="e.g., Seed, Sprout, Bloom"'],
        ['type' => 'number', 'name' => 'min_spend', 'label' => 'Minimum Spend (RM)*', 'required' => true, 'attr' => 'placeholder="0.00" step="0.01" min="0"'],
        ['type' => 'textarea', 'name' => 'benefits', 'label' => 'Benefits*', 'required' => true, 'attr' => 'placeholder="Describe the benefits for this level..." rows="5"'],
        ['type' => 'file', 'name' => 'image_open', 'label' => 'Image Open (Blinking - Open Eye)', 'attr' => 'accept="image/*"', 'preview' => $imageOpenPreview, 'hint' => 'Upload image for open eye state'],
        ['type' => 'file', 'name' => 'image_closed', 'label' => 'Image Closed (Blinking - Closed Eye)', 'attr' => 'accept="image/*"', 'preview' => $imageClosedPreview, 'hint' => 'Upload image for closed eye state'],
    ],
    'scripts' => []
];

// Use session only if it matches current context, otherwise use level data
$formData = $_SESSION['old_input'] ?? $level;
include __DIR__ . '/general_form.php';
