<?php
require_once __DIR__ . '/../models/MemberModel.php';
require_once __DIR__ . '/../models/MembershipModel.php';
require_once __DIR__ . '/../models/VerificationTokenModel.php';
require_once __DIR__ . '/ShippingController.php';
require_once __DIR__ . '/WalletController.php';
require_once __DIR__ . '/OrderController.php';
require_once __DIR__ . '/WishlistController.php';

class ProfileController
{
    private $memberModel;
    private $membershipModel;
    private $tokenModel;
    private $shippingController;
    private $walletController;
    private $orderController;
    private $wishlistController;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if user is logged in
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            exit();
        }
        
        $this->memberModel = new MemberModel();
        $this->membershipModel = new MembershipModel();
        $this->tokenModel = new VerificationTokenModel();
        $this->shippingController = new ShippingController();
        $this->walletController = new WalletController();
        $this->orderController = new OrderController();
        $this->wishlistController = new WishlistController();
    }

    /**
     * Main entry point - handles all actions
     */
    public function handleRequest()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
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
                    $this->redirect('view', 'tab=profile');
                }
                break;
            case 'change-email':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processChangeEmail();
                } else {
                    $this->redirect('view', 'tab=profile');
                }
                break;
            case 'verify-new-email':
                $this->verifyNewEmail();
                break;
            case 'shipping':
                $this->shippingController->handleRequest();
                break;
            case 'wallet':
                $this->walletController->handleRequest();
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

        // Get order history data (inluding stats and orders)
        $orderHistoryData =$this->orderController->getMemberOrderHistoryData($_SESSION['member_id']);
        $recentOrders = $orderHistoryData['orders'];  
        $orderStats = $orderHistoryData['stats'];
        
        // Get wishlist data
        $wishlistData = $this->wishlistController->getWishlistData($_SESSION['member_id']);
        
        require_once __DIR__ . '/../views/profile_view.php';
    }

    /**
     * Process profile update
     */
    private function processUpdate()
    {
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
                $this->redirect('view', 'tab=profile');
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
        
        $this->redirect('view', 'tab=profile');
    }

    /**
     * Process email change request
     */
    private function processChangeEmail()
    {
        $newEmail = trim($_POST['new_email'] ?? '');
        $password = $_POST['password'] ?? '';
        $isAjax = isset($_POST['ajax']) && $_POST['ajax'] === '1';
        
        $errors = [];

        try {
            // Get current user
            $user = $this->memberModel->findById($_SESSION['member_id']);
            
            if (!$user) {
                throw new Exception('User not found');
            }

            // Validate password
            if (empty($password)) {
                $errors['password'] = 'Password is required';
            } elseif (!$this->memberModel->verifyPassword($password, $user['password'])) {
                $errors['password'] = 'Incorrect password';
            }

            // Validate new email
            if (empty($newEmail)) {
                $errors['new_email'] = 'New email is required';
            } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $errors['new_email'] = 'Invalid email format';
            } elseif (strtolower($newEmail) === strtolower($user['email'])) {
                $errors['new_email'] = 'New email cannot be the same as your current email';
            } else {
                // Check if email already exists
                $existingMember = $this->memberModel->findByEmail($newEmail);
                if ($existingMember) {
                    $errors['new_email'] = 'This email is already registered';
                }
            }

            if (!empty($errors)) {
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'message' => implode(' | ', array_values($errors)),
                        'errors' => $errors
                    ]);
                    exit;
                }
                
                $_SESSION['errors'] = $errors;
                $_SESSION['errorMessage'] = implode(' | ', array_values($errors));
                $this->redirect('view', 'tab=profile');
                return;
            }

            // Create verification token with new email stored
            $token = $this->tokenModel->create($_SESSION['member_id'], 'email_verification', 60); // 1 hour expiry
            
            // Store new email in session temporarily (will be used during verification)
            $_SESSION['pending_email_change'] = [
                'new_email' => $newEmail,
                'token' => $token,
                'member_id' => $_SESSION['member_id']
            ];

            // Send verification email to new email address
            $this->sendEmailChangeVerification($newEmail, $user['name'], $token);

            $successMessage = "A verification link has been sent to {$newEmail}. Please check your inbox and click the link to confirm your new email address.";
            
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => $successMessage
                ]);
                exit;
            }
            
            unset($_SESSION['errors']);
            $_SESSION['successMessage'] = $successMessage;
            
        } catch (Exception $e) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ]);
                exit;
            }
            $_SESSION['errorMessage'] = $e->getMessage();
        }
        
        $this->redirect('view', 'tab=profile');
    }

    /**
     * Verify new email from link
     */
    private function verifyNewEmail()
    {
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            $_SESSION['errorMessage'] = 'Invalid verification link';
            $this->redirect('view', 'tab=profile');
            return;
        }

        try {
            // Verify token
            $memberId = $this->tokenModel->verify($token);
            
            if (!$memberId) {
                $_SESSION['errorMessage'] = 'Invalid or expired verification link. Please request a new email change.';
                $this->redirect('view', 'tab=profile');
                return;
            }

            // Check if we have pending email change
            if (!isset($_SESSION['pending_email_change']) || 
                $_SESSION['pending_email_change']['token'] !== $token ||
                $_SESSION['pending_email_change']['member_id'] != $memberId) {
                $_SESSION['errorMessage'] = 'Email change request not found or expired. Please try again.';
                $this->redirect('view', 'tab=profile');
                return;
            }

            $newEmail = $_SESSION['pending_email_change']['new_email'];

            // Double-check email is still available
            $existingMember = $this->memberModel->findByEmail($newEmail);
            if ($existingMember && $existingMember['member_id'] != $memberId) {
                $_SESSION['errorMessage'] = 'This email is no longer available';
                unset($_SESSION['pending_email_change']);
                $this->redirect('view', 'tab=profile');
                return;
            }

            // Update email
            $result = $this->memberModel->updateProfile($memberId, ['email' => $newEmail]);

            if ($result) {
                // Update session
                $_SESSION['member_email'] = $newEmail;
                if (isset($_SESSION['user_data'])) {
                    $_SESSION['user_data']['email'] = $newEmail;
                }
                
                unset($_SESSION['pending_email_change']);
                $_SESSION['successMessage'] = 'Your email has been successfully changed to ' . $newEmail;
            } else {
                $_SESSION['errorMessage'] = 'Failed to update email. Please try again.';
            }

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        $this->redirect('view', 'tab=profile');
    }

    /**
     * Send email change verification email
     */
    private function sendEmailChangeVerification($newEmail, $name, $token)
    {
        require_once __DIR__ . '/../../vendor/autoload.php';
        $emailConfig = require __DIR__ . '/../config/email.php';
        
        $baseUrl = 'http://localhost/earth_grocer';
        $link = "{$baseUrl}/index.php?controller=profile&action=verify-new-email&token={$token}";

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $subject = 'Verify Your New Email Address - Earth Grocer';
            $body = "<h2>Hello {$name},</h2>
                    <p>You requested to change your email address to this address.</p>
                    <p>Please click the button below to confirm this change:</p>
                    <p><a href='{$link}' style='background: #4CAF50; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold;'>Confirm New Email</a></p>
                    <p>Or copy this link: {$link}</p>
                    <p><strong>This link will expire in 1 hour.</strong></p>
                    <p>If you didn't request this change, please ignore this email.</p>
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
            $mail->addAddress($newEmail);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();
        } catch (Exception $e) {
            error_log("Email change verification could not be sent to {$newEmail}. Error: {$mail->ErrorInfo}");
        }
    }

    /**
     * Redirect to a specific action
     */
    private function redirect($action, $params = '')
    {
        $url = "index.php?controller=profile&action=" . $action;
        if ($params) {
            $url .= "&" . $params;
        }
        header("Location: " . $url);
        exit;
    }
}
?>
