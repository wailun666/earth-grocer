<?php

$emailField = [
    'type' => 'email', 
    'name' => 'email', 
    'label' => 'Email Address*', 
    'required' => true, 
    'attr' => 'placeholder="your@email.com"'
];

if ($isEdit) {
    $emailField['attr'] .= ' readonly style="background-color: #f5f5f5; cursor: not-allowed;"';
    $emailField['append_btn'] = '<button type="button" class="button secondary" onclick="openChangeEmailModal()" style="margin: 0; white-space: nowrap; height: 38px;">Change Email</button>';
}

$formConfig = [
    'title' => $isEdit ? 'Edit Member' : 'Add New Member',
    'action' => 'index.php?controller=member&action=' . ($isEdit ? 'customer_update' : 'customer_create'),
    'back_url' => 'index.php?controller=member&action=customer_list',
    'submit_text' => $isEdit ? 'Update Member' : 'Create Member',
    'info_message' => !$isEdit ? '<strong>Note:</strong> Member will be asked to setup their password and verify their email on first login.' : null,
    'hidden_fields' => $isEdit ? ['member_id' => $customer['member_id']] : [],
    'fields' => [
        ['type' => 'text', 'name' => 'name', 'label' => 'Full Name*', 'required' => true, 'attr' => 'placeholder="Your full name" pattern="[A-Za-z ]+" title="Name can only contain letters and spaces"'],
        $emailField,
        ['type' => 'phone', 'name' => 'phone_number', 'label' => 'Phone Number*', 'required' => true, 'attr' => 'placeholder="123456789" pattern="[0-9]{9,12}" title="Phone number must be between 9-12 digits"'],
        ['type' => 'select', 'name' => 'gender', 'label' => 'Gender', 'options' => ['' => '-- Select --', 'male' => 'Male', 'female' => 'Female', 'other' => 'Other']],
        ['type' => 'date', 'name' => 'date_of_birth', 'label' => 'Date of Birth*', 'required' => true],
    ],
    'scripts' => ['name' => 'letters', 'phone_number' => 'numbers']
];

if ($isEdit) {
    // Add modal for changing email
    $formConfig['after_form'] = '
        <div id="changeEmailModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
            <div class="modal-content" style="background: white; padding: 30px; border-radius: 8px; width: 100%; max-width: 400px; position: relative;">
                <span onclick="closeChangeEmailModal()" style="position: absolute; right: 20px; top: 15px; font-size: 24px; cursor: pointer;">&times;</span>
                <h3>Change Email Address</h3>
                <p style="margin-bottom: 20px; color: #666; font-size: 14px;">Changing the email will require the member to re-verify their new email address.</p>
                
                <form action="index.php?controller=member&action=customer_update_email" method="POST">
                    <input type="hidden" name="member_id" value="' . $customer['member_id'] . '">
                    <div class="input-group">
                        <label>New Email Address</label>
                        <input type="email" name="new_email" required placeholder="Enter new email">
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: flex-end;">
                        <button type="button" class="button secondary" onclick="closeChangeEmailModal()">Cancel</button>
                        <button type="submit" class="button">Update & Resend Link</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        function openChangeEmailModal() {
            document.getElementById("changeEmailModal").style.display = "flex";
        }
        function closeChangeEmailModal() {
            document.getElementById("changeEmailModal").style.display = "none";
        }
        // Close on click outside
        window.onclick = function(event) {
            var modal = document.getElementById("changeEmailModal");
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
        </script>
    ';
}

// Use session only if it matches current context, otherwise use customer data
$formData = $_SESSION['old_input'] ?? $customer;
include __DIR__ . '/general_form.php';
