<?php
require_once __DIR__ . '/../models/MemberModel.php';
require_once __DIR__ . '/../models/MembershipModel.php';
require_once __DIR__ . '/../models/VerificationTokenModel.php';
require_once __DIR__ . '/ShippingController.php';
require_once __DIR__ . '/WalletController.php';

class MemberController
{
    private $memberModel;
    private $membershipModel;
    private $shippingController;
    private $walletController;
    private $tokenModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if user is logged in (either customer or CMS admin)
        if (!isset($_SESSION['member_id']) && !isset($_SESSION['admin'])) {
            // If accessing customer management, redirect to CMS admin login
            $action = $_GET['action'] ?? '';
            if (in_array($action, ['customer_list', 'customer_add', 'customer_edit', 'customer_create', 'customer_update', 'customer_deactivate', 'customer_activate', 'customer_update_email'])) {
                header('Location: index.php?controller=auth&action=cms_login');
            } else {
                // For profile actions, redirect to customer login
                header('Location: auth.php?action=login');
            }
            exit();
        }
        
        $this->memberModel = new MemberModel();
        $this->membershipModel = new MembershipModel();
        $this->shippingController = new ShippingController();
        $this->walletController = new WalletController();
        $this->tokenModel = new VerificationTokenModel();
    }

    /**
     * Main entry point - handles all actionsse
     */
    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'view';

        switch ($action) {
            case 'view':
                $this->showProfile();
                break;
            case 'update':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processUpdate();
                } else {
                    $this->redirect('view');
                }
                break;
            case 'change-password':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processChangePassword();
                } else {
                    $this->redirect('view', 'tab=password');
                }
                break;
            case 'shipping':
                $this->shippingController->handleRequest();
                break;
            case 'wallet':
                $this->walletController->handleRequest();
                break;
            case 'renew_membership':
                $this->renewMembership();
                break;
            case 'customer_list':
                $this->listCustomers();
                break;
            case 'customer_add':
                $this->showAddCustomerForm();
                break;
            case 'customer_edit':
                $this->showEditCustomerForm();
                break;
            case 'customer_create':
                $this->createCustomer();
                break;
            case 'customer_update':
                $this->updateCustomer();
                break;

            case 'customer_deactivate':
                $this->deactivateCustomer();
                break;
            case 'customer_activate':
                $this->activateCustomer();
                break;
            case 'customer_update_email':
                $this->updateCustomerEmail();
                break;
            default:
                $this->redirect('view');
        }
    }

    /**
     * Show profile page
     */
    public function showProfile()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        // Get user data
        $userData = $this->memberModel->findById($_SESSION['member_id']);
        if ($userData) {
            $_SESSION['user_data'] = $userData;
        }
        
        // Get membership details
        $membershipData = $this->membershipModel->getMembershipDetails($_SESSION['member_id']);
        
        // Get shipping addresses
        $shippingAddresses = $this->shippingController->getAddresses();
        
        // Get wallet data
        $walletData = $this->walletController->getWalletData($_SESSION['member_id']);
        
        require_once __DIR__ . '/../views/profile_view.php';
    }

    /**
     * Process profile update
     */
    private function processUpdate()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        $countryCode = $_POST['country_code'] ?? '+60';
        $phoneNumber = $_POST['phone_number'] ?? '';
        $fullPhoneNumber = $countryCode . $phoneNumber;
        
        $updateData = [
            'name' => $_POST['name'] ?? '',
            'phone_number' => $fullPhoneNumber,
            'date_of_birth' => !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null,
            'gender' => !empty($_POST['gender']) ? $_POST['gender'] : null
        ];

        // Store old input
        $_SESSION['old_input'] = [
            'name' => $updateData['name'],
            'phone_number' => $phoneNumber,
            'country_code' => $countryCode,
            'date_of_birth' => $updateData['date_of_birth'],
            'gender' => $updateData['gender']
        ];
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($updateData['name'])) {
                $_SESSION['errors']['name'] = 'Name is required';
            } elseif (!preg_match("/^[A-Za-z ]+$/", $updateData['name'])) {
                $_SESSION['errors']['name'] = 'Name can only contain letters and spaces';
            }
            
            if (strlen($phoneNumber) < 9 || strlen($phoneNumber) > 12) {
                $_SESSION['errors']['phone_number'] = 'Phone number must be between 9-12 digits';
            } else {
                // Check if phone number is already registered by another member
                $existingMember = $this->memberModel->findByPhone($fullPhoneNumber);
                if ($existingMember && $existingMember['member_id'] != $_SESSION['member_id']) {
                    $_SESSION['errors']['phone_number'] = 'Phone number already registered by another member';
                }
            }
            
            // Validate age
            if ($updateData['date_of_birth'] && !$this->memberModel->validateAge($updateData['date_of_birth'])) {
                $_SESSION['errors']['date_of_birth'] = 'You must be between 18 and 100 years old';
            }

            if (!empty($_SESSION['errors'])) {
                $this->redirect('view', 'tab=profile');
                return;
            }
            
            // Handle profile picture upload
            $this->handleProfilePictureUpload($updateData);
            
            $result = $this->memberModel->updateProfile($_SESSION['member_id'], $updateData);
            
            if ($result) {
                $_SESSION['successMessage'] = 'Profile updated successfully!';
                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
            } else {
                $_SESSION['errorMessage'] = 'Failed to update profile';
            }
            
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }
        
        $this->redirect('view', 'tab=profile');
    }

    /**
     * Handle profile picture upload
     */
    private function handleProfilePictureUpload(&$updateData)
    {
        if (!isset($_FILES['profile_picture']) || empty($_FILES['profile_picture']['name'])) {
            return;
        }
        
        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['errorMessage'] = "Upload error: " . $_FILES['profile_picture']['error'];
            return;
        }
        
        $uploadDir = __DIR__ . '/../../public/images/member/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Delete old profile pictures for this member
        $oldFiles = glob($uploadDir . 'profile_' . $_SESSION['member_id'] . '.*');
        foreach ($oldFiles as $oldFile) {
            if (file_exists($oldFile)) {
                unlink($oldFile);
            }
        }
        
        $fileExtension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $fileName = 'profile_' . $_SESSION['member_id'] . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
            $_SESSION['errorMessage'] = "Failed to upload profile picture. Please try again.";
            return;
        }
        
        // Verify image using getimagesize
        $check = getimagesize($uploadPath);
        
        if ($check === false) {
            unlink($uploadPath);
            $_SESSION['errorMessage'] = "File is not a valid image.";
            return;
        }
        
        $mimeType = $check['mime'];
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (!in_array($mimeType, $allowedMimeTypes)) {
            unlink($uploadPath);
            $_SESSION['errorMessage'] = "Invalid image type: $mimeType. Allowed: JPG, PNG, GIF, WEBP";
            return;
        }
        
        $updateData['profile_picture'] = 'public/images/member/' . $fileName;
    }

    /**
     * Process password change
     */
    private function processChangePassword()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($currentPassword)) {
                $_SESSION['errors']['current_password'] = 'Current password is required';
            }
            if (empty($newPassword)) {
                $_SESSION['errors']['new_password'] = 'New password is required';
            } elseif (strlen($newPassword) < 6) {
                $_SESSION['errors']['new_password'] = 'Password must be at least 6 characters long';
            }
            if (empty($confirmPassword)) {
                $_SESSION['errors']['confirm_password'] = 'Confirm password is required';
            } elseif ($newPassword !== $confirmPassword) {
                $_SESSION['errors']['confirm_password'] = 'New passwords do not match';
            }

            if (!empty($_SESSION['errors'])) {
                $this->redirect('view', 'tab=password');
                return;
            }
            
            // Get current user data
            $userData = $this->memberModel->findById($_SESSION['member_id']);
            if (!$userData) {
                throw new Exception('User not found');
            }
            
            // Verify current password
            if (!$this->memberModel->verifyPassword($currentPassword, $userData['password'])) {
                throw new Exception('Current password is incorrect');
            }
            
            // Update password
            $result = $this->memberModel->updatePassword($_SESSION['member_id'], $newPassword);
            
            if ($result) {
                $_SESSION['successMessage'] = 'Password changed successfully!';
                unset($_SESSION['errors']);
            } else {
                $_SESSION['errorMessage'] = 'Failed to change password';
            }
            
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }
        
        $this->redirect('view', 'tab=password');
    }

    /**
     * List all customers (Admin)
     */
    public function listCustomers()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        require_once __DIR__ . '/../helpers/HtmlHelper.php';
        
        $filters = [
            'name' => $_GET['name'] ?? '',
            'email' => $_GET['email'] ?? '',
            'phone_number' => $_GET['phone_number'] ?? '',
            'date_start' => $_GET['date_start'] ?? '',
            'date_end' => $_GET['date_end'] ?? '',
            'email_status' => $_GET['email_status'] ?? '',
            'account_status' => $_GET['account_status'] ?? '',
            'include_trash' => true // Show both active and inactive members
        ];
        
        [$customers, $currentPage, $totalPages] = paginate($this->memberModel, $filters);

        require_once __DIR__ . '/../views/cms/customer_list.php';
    }

    /**
     * Show add customer form (Admin)
     */
    public function showAddCustomerForm()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        $customer = []; // Empty array for new customer
        $isEdit = false;
        require_once __DIR__ . '/../views/cms/customer_form.php';
    }

    /**
     * Show edit customer form (Admin)
     */
    public function showEditCustomerForm()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        $customerId = $_GET['id'] ?? null;
        
        if (!$customerId) {
            $_SESSION['errorMessage'] = 'Invalid member ID';
            header('Location: index.php?controller=member&action=customer_list');
            exit();
        }
        
        // Fetch customer data from model
        $customer = $this->memberModel->findById($customerId);
        
        if (!$customer) {
            $_SESSION['errorMessage'] = 'Member not found';
            header('Location: index.php?controller=member&action=customer_list');
            exit();
        }
        
        // Split phone number into country code and number
        $fullPhone = $customer['phone_number'] ?? '';
        $countryCodes = ['+60', '+65', '+62', '+63', '+66', '+84', '+95', '+673', '+855', '+856', 
                         '+81', '+82', '+86', '+852', '+853', '+886', '+91', '+92', '+977', '+94', 
                         '+880', '+960', '+975', '+98', '+964', '+962', '+961', '+965', '+966', 
                         '+971', '+974', '+968', '+973', '+972'];
        // Sort by length descending so longer codes match first (e.g. +852 before +8)
        usort($countryCodes, function($a, $b) { return strlen($b) - strlen($a); });
        
        $customer['country_code'] = '+60'; // Default
        foreach ($countryCodes as $code) {
            if (strpos($fullPhone, $code) === 0) {
                $customer['country_code'] = $code;
                $customer['phone_number'] = substr($fullPhone, strlen($code));
                break;
            }
        }
        
        // Only use session if editing same customer (to avoid overlap)
        $sessionMemberId = $_SESSION['old_input']['member_id'] ?? null;
        if ($sessionMemberId != $customer['member_id']) {
            unset($_SESSION['old_input'], $_SESSION['errors']);
        }
        
        $isEdit = true;
        require_once __DIR__ . '/../views/cms/customer_form.php';
    }

    /**
     * Create a new customer (Admin side)
     */
    public function createCustomer()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('customer_list');
            return;
        }

        $countryCode = $_POST['country_code'] ?? '+60';
        $phoneNumber = $_POST['phone_number'] ?? '';
        $fullPhoneNumber = $countryCode . $phoneNumber;
        
        // Store old input for sticky forms
        $_SESSION['old_input'] = [
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone_number' => $phoneNumber,
            'country_code' => $countryCode,
            'date_of_birth' => $_POST['date_of_birth'] ?? null,
            'gender' => $_POST['gender'] ?? null
        ];
        $_SESSION['errors'] = [];

        try {
            // Name validation
            if (empty($_POST['name'])) {
                $_SESSION['errors']['name'] = "Name is required";
            } elseif (!preg_match("/^[A-Za-z ]+$/", $_POST['name'])) {
                $_SESSION['errors']['name'] = "Name can only contain letters and spaces";
            }

            // Email validation
            if (empty($_POST['email'])) {
                $_SESSION['errors']['email'] = "Email is required";
            } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                $_SESSION['errors']['email'] = "Invalid email format";
            } elseif ($this->memberModel->findByEmail($_POST['email'])) {
                $_SESSION['errors']['email'] = "Email already registered";
            }

            // Password is optional when created by admin
            // Member will be asked to setup password on first login

            // Phone validation
            if (!empty($phoneNumber) && (strlen($phoneNumber) < 9 || strlen($phoneNumber) > 12)) {
                $_SESSION['errors']['phone_number'] = "Phone number must be between 9-12 digits";
            } elseif (!empty($phoneNumber)) {
                // Check if phone number is already registered
                $existingMember = $this->memberModel->findByPhone($fullPhoneNumber);
                if ($existingMember) {
                    $_SESSION['errors']['phone_number'] = "Phone number already registered";
                }
            }

            // Date of birth validation
            if (!empty($_POST['date_of_birth']) && !$this->memberModel->validateAge($_POST['date_of_birth'])) {
                $_SESSION['errors']['date_of_birth'] = "Member must be at least 18 years old";
            }

            // Stop if there are validation errors
            if (!empty($_SESSION['errors'])) {
                $this->redirect('customer_add');
                return;
            }

            // Create member
            $memberId = $this->memberModel->create([
                'name' => $_POST['name'],
                'email' => $_POST['email'],
                'password' => null, // Password will be set on first login
                'phone_number' => $fullPhoneNumber,
                'date_of_birth' => $_POST['date_of_birth'] ?? null,
                'gender' => $_POST['gender'] ?? null,
                'profile_picture' => null
            ]);

            // Initialize membership
            $this->membershipModel->initializeMembership($memberId);

            // Send welcome email with setup password link
            $token = $this->tokenModel->create($memberId, 'password_reset', 24 * 60); // 24 hours expiry
            $this->sendWelcomeEmail($_POST['email'], $_POST['name'], $token);

            // Clear form data
            unset($_SESSION['old_input']);
            unset($_SESSION['errors']);
            
            $_SESSION['successMessage'] = "Member created successfully. A welcome email with setup instructions has been sent to {$_POST['email']}.";
            $this->redirect('customer_list');

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('customer_add');
        }
    }

    /**
     * Update customer (Admin)
     */
    public function updateCustomer()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('customer_list');
            return;
        }

        $memberId = $_POST['member_id'] ?? '';
        $countryCode = $_POST['country_code'] ?? '+60';
        $phoneNumber = $_POST['phone_number'] ?? '';
        $fullPhoneNumber = $countryCode . $phoneNumber;
        
        // Store old input for sticky forms
        $_SESSION['old_input'] = [
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone_number' => $phoneNumber,
            'country_code' => $countryCode,
            'date_of_birth' => $_POST['date_of_birth'] ?? null,
            'gender' => $_POST['gender'] ?? null,
            'member_id' => $memberId
        ];
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($_POST['name'])) {
                $_SESSION['errors']['name'] = "Name is required";
            } elseif (!preg_match("/^[A-Za-z ]+$/", $_POST['name'])) {
                $_SESSION['errors']['name'] = "Name can only contain letters and spaces";
            }

            if (empty($_POST['email'])) {
                $_SESSION['errors']['email'] = "Email is required";
            } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                $_SESSION['errors']['email'] = "Invalid email format";
            }

            // Check if email is already used by another member
            $existingMember = $this->memberModel->findByEmail($_POST['email']);
            if ($existingMember && $existingMember['member_id'] != $memberId) {
                $_SESSION['errors']['email'] = "Email already registered to another member";
            }

            // Phone validation
            if (!empty($phoneNumber) && (strlen($phoneNumber) < 9 || strlen($phoneNumber) > 12)) {
                $_SESSION['errors']['phone_number'] = "Phone number must be between 9-12 digits";
            } elseif (!empty($phoneNumber)) {
                // Check if phone number is already registered by another member
                $existingPhoneMember = $this->memberModel->findByPhone($fullPhoneNumber);
                if ($existingPhoneMember && $existingPhoneMember['member_id'] != $memberId) {
                    $_SESSION['errors']['phone_number'] = "Phone number already registered to another member";
                }
            }

            // Date of birth validation
            if (!empty($_POST['date_of_birth']) && !$this->memberModel->validateAge($_POST['date_of_birth'])) {
                $_SESSION['errors']['date_of_birth'] = "Member must be at least 18 years old";
            }

            // Stop if there are validation errors
            if (!empty($_SESSION['errors'])) {
                $this->redirect('customer_edit', 'id=' . $memberId);
                return;
            }

            // Update member
            $updateData = [
                'name' => $_POST['name'],
                'phone_number' => $fullPhoneNumber,
                'date_of_birth' => $_POST['date_of_birth'] ?? null,
                'gender' => $_POST['gender'] ?? null
            ];

            // Only update email if it changed (to avoid unique constraint issues)
            $currentMember = $this->memberModel->findById($memberId);
            if ($currentMember['email'] !== $_POST['email']) {
                $updateData['email'] = $_POST['email'];
            }

            $result = $this->memberModel->updateProfile($memberId, $updateData);

            if ($result) {
                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
                $_SESSION['successMessage'] = "Member updated successfully.";
            } else {
                $_SESSION['errorMessage'] = "Failed to update member.";
            }

            $this->redirect('customer_list');

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('customer_list');
        }
    }



    /**
     * Deactivate member (soft delete - set trash = true)
     */
    public function deactivateCustomer()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        $memberId = $_GET['id'] ?? '';

        if (empty($memberId)) {
            $_SESSION['errorMessage'] = "Invalid member ID.";
            $this->redirect('customer_list');
            return;
        }

        try {
            $result = $this->memberModel->softDelete($memberId);
            
            if ($result) {
                $_SESSION['successMessage'] = "Member deactivated successfully.";
            } else {
                $_SESSION['errorMessage'] = "Failed to deactivate member.";
            }

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        $this->redirect('customer_list');
    }

    /**
     * Activate member (restore - set trash = false)
     */
    public function activateCustomer()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        $memberId = $_GET['id'] ?? '';

        if (empty($memberId)) {
            $_SESSION['errorMessage'] = "Invalid member ID.";
            $this->redirect('customer_list');
            return;
        }

        try {
            $result = $this->memberModel->restore($memberId);
            
            if ($result) {
                $_SESSION['successMessage'] = "Member activated successfully.";
            } else {
                $_SESSION['errorMessage'] = "Failed to activate member.";
            }

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        $this->redirect('customer_list');
    }

    /**
     * Update customer email and resend verification
     */
    public function updateCustomerEmail()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $memberId = $_POST['member_id'] ?? '';
        $newEmail = $_POST['new_email'] ?? '';

        if (empty($memberId) || empty($newEmail)) {
            $_SESSION['errorMessage'] = "Missing required fields.";
            $this->redirect('customer_list');
            return;
        }

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['errorMessage'] = "Invalid email format.";
            $this->redirect('customer_edit', "id=$memberId");
            return;
        }

        // Check if email already exists
        $existing = $this->memberModel->findByEmail($newEmail);
        if ($existing && $existing['member_id'] != $memberId) {
            $_SESSION['errorMessage'] = "Email already registered to another member.";
            $this->redirect('customer_edit', "id=$memberId");
            return;
        }

        try {
            // Update email and reset verification
            $updateData = [
                'email' => $newEmail,
                'email_verified' => 0
            ];
            
            $result = $this->memberModel->updateProfile($memberId, $updateData);
            
            if (!$result) {
                throw new Exception("Failed to update member profile in database.");
            }

            // Generate new token
            require_once __DIR__ . '/../models/VerificationTokenModel.php';
            $tokenModel = new VerificationTokenModel();
            // Create token (default type is 'email_verification', expiry 1440 mins = 24 hours)
            $token = $tokenModel->create($memberId, 'email_verification', 1440);

            // Send Email
            if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
                require_once __DIR__ . '/../../vendor/autoload.php';
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                
                // SMTP Config
                $emailConfig = require __DIR__ . '/../config/email.php';
                
                // Use domain from server or config, fallback to localhost
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $baseUrl = $protocol . $host . '/earth_grocer';

                $mail->isSMTP();
                $mail->Host = $emailConfig['smtp_host'];
                $mail->SMTPAuth = true;
                $mail->Username = $emailConfig['smtp_username'];
                $mail->Password = $emailConfig['smtp_password'];
                $mail->SMTPSecure = $emailConfig['smtp_secure'];
                $mail->Port = $emailConfig['smtp_port'];

                $mail->setFrom($emailConfig['from_email'], $emailConfig['from_name']);
                $mail->addAddress($newEmail);

                $link = "{$baseUrl}/index.php?controller=auth&action=verify&token={$token}";
                $mail->isHTML(true);
                $mail->Subject = 'Email Verification - Earth Grocer';
                $mail->Body = "<h2>Hello,</h2>
                        <p>Your email address has been updated by our staff.</p>
                        <p>Please click the link below to verify your new email address:</p>
                        <p><a href='{$link}' style='background: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Verify Email</a></p>
                        <p>Or copy this link: {$link}</p>
                        <p>This link will expire in 24 hours.</p>";

                $mail->send();
            } else {
                 $_SESSION['warningMessage'] = "Email updated but failed to send verification email (Mailer not found).";
            }

            $_SESSION['successMessage'] = "Email updated and verification link sent to $newEmail.";

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error updating email: " . $e->getMessage();
        }

        $this->redirect('customer_edit', "id=$memberId");
    }

    /**
     * Renew membership for another year
     */
    private function renewMembership()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        try {
            $result = $this->membershipModel->renewMembership($_SESSION['member_id']);
            
            if ($result) {
                $_SESSION['successMessage'] = "Membership renewed successfully! Your membership is now active for another year.";
            } else {
                $_SESSION['errorMessage'] = "Failed to renew membership. Please try again.";
            }
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }
        
        $this->redirect('view', 'tab=membership');
    }

    /**
     * Send welcome email to new customer created by admin
     */
    private function sendWelcomeEmail($email, $name, $token)
    {
        require_once __DIR__ . '/../../vendor/autoload.php';
        $emailConfig = require __DIR__ . '/../config/email.php';
        
        $baseUrl = 'http://localhost/earth_grocer';
        $link = "{$baseUrl}/index.php?controller=auth&action=setup-password&token={$token}";

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $subject = 'Welcome to Earth Grocer - Set Up Your Account';
            $body = "<h2>Welcome to Earth Grocer, {$name}!</h2>
                    <p>An account has been created for you at Earth Grocer.</p>
                    <p>To get started, please click the button below to set up your password:</p>
                    <p><a href='{$link}' style='background: #4CAF50; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold;'>Set Up My Account</a></p>
                    <p>Or copy this link: {$link}</p>
                    <p><strong>This link will expire in 24 hours.</strong></p>
                    <p>If you didn't expect this email, please ignore it.</p>
                    <br>
                    <p>Best regards,<br>The Earth Grocer Team</p>";

            $mail->isSMTP();
            $mail->Host = $emailConfig['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $emailConfig['smtp_username'];
            $mail->Password = $emailConfig['smtp_password'];
            $mail->SMTPSecure = $emailConfig['smtp_secure'];
            $mail->Port = $emailConfig['smtp_port'];

            $mail->setFrom($emailConfig['from_email'], $emailConfig['from_name']);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();
        } catch (Exception $e) {
            error_log("Welcome email could not be sent to {$email}. Error: {$mail->ErrorInfo}");
        }
    }

    /**
     * Redirect helper
     */
    private function redirect($action, $params = '')
    {
        // Determine controller based on action
        $controller = in_array($action, ['customer_list', 'customer_add', 'customer_create', 'customer_edit', 'customer_deactivate', 'customer_activate', 'customer_update_email']) 
            ? 'member' 
            : 'profile';
            
        $url = "index.php?controller=$controller&action=" . $action;
        if ($params) {
            $url .= "&" . $params;
        }
        header("Location: " . $url);
        exit;
    }
}
?>
