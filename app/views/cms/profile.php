<?php
$requiresPasswordUpdate = $requiresPasswordUpdate ?? false;
$lastUpdated = isset($admin->updated_at) ? date('Y-m-d H:i', strtotime($admin->updated_at)) : 'Never';

$formConfig = [
    'title'       => 'My Admin Profile',
    'action'      => 'index.php?controller=admin&action=admin_update_profile',
    'submit_text' => 'Save Changes',

    'scripts' => [
        'name' => 'letters',       
        'phone_number' => 'numbers' 
    ],
    
    'fields' => [
        [
            'type' => 'custom',
            'html' => '
            <style>
                /* Layout Styles */
                .grid-row { display: flex; gap: 20px; }
                .grid-row > div, .grid-row > .input-group { flex: 1; min-width: 0; }
                
                /* Top Bar Styles */
                .top-action-bar {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    background: #f8fafc;
                    padding: 10px 15px;
                    border-radius: 6px;
                    border: 1px solid #edf2f7;
                    margin-bottom: 25px;
                }
                
                .logout-btn { 
                    background-color: #f56565; 
                    color: white; 
                    padding: 6px 14px; 
                    text-decoration: none; 
                    border-radius: 4px; 
                    font-weight: bold; 
                    font-size: 0.85em; 
                    transition: background 0.2s;
                    display: inline-flex;
                    align-items: center;
                    gap: 5px;
                }
                .logout-btn:hover { background-color: #c53030; }
                .update-info { font-size: 0.85em; color: #718096; font-weight: 500; }

                /* Section Headers */
                h3.form-section-title { 
                    color: #2b6cb0; 
                    border-left: 4px solid #2b6cb0; 
                    padding-left: 10px; 
                    margin: 30px 0 20px 0; 
                    font-size: 1.1em;
                }

                /* Inputs */
                input[readonly] { 
                    background-color: #edf2f7 !important; 
                    cursor: default; 
                    color: #4a5568; 
                }

                @media (max-width: 600px) { 
                    .grid-row { flex-direction: column; gap: 0; } 
                }
            </style>
            
            <div class="top-action-bar">
                <span class="update-info"><i class="fa fa-clock"></i> Last updated: '.$lastUpdated.'</span>
                
                <a href="index.php?controller=admin&action=admin_deactivate" 
                class="logout-btn" 
                style="background-color: #F44336;" 
                onclick="return confirm(\'Are you sure you want to forever deactivate your account? This action will log you out immediately.\')">
                    <i class="fa fa-user-times"></i> Deactivate Account
                </a>
            </div>

            <h3 class="form-section-title" style="margin-top:0;">Profile Details</h3>
            '
        ],
        [
            'type'  => 'text',
            'label' => 'Admin ID',
            'name'  => 'admin_id_display',
            'value' => $admin->admin_id,
            'attr'  => 'readonly'
        ],
        [
            'type'  => 'text',
            'label' => 'Username',
            'name'  => 'username_display',
            'value' => $admin->username ?? 'N/A',
            'attr'  => 'readonly'
        ],
        ['type' => 'custom', 'html' => '<div class="grid-row">'],
            [
                'type'     => 'text',
                'name'     => 'name',
                'label'    => 'Full Name',
                'value'    => $admin->name,
                'required' => true
            ],
            [
                'type'  => 'text',
                'label' => 'Gender',
                'name'  => 'gender_display',
                'value' => $admin->gender,
                'attr'  => 'readonly'
            ],
        ['type' => 'custom', 'html' => '</div>'],
        ['type' => 'custom', 'html' => '<div class="grid-row">'],
            [
                'type'     => 'email',
                'name'     => 'email',
                'label'    => 'Email',
                'value'    => $admin->email,
                'required' => true,
                'attr'     => 'id="emailInput"'
            ],
            ['type' => 'custom', 'html' => '<div class="grid-row">'],
          [
            'type'          => 'phone',
            'name'          => 'phone_number',
            'label'         => 'Phone Number',
            'value'         => $admin->phone_number, 
            'required'      => true,
            'attr'     => 'id="phoneInput" pattern="[0-9]{10,13}" title="Please enter between 10 and 13 digits."'
        ],
        ['type' => 'custom', 'html' => '</div>'],
        ['type' => 'custom', 'html' => '</div>'],
        [
            'type'  => 'text',
            'label' => 'Role',
            'name'  => 'role_display', 
            'value'=> $admin->role,
            'attr'  => 'readonly'
        ],

        [
            'type' => 'custom', 
            'html' => '<h3 style="color: #2b6cb0; border-left: 4px solid #2b6cb0; padding-left: 10px; margin: 30px 0 20px 0; font-size: 1.1em;">Change Password</h3>'
        ],
        
        ['type' => 'custom', 'html' => '<div class="form-grid">'],
            [
                'type' => 'password', 
                'name' => 'new_password', 
                'label' => 'New Password',
                'required' => $requiresPasswordUpdate, 
                'hint' => $requiresPasswordUpdate ? '<span style="color:#d32f2f">⚠ Security Alert: You must change your default password to proceed.</span>' : '',
                'attr' => 'id="newPassword" minlength="6" placeholder="' . ($requiresPasswordUpdate ? 'Enter new password' : 'Leave blank to keep current') . '"'
            ],
            [
                'type' => 'password', 
                'name' => 'confirm_password', 
                'label' => 'Confirm Password',
                'required' => $requiresPasswordUpdate,
                'attr' => 'id="confirmPassword" placeholder="Retype new password"'
            ],
        ['type' => 'custom', 'html' => '</div>'],
        [
            'type' => 'custom',
            'html' => "
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const newPass = document.getElementById('newPassword');
                const confPass = document.getElementById('confirmPassword');

                function validatePassword() {
                    // FIXED: Use escaped double quotes (\") or single quotes (') here
                    if (newPass.value !== confPass.value) {
                        confPass.setCustomValidity('Passwords Do Not Match');
                    } else {
                        confPass.setCustomValidity('');
                    }
                }

                if (newPass && confPass) {
                    newPass.addEventListener('input', validatePassword);
                    confPass.addEventListener('input', validatePassword);
                }
            });
            </script>
            "
        ]
    ]
];

include __DIR__ . '/general_form.php'; 
unset($_SESSION['old_input']);
unset($_SESSION['errors']);
unset($_SESSION['errorMessage']);
unset($_SESSION['successMessage']);
?>