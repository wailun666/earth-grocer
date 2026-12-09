<?php

$formConfig = [
    'title'       => 'Create New Admin User',
    'action'      => 'index.php?controller=admin&action=admin_create',
    'back_url'    => 'index.php?controller=admin&action=admin_list',
    'submit_text' => 'Create Admin Account',
    'hidden_fields' => [
        'password' => 'VillageGrocer123'
    ],

    'scripts' => [
        'name' => 'letters',       
        'phone_number' => 'numbers' 
    ],

    'fields' => [
        [
            'type'     => 'text',
            'name'     => 'name',
            'label'    => 'Full Name',
            'required' => true,
            'attr'     => 'id="fullNameInput"'
        ],
        [
            'type'     => 'select',
            'name'     => 'gender',
            'label'    => 'Gender',
            'required' => true,
            'options'  => [
                ''       => '-- Select Gender --',
                'Male'   => 'Male',
                'Female' => 'Female',
            ]
        ],
        [
            'type'     => 'select',
            'name'     => 'role',
            'label'    => 'Role',
            'required' => true,
            'options'  => $adminRoles
        ],
        [
            'type'  => 'phone',
            'name'  => 'phone_number',
            'label' => 'Phone Number',
            'required' => true,
            'hint' => 'Do not include country code in the text box',
            'attr'     => 'oninput="if(this.value.length > 12) this.value = this.value.slice(0, 12);"'
        ],

        [
            'type'     => 'email',
            'name'     => 'email',
            'label'    => 'Email (Used for Login)',
            'required' => true,
            'hint'     => 'Must contain @ symbol'
        ],
        [
            'type'     => 'text', 
            'name'     => 'username',
            'label'    => 'Username (Auto-Generated)',
            'attr'     => 'readonly id="usernameInput" style="background-color: #f1f5f9; cursor: not-allowed;"',
            'value'    => 'Will be generated automatically'
        ],

        [
            'type' => 'custom',
            'html' => '
                <div class="input-group">
                    <label>Default Password</label>
                    <input type="text" value="VillageGrocer123" readonly style="background: #e8f5e9; color: #2d3748; cursor: not-allowed;">
                    <small class="field-hint" style="color:#2b6cb0; font-weight:bold;">
                        Please inform the admin user to change this immediately after first login.
                    </small>
                </div>
            '
        ],
        [
            'type' => 'custom',
            'html' => "
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const nameInput = document.getElementById('fullNameInput');
                    const usernameInput = document.getElementById('usernameInput');

                    if(nameInput) {
                        nameInput.addEventListener('input', function() {
                            const fullName = this.value;
                            if (!fullName) {
                                usernameInput.value = '';
                                return;
                            }

                            const initials = fullName.split(' ')
                                .map(n => n[0])
                                .join('')
                                .toLowerCase();
                        
                            // Logic: Use initials if available, else full name without spaces
                            const baseUsername = initials.length > 0 ? initials : fullName.replace(/\s/g, '').toLowerCase();
                            
                            // Generate random number
                            const randomNumber = Math.floor(100 + Math.random() * 900); 
                            
                            usernameInput.value = baseUsername + randomNumber;
                        });
                    }
                });
            </script>
            "
        ]
    ]
];

$formData = $_SESSION['old_input'] ?? [];

include __DIR__ . '/general_form.php'; 

unset($_SESSION['old_input']);
unset($_SESSION['errors']);
unset($_SESSION['errorMessage']); 
unset($_SESSION['successMessage']);
?>