<?php

$formConfig = [
    'title' => $isEdit ? 'Edit Promotion' : 'Add New Promotion',
    'action' => 'index.php?controller=promotion&action=' . ($isEdit ? 'edit_submit' : 'new_submit'),
    'back_url' => 'index.php?controller=promotion&action=list',
    'submit_text' => $isEdit ? 'Update Promotion' : 'Create Promotion',
    'hidden_fields' => $isEdit ? ['promotion_id' => $promotion['promotion_id']] : [],
    'enctype' => 'multipart/form-data',
    'fields' => [
        ['type' => 'text', 'name' => 'title', 'label' => 'Title*', 'required' => true, 'attr' => 'placeholder="Promotion Title"'],
        ['type' => 'file', 'name' => 'banner', 'label' => 'Banner*', 'required' => true, 'attr' => 'accept="image/*"', 'preview' => !empty($promotion['banner']) ? ('../public/images/banner/' .  $promotion['banner']) : ''],
        ['type' => 'textarea', 'name' => 'description', 'label' => 'Description*', 'attr' => 'placeholder="Promotion Description" rows="4"'],
        ['type' => 'select', 'name' => 'type', 'label' => 'Type*', 'required' => true, 'options' => ['Percentage' => 'Percentage (%)', 'Fixed' => 'Fixed Amount (RM)']],
        ['type' => 'number', 'name' => 'value', 'label' => 'Value*', 'required' => true, 'attr' => 'placeholder="Promotion Value" step="0.01" min="0"'],
        ['type' => 'number', 'name' => 'min_spend', 'label' => 'Minimum Spend*', 'required' => true, 'attr' => 'placeholder="Minimum Spend" step="0.01" min="0"'],
        ['type' => 'select', 'name' => 'category_id', 'label' => 'Product Category', 'options' => $categoryOptions],
        ['type' => 'text', 'name' => 'code', 'label' => 'Code', 'attr' => 'id="code-input" placeholder="Promotion Code (Leave empty if not applicable.)" title="Code can only contain letters and numbers"'],
        ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date', 'attr' => 'placeholder="Start Date (Leave blank for unlimited duration.)" min="' . date('Y-m-d') . '" ' . ($isEdit ? 'readonly' : '')],
        ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date', 'attr' => 'placeholder="End Date (Leave blank for unlimited duration.)" min="' . ($isEdit && $promotion['start_date'] ?? date('Y-m-d')) . '"'],
        ['type' => 'select', 'name' => 'trash', 'label' => 'Status*', 'required' => true, 'options' => ['false' => 'Active', 'true' => 'Deactivated']],
    ],
    'scripts' => ['code' => 'alphanumeric', 'value' => 'price', 'min_spend' => 'price']
];

// Use session only if it matches current context, otherwise use promotion data
$formData = $_SESSION['old_input'] ?? $promotion ?? [];
include __DIR__ . '/general_form.php';
?>

<script>

// if promotion only apply for one category, promo code is not needed. 
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.querySelector('#category_id');
    const codeInput = document.querySelector('#code');

    if (!categorySelect || !codeInput) return;

    console.log('hrere');
    
    const toggleTarget = codeInput.closest('.input-group') || codeInput;

    function toggleCategory() {
        if (categorySelect.value === '') { 
            toggleTarget.style.display = 'block';
        } else {
            toggleTarget.style.display = 'none';
            codeInput.value = '';
        }
    }

    // Initial state
    toggleCategory();

    // On change
    categorySelect.addEventListener('change', toggleCategory);
});
</script>
