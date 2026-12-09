<?php

$formConfig = [
    'title' => 'Reply to Customer Review',
    'action' => 'index.php?controller=rating&action=rating_update',
    'back_url' => 'index.php?controller=rating&action=rating_list',
    'submit_text' => 'Save Admin Reply',
    'hidden_fields' => [
        'rating_id' => $rating->rating_id
    ],
    'fields' => [
        ['type' => 'readonly', 'name' => 'product_name', 'label' => 'Product Name', 'value' => $rating->product_name],
        ['type' => 'readonly', 'name' => 'customer_name', 'label' => 'Customer Name', 'value' => $rating->customer_name ?? 'Guest'],
        [
            'type' => 'custom', 
            'html' => '<div class="input-group">
                        <label>Customer Rating</label>
                        <div style="font-size: 1.5rem; color: #ffc107; background: #f9f9f9; padding: 10px; border-radius: 4px; border: 1px solid #ddd;">' 
                            . str_repeat('★', (int)$rating->rating_score) . str_repeat('☆', 5 - (int)$rating->rating_score) . 
                        '</div>
                      </div>'
        ],
        ['type' => 'textarea', 'name' => 'review_text', 'label' => 'Customer Review', 'value' => $rating->review_text, 'attr' => 'readonly style="background: #f5f5f5; border-color: #ddd;"'],
        [
            'type' => 'textarea', 
            'name' => 'admin_reply', 
            'label' => 'Your Response (Admin Reply)*', 
            'required' => true, 
            'attr' => 'placeholder="Write your professional response to the customer here..." rows="6"',
            'hint' => 'This reply will be visible to the customer on the product page.'
        ],
    ]
];
$formData = [
    'admin_reply' => $rating->admin_reply ?? ''
];

include __DIR__ . '/general_form.php';