<?php
require_once __DIR__ . '/../models/MemberModel.php';
require_once __DIR__ . '/../models/MembershipModel.php';
require_once __DIR__ . '/../models/VerificationTokenModel.php';
require_once __DIR__ . '/../models/AttemptsModel.php';
require_once __DIR__ . '/../models/RememberSessionModel.php';
require_once __DIR__ . '/../helpers/RecaptchaHelper.php';
require_once __DIR__ . '/../models/AdminModel.php';

class AuthController
{
    private $memberModel;
    private $membershipModel;
    private $tokenModel;
    private $loginAttemptModel;
    private $rememberModel;
    private $recaptcha;
    private $adminModel;

    public function __construct()
    {
        $this->memberModel = new MemberModel();
        $this->membershipModel = new MembershipModel();
        $this->tokenModel = new VerificationTokenModel();
        $this->loginAttemptModel = new AttemptsModel();
        $this->rememberModel = new RememberSessionModel();
        $this->recaptcha = new RecaptchaHelper();
        $this->adminModel = new AdminModel();
    }

    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'login';

        switch ($action) {
            case 'login':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processLogin();
                } else {
                    $this->showLogin();
                }
                break;
            case 'signup':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processSignup();
                } else {
                    $this->showSignup();
                }
                break;
            case 'verify':
                $this->processVerification();
                break;
            case 'forgot-password':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processForgotPassword();
                } else {
                    $this->showForgotPassword();
                }
                break;
            case 'reset-password':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processResetPassword();
                } else {
                    $this->showResetPassword();
                }
                break;
            case 'setup-password':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processSetupPassword();
                } else {
                    $this->showSetupPassword();
                }
                break;
            case 'success':
                $this->showSuccess();
                break;
            case 'logout':
                $this->logout();
                break;
            case 'cms_login':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->processCmsLogin();
                } else {
                    $this->showCmsLogin();
                }
                break;
            case 'cms_logout':
                $this->cmsLogout();
                break;
            default:
                $this->showLogin();
        }
    }

    /**
     * Show login page
     */
    public function showLogin()
    {
        $this->checkRememberMe();
        require_once __DIR__ . '/../views/login_view.php';
    }

    /**
     * Show signup page
     */
    public function showSignup()
    {
        require_once __DIR__ . '/../views/signup_view.php';
    }

    /**
     * Show forgot password page
     */
    public function showForgotPassword()
    {
        require_once __DIR__ . '/../views/forgot_password_view.php';
    }

    /**
     * Show reset password page
     */
    public function showResetPassword()
    {
        require_once __DIR__ . '/../views/reset_password_view.php';
    }

    /**
     * Show success page
     */
    public function showSuccess()
    {
        require_once __DIR__ . '/../views/success_view.php';
    }

    /**
     * Process login form submission
     */
    private function processLogin()
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

        $_SESSION['old_input'] = ['email' => $email];
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($email)) {
                $_SESSION['errors']['email'] = "Email is required";
            }
            if (empty($password)) {
                $_SESSION['errors']['password'] = "Password is required";
            }

            if (!empty($_SESSION['errors'])) {
                $this->redirect('login');
            }

            // Verify reCAPTCHA
            if (!$this->recaptcha->verify($recaptchaResponse, $_SERVER['REMOTE_ADDR'])) {
                throw new Exception("Please complete the reCAPTCHA verification");
            }

            // Find member
            $member = $this->memberModel->findByEmail($email);

            if (!$member) {
                $this->loginAttemptModel->log(null, false);
                throw new Exception("Invalid email or password");
            }

            // Check if password is not set (member created by admin)
            if ($member['password'] === null || empty($member['password'])) {
                // Store member info in session for setup password flow
                $_SESSION['setup_member_id'] = $member['member_id'];
                $_SESSION['setup_member_email'] = $member['email'];
                $_SESSION['setup_member_name'] = $member['name'];
                unset($_SESSION['old_input']);
                header("Location: index.php?controller=auth&action=setup-password");
                exit;
            }

            // Check if account is locked due to too many failed attempts
            if ($this->loginAttemptModel->isAccountLocked($member['member_id'])) {
                throw new Exception("Account is temporarily locked due to too many failed login attempts. Please try again in 15 minutes.");
            }

            // Verify password first
            if (!$this->memberModel->verifyPassword($password, $member['password'])) {
                $this->loginAttemptModel->log($member['member_id'], false);
                throw new Exception("Invalid email or password");
            }

            // Check if email is verified (only after password is correct)
            if (!$member['email_verified']) {
                // Generate verification token
                $token = $this->tokenModel->create($member['member_id']);
                $this->sendEmail($member['email'], $member['name'], $token, 'verify');

                $_SESSION['successMessage'] = "Verification link sent to your email. Please check your inbox.";
                unset($_SESSION['old_input']);
                $this->redirect('login');
                return;
            }

            // Log successful login
            $this->loginAttemptModel->log($member['member_id'], true);

            // Set session
            $_SESSION['member_id'] = $member['member_id'];
            $_SESSION['member_name'] = $member['name'];
            $_SESSION['member_email'] = $member['email'];
            $_SESSION['successMessage'] = "Welcome back, " . $member['name'] . "!";

            // Handle remember me
            if (!empty($_POST['remember_me'])) {
                $token = $this->rememberModel->create($member['member_id']);
                setcookie('remember_token', $token, time() + (30 * 86400), '/', '', false, true);
            }

            // Clear old input and errors
            unset($_SESSION['old_input']);
            unset($_SESSION['errors']);

            // Redirect to dashboard
            header("Location: index.php");
            exit;

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('login');
        }
    }

    /**
     * Shared helper method to create member account
     * @param array $data Member data from form
     * @param bool $autoVerify Whether to auto-verify email (true for admin, false for signup)
     * @param bool $requireRecaptcha Whether to validate reCAPTCHA
     * @return int Member ID
     * @throws Exception on validation or creation failure
     */
    private function createMemberAccount($data, $autoVerify = false, $requireRecaptcha = false)
    {
        // Extract and prepare data
        $countryCode = $data['country_code'] ?? '+60';
        $phoneNumber = $data['phone_number'] ?? '';
        $fullPhoneNumber = $countryCode . $phoneNumber;
        
        // Store old input for sticky forms
        $_SESSION['old_input'] = [
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? '',
            'phone_number' => $phoneNumber,
            'country_code' => $countryCode,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null
        ];
        $_SESSION['errors'] = [];

        // reCAPTCHA validation (only for public signup)
        if ($requireRecaptcha) {
            $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
            if (!$this->recaptcha->verify($recaptchaResponse, $_SERVER['REMOTE_ADDR'])) {
                $_SESSION['errors']['recaptcha'] = "Please complete the reCAPTCHA verification";
            }
        }

        // Name validation
        if (empty($data['name'])) {
            $_SESSION['errors']['name'] = "Name is required";
        } elseif (!preg_match("/^[A-Za-z ]+$/", $data['name'])) {
            $_SESSION['errors']['name'] = "Name can only contain letters and spaces";
        }

        // Email validation
        if (empty($data['email'])) {
            $_SESSION['errors']['email'] = "Email is required";
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['errors']['email'] = "Invalid email format";
        } elseif ($this->memberModel->findByEmail($data['email'])) {
            $_SESSION['errors']['email'] = "Email already registered";
        }

        // Password validation
        if (empty($data['password'])) {
            $_SESSION['errors']['password'] = "Password is required";
        } elseif (strlen($data['password']) < 6) {
            $_SESSION['errors']['password'] = "Password must be at least 6 characters";
        }

        // Phone validation
        if ($requireRecaptcha && empty($phoneNumber)) {
            $_SESSION['errors']['phone_number'] = "Phone number is required";
        } elseif (!empty($phoneNumber) && (strlen($phoneNumber) < 9 || strlen($phoneNumber) > 12)) {
            $_SESSION['errors']['phone_number'] = "Phone number must be between 9-12 digits";
        } elseif (!empty($phoneNumber)) {
            // Check if phone number is already registered
            $existingMember = $this->memberModel->findByPhone($fullPhoneNumber);
            if ($existingMember) {
                $_SESSION['errors']['phone_number'] = "Phone number already registered";
            }
        }

        // Date of birth validation
        if ($requireRecaptcha && empty($data['date_of_birth'])) {
            $_SESSION['errors']['date_of_birth'] = "Date of birth is required";
        } elseif (!empty($data['date_of_birth']) && !$this->memberModel->validateAge($data['date_of_birth'])) {
            $_SESSION['errors']['date_of_birth'] = "You must be between 18 and 100 years old to register";
        }

        // Stop if there are validation errors
        if (!empty($_SESSION['errors'])) {
            throw new Exception("Validation failed");
        }

        // Create member
        $memberId = $this->memberModel->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone_number' => $fullPhoneNumber,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'profile_picture' => null
        ]);

        // Auto-verify email if requested (admin-created customers)
        if ($autoVerify) {
            $this->memberModel->verifyEmail($memberId);
        }

        // Initialize membership
        $this->membershipModel->initializeMembership($memberId);

        // Handle profile picture upload (only for signup with file upload)
        if (isset($_FILES['profile_picture']) && !empty($_FILES['profile_picture']['name'])) {
            $this->handleProfilePictureUpload($memberId);
        }

        return $memberId;
    }

    /**
     * Handle profile picture upload
     */
    private function handleProfilePictureUpload($memberId)
    {
        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            return;
        }

        $uploadDir = __DIR__ . '/../../public/images/member/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileExtension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $fileName = 'profile_' . $memberId . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
            $check = getimagesize($uploadPath);
            
            if ($check !== false) {
                $mimeType = $check['mime'];
                $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (!in_array($mimeType, $allowedMimeTypes)) {
                    unlink($uploadPath);
                    $_SESSION['errors']['profile_picture'] = "Invalid image format. Allowed: JPG, PNG, GIF, WEBP";
                } else {
                    $profilePicture = 'public/images/member/' . $fileName;
                    $this->memberModel->updateProfile($memberId, ['profile_picture' => $profilePicture]);
                }
            } else {
                unlink($uploadPath);
                $_SESSION['errors']['profile_picture'] = "File is not a valid image.";
            }
        }
    }

    /**
     * Process signup form submission
     */
    private function processSignup()
    {
        try {
            // Create member account with email verification
            $memberId = $this->createMemberAccount($_POST, false, true);

            // Generate verification token
            $token = $this->tokenModel->create($memberId);

            // Send verification email
            $this->sendEmail($_POST['email'], $_POST['name'], $token, 'verify');

            // Clear form data
            unset($_SESSION['old_input']);
            unset($_SESSION['errors']);

            $_SESSION['successMessage'] = "Account created! Verification link sent to your email.";
            $this->redirect('login');

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('signup');
        }
    }

    /**
     * Process verification token
     */
    private function processVerification()
    {
        try {
            $token = $_GET['token'] ?? '';

            if (empty($token)) {
                throw new Exception("Invalid verification link");
            }

            // Verify token
            $memberId = $this->tokenModel->verify($token);

            if (!$memberId) {
                throw new Exception("Invalid or expired verification link");
            }

            // Mark email as verified
            $this->memberModel->verifyEmail($memberId);

            header("Location: index.php?controller=auth&action=success&type=verified");
            exit;

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('login');
        }
    }

    /**
     * Send email (verification or password reset)
     */
    private function sendEmail($email, $name, $token, $type)
    {
        require_once __DIR__ . '/../../vendor/autoload.php';
        $emailConfig = require __DIR__ . '/../config/email.php';
        
        // Use localhost for development
        $baseUrl = 'http://localhost/earth_grocer';

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            if ($type === 'verify') {
                $link = "{$baseUrl}/index.php?controller=auth&action=verify&token={$token}";
                $subject = 'Email Verification - Earth Grocer';
                $body = "<h2>Hello {$name},</h2>
                        <p>Thank you for signing up with Earth Grocer!</p>
                        <p>Please click the link below to verify your email address:</p>
                        <p><a href='{$link}' style='background: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Verify Email</a></p>
                        <p>Or copy this link: {$link}</p>
                        <p>This link will expire in 24 hours.</p>";
            } else {
                $link = "{$baseUrl}/index.php?controller=auth&action=reset-password&token={$token}";
                $subject = 'Password Reset - Earth Grocer';
                $body = "<h2>Hello {$name},</h2>
                        <p>You requested to reset your password.</p>
                        <p>Please click the link below to reset your password:</p>
                        <p><a href='{$link}' style='background: #f44336; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Reset Password</a></p>
                        <p>Or copy this link: {$link}</p>
                        <p>This link will expire in 5 minutes.</p>
                        <p>If you didn't request this, please ignore this email.</p>";
            }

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
            error_log("Email could not be sent. Error: {$mail->ErrorInfo}");
        }
    }

    /**
     * Process forgot password
     */
    private function processForgotPassword()
    {
        $email = $_POST['email'] ?? '';
        $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

        $_SESSION['old_input'] = ['email' => $email];
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($email)) {
                $_SESSION['errors']['email'] = "Email is required";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['errors']['email'] = "Invalid email format";
            }

            // Verify reCAPTCHA
            if (!$this->recaptcha->verify($recaptchaResponse, $_SERVER['REMOTE_ADDR'])) {
                $_SESSION['errorMessage'] = "Please complete the reCAPTCHA verification";
                $this->redirect('forgot-password');
                return;
            }

            if (!empty($_SESSION['errors'])) {
                $this->redirect('forgot-password');
                return;
            }

            $member = $this->memberModel->findByEmail($email);

            if (!$member) {
                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
                $_SESSION['successMessage'] = "If the email exists, a password reset link has been sent.";
                $this->redirect('forgot-password');
                return;
            }

            // Check if email was already sent in this session (prevent spam)
            if (isset($_SESSION['reset_email_sent']) && $_SESSION['reset_email_sent'] === $member['member_id']) {
                throw new Exception("Password reset link already sent. Please check your email.");
            }

            $token = $this->tokenModel->create($member['member_id'], 'password_reset', 5);
            $this->sendEmail($member['email'], $member['name'], $token, 'reset');

            unset($_SESSION['old_input']);
            unset($_SESSION['errors']);
            $_SESSION['reset_email_sent'] = $member['member_id'];
            $_SESSION['successMessage'] = "Password reset link sent to your email.";
            $this->redirect('forgot-password');

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('forgot-password');
        }
    }

    /**
     * Process reset password
     */
    private function processResetPassword()
    {
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($password)) {
                $_SESSION['errors']['password'] = "Password is required";
            } elseif (strlen($password) < 6) {
                $_SESSION['errors']['password'] = "Password must be at least 6 characters";
            }

            if (empty($confirmPassword)) {
                $_SESSION['errors']['confirm_password'] = "Please confirm your password";
            } elseif ($password !== $confirmPassword) {
                $_SESSION['errors']['confirm_password'] = "Passwords do not match";
            }

            if (!empty($_SESSION['errors'])) {
                header("Location: index.php?controller=auth&action=reset-password&token=" . urlencode($token));
                exit;
            }

            $memberId = $this->tokenModel->verify($token);

            if (!$memberId) {
                throw new Exception("Invalid or expired reset link");
            }

            $this->memberModel->updatePassword($memberId, $password);

            unset($_SESSION['reset_email_sent']);
            unset($_SESSION['errors']);
            header("Location: index.php?controller=auth&action=success&type=password");
            exit;

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $token = $token ?? '';
            header("Location: index.php?controller=auth&action=reset-password&token=" . urlencode($token));
            exit;
        }
    }

    /**
     * Show setup password page (for admin-created members)
     */
    public function showSetupPassword()
    {
        // Check if coming from email link with token
        $token = $_GET['token'] ?? '';
        
        if (!empty($token)) {
            // Verify token and get member ID
            $memberId = $this->tokenModel->verify($token);
            
            if ($memberId) {
                $member = $this->memberModel->findById($memberId);
                if ($member) {
                    // Set up session for password setup
                    $_SESSION['setup_member_id'] = $member['member_id'];
                    $_SESSION['setup_member_email'] = $member['email'];
                    $_SESSION['setup_member_name'] = $member['name'];
                    $_SESSION['setup_token'] = $token; // Keep token for verification after password set
                }
            } else {
                $_SESSION['errorMessage'] = "Invalid or expired setup link. Please contact support.";
                header('Location: index.php?controller=auth&action=login');
                exit;
            }
        }
        
        if (!isset($_SESSION['setup_member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            exit;
        }
        
        require_once __DIR__ . '/../views/setup_password_view.php';
    }

    /**
     * Process setup password (for admin-created members)
     */
    private function processSetupPassword()
    {
        if (!isset($_SESSION['setup_member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            exit;
        }

        $memberId = $_SESSION['setup_member_id'];
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $cameFromEmailLink = isset($_SESSION['setup_token']); // Check if came from email invitation

        $_SESSION['errors'] = [];

        try {
            // Password validation
            if (empty($password)) {
                $_SESSION['errors']['password'] = "Password is required";
            } elseif (strlen($password) < 6) {
                $_SESSION['errors']['password'] = "Password must be at least 6 characters long";
            }

            if (empty($confirmPassword)) {
                $_SESSION['errors']['confirm_password'] = "Confirm password is required";
            } elseif ($password !== $confirmPassword) {
                $_SESSION['errors']['confirm_password'] = "Passwords do not match";
            }

            if (!empty($_SESSION['errors'])) {
                header("Location: index.php?controller=auth&action=setup-password");
                exit;
            }

            // Update password
            $result = $this->memberModel->updatePassword($memberId, $password);

            if (!$result) {
                throw new Exception('Failed to set password. Please try again.');
            }

            // If came from email link, auto-verify the email (they clicked the link = email is verified)
            if ($cameFromEmailLink) {
                $this->memberModel->verifyEmail($memberId);
                
                // Clear setup session
                unset($_SESSION['setup_member_id']);
                unset($_SESSION['setup_member_email']);
                unset($_SESSION['setup_member_name']);
                unset($_SESSION['setup_token']);
                unset($_SESSION['errors']);

                $_SESSION['successMessage'] = "Account setup complete! You can now log in.";
            } else {
                // Old flow: came from login attempt, need to verify email separately
                $member = $this->memberModel->findById($memberId);
                $token = $this->tokenModel->create($memberId);
                $this->sendEmail($member['email'], $member['name'], $token, 'verify');

                // Clear setup session
                unset($_SESSION['setup_member_id']);
                unset($_SESSION['setup_member_email']);
                unset($_SESSION['setup_member_name']);
                unset($_SESSION['errors']);

                $_SESSION['successMessage'] = "Password set successfully! Please check your email to verify your account.";
            }
            
            header("Location: index.php?controller=auth&action=login");
            exit;

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            header("Location: index.php?controller=auth&action=setup-password");
            exit;
        }
    }


    private function checkRememberMe()
    {
        if (isset($_SESSION['member_id'])) {
            header("Location: index.php");
            exit;
        }

        if (isset($_COOKIE['remember_token'])) {
            $memberId = $this->rememberModel->verify($_COOKIE['remember_token']);
            if ($memberId) {
                $member = $this->memberModel->findById($memberId);
                if ($member) {
                    $_SESSION['member_id'] = $member['member_id'];
                    $_SESSION['member_name'] = $member['name'];
                    $_SESSION['member_email'] = $member['email'];
                    $newToken = $this->rememberModel->create($memberId);
                    setcookie('remember_token', $newToken, time() + (30 * 86400), '/', '', false, true);
                    header("Location: index.php");
                    exit;
                }
            }
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }

    private function logout()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        if (isset($_COOKIE['remember_token'])) {
            $this->rememberModel->delete($_COOKIE['remember_token']);
            setcookie('remember_token', '', time() - 3600, '/');
        }
        session_destroy();
        $this->redirect('login');
    }

    /**
     * Show CMS admin login page
     */
    private function showCmsLogin()
    {
        require_once __DIR__ . '/../views/cms/cms_login_view.php';
    }

    /**
     * Process CMS admin login
     */
    private function processCmsLogin()
    {
        $username = trim($_POST['username'] ?? ''); 
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $_SESSION['cms_error'] = 'Please enter both username and password.';
            $this->redirect('cms_login');
            return;
        }
        $adminUser = $this->adminModel->getAdminByUsername($username);

        if ($adminUser && password_verify($password, $adminUser->password)) {
            
            if (isset($adminUser->trash) && $adminUser->trash == 1) {
                $_SESSION['cms_error'] = 'Account deactivated. Please contact support.';
                $this->redirect('cms_login');
                return;
            }
            $_SESSION['admin'] = $adminUser->admin_id; 
            $_SESSION['admin_username'] = $adminUser->username; 
            $_SESSION['admin_role'] = $adminUser->role;

            header('Location: index.php?controller=dashboard&action=index');
            exit();

        } else {
            $_SESSION['cms_error'] = 'Invalid username or password.';
            $_SESSION['old_username'] = $username; 
            
            $this->redirect('cms_login');
        }
    }

    /**
     * CMS admin logout
     */
    private function cmsLogout()
    {
        if(!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        // Clear admin session
        unset($_SESSION['admin']);
        unset($_SESSION['admin_username']);
        
        // Destroy session
        session_destroy();
        
        // Redirect to CMS login
        $this->redirect('cms_login');
    }

    /**
     * Redirects to the appropriate authentication page based on context
     */
    private function redirect($action)
    {
        $isCmsContext = (strpos($_SERVER['PHP_SELF'], '/cms/') !== false);
        
        if (in_array($action, ['cms_login', 'cms_logout'])) {
            // CMS actions - check if already in cms directory
            if ($isCmsContext) {
                header("Location: index.php?controller=auth&action=" . $action);
            } else {
                header("Location: cms/index.php?controller=auth&action=" . $action);
            }
        } else {
            // Frontend actions
            if ($isCmsContext) {
                header("Location: ../index.php?controller=auth&action=" . $action);
            } else {
                header("Location: index.php?controller=auth&action=" . $action);
            }
        }
        exit;
    }
}
?>