<?php
require_once __DIR__ . '/../models/AdminModel.php';

class AdminController
{
    private $adminModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE)
            session_start();
        $this->adminModel = new AdminModel();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? 'admin_list'; 

        switch ($action) {
            // all backend portal
            case 'admin_list':
                $this->adminList();
                break;
            case 'admin_create':
                $this->adminCreate();
                break;
            case 'admin_profile': 
                $this->showProfile();
                break;
            case 'admin_update_profile': 
                $this->updateProfile();
                break;
            case 'admin_deactivate':
                $this->admin_deactivate();
                break;
            default:
                $this->adminList();
                break;
        }
    }
    private function adminList()
    {
        if(!isset($_SESSION['admin'])){
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        require_once __DIR__ . '/../helpers/HtmlHelper.php';
        $filters = [
            'username' => $_GET['username'] ?? '',
            'name'  => $_GET['name'] ?? '',
            'email' => $_GET['email'] ?? '',
            'role'  => $_GET['role'] ?? '',
            'status'   => $_GET['status'] ?? ''
        ];

        [$admins, $currentPage, $totalPages] = paginate($this->adminModel, $filters);

        require __DIR__ . '/../views/cms/admin_list.php';
    }

    //done validation
    private function adminCreate()
    {
        if(!isset($_SESSION['admin'])){
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $adminRoles = [
            'Super Admin' => 'Super Admin',
            'Accountant' => 'Accountant',
            'Cashier' => 'Cashier',
            'Warehouse Staff' => 'Warehouse Staff',
            'Store Manager' => 'Store Manager'
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            
            try {
                $name        = trim($_POST['name'] ?? '');
                $gender      = $_POST['gender'] ?? '';
                $role        = $_POST['role'] ?? '';
                $countryCode = $_POST['country_code'] ?? '+60'; 
                $phoneLocal  = trim($_POST['phone_number'] ?? '');
                $email       = trim($_POST['email'] ?? '');
                $rawUsername = trim($_POST['username'] ?? '');
                $password    = $_POST['password'] ?? 'VillageGrocer123'; 

                $fullPhone = $countryCode . $phoneLocal;

                if (empty($name)) {
                    throw new Exception("Full Name is required.");
                } elseif (preg_match('/[0-9]/', $name)) {
                    throw new Exception("Full Name cannot contain numbers.");
                } elseif (strlen($name) > 50) {
                    throw new Exception("Full Name cannot be longer than 50 characters.");
                }

                if (empty($fullPhone)) {
                    throw new Exception("Phone number is required.");
                } elseif (strlen($fullPhone) < 9 || strlen($fullPhone) > 13) {
                    throw new Exception("Phone number must be between 9 and 12 digits.");
                }

                if (empty($email)) {
                    throw new Exception("Email is required.");
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Invalid email format.");
                }

                if ($this->adminModel->isPhoneNumberExists($fullPhone)) {
                    throw new Exception("This Phone Number is already in use.");
                }
                if ($this->adminModel->isEmailExists($email)) {
                    throw new Exception("This Email is already registered by another admin.");
                }
                
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                if (empty($rawUsername) || $rawUsername === 'Will be generated automatically') {
                 
                    $words = explode(' ', $name);
                    $initials = '';
                    foreach ($words as $w) {
                        $initials .= strtolower($w[0] ?? '');
                    }
                    $base = !empty($initials) ? $initials : 'adm';
                    $rawUsername = $base . rand(100, 999);
                }

                $data = [
                    'name'                => $name,
                    'email'               => $email,
                    'phone_number'        => $fullPhone,
                    'role'                => $role,
                    'gender'              => $gender,
                    'username'            => $rawUsername, 
                    'password'            => $hashedPassword,
                    'is_default_password' => 1, 
                    'created_at'          => date('Y-m-d H:i:s')
                ];

                $newAdminId = $this->adminModel->createAdmin($data);
                $_SESSION['successMessage'] = "New Admin {$rawUsername}  created successfully!";

                header("Location: index.php?controller=admin&action=admin_list");
                exit;

            } catch (Exception $e) {
                $_SESSION['old_input'] = $_POST; 
                $_SESSION['errorMessage'] = $e->getMessage();

                header("Location: index.php?controller=admin&action=admin_create");
                exit;
            }
            
        } else {
            require __DIR__ . '/../views/cms/admin_add.php';
        }
    }


    private function showProfile()
    {

        if(!isset($_SESSION['admin'])){
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }
        
        $adminId = $_SESSION['admin'];
        $admin = $this->adminModel->getAdminById($adminId);

        if ($admin) {
            $rawPhone = $admin->phone_number ?? '';

            if (substr($rawPhone, 0, 3) === '+60') {
                $admin->country_code = '+60';         
                $admin->phone_number = substr($rawPhone, 3); 
            } 
            elseif (preg_match('/^(\+\d{1,3})(.*)$/', $rawPhone, $matches)) {
                $admin->country_code = $matches[1];
                $admin->phone_number = $matches[2];
            } 
            else {
                $admin->country_code = '+60';
                $admin->phone_number = $rawPhone;
            }
        }
        $requiresPasswordUpdate = $admin ? ($admin->is_default_password == 1) : false;
        $adminRoles = [
            'Super Admin' => 'Super Admin',
            'Accountant' => 'Accountant',
            'Cashier' => 'Cashier',
            'Warehouse' => 'Warehouse',
            'Store Manager' => 'Store Manager'
        ];

        require __DIR__ . '/../views/cms/profile.php';
    }

    private function updateProfile()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $adminId = $_SESSION['admin'];

        try {

            $currentAdmin = $this->adminModel->getAdminById($adminId);
            if (!$currentAdmin) {
                throw new Exception("Admin account not found.");
            }

            $name        = trim($_POST['name'] ?? '');
            $email       = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $role        = $_POST['role'] ?? $currentAdmin->role;
            $gender      = $_POST['gender'] ?? $currentAdmin->gender;
            $countryCode = $_POST['country_code'] ?? '+60';
            $localPhone  = trim($_POST['phone_number'] ?? '');
            $fullPhone   = !empty($localPhone) ? ($countryCode . $localPhone) : $currentAdmin->phone_number;

            $newPassword     = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            $dataToValidate = [
                'name' => $name,
                'email' => $email,
                'phone_number' => $localPhone, 
                'role' => $role,
                'gender'=> $gender
            ];
            
            $validationErrors = $this->validateProfileData($dataToValidate, $adminId);
            if (!empty($validationErrors)) {
                throw new Exception(implode(" ", $validationErrors));
            }

            $passwordUpdated = false;
            if (!empty($newPassword)) {
                if ($newPassword !== $confirmPassword) {
                    throw new Exception("New password and confirm password do not match.");
                }
                $passResult = $this->handlePasswordUpdate($adminId, $currentAdmin->is_default_password, $newPassword, $confirmPassword);
                
                if ($passResult !== true) {
                    throw new Exception("Password Update Failed: " . $passResult);
                }
                $passwordUpdated = true;
            }
            $profileUpdated = false;
            
            $updateData = [
                'name'         => $name,
                'email'        => $email,
                'phone_number' => $fullPhone,
                'role'         => $role,
                'gender'=> $gender
            ];

            if (
                $updateData['name'] !== $currentAdmin->name ||
                $updateData['email'] !== $currentAdmin->email ||
                $updateData['phone_number'] !== $currentAdmin->phone_number ||
                $updateData['role'] !== $currentAdmin->role ||
                $updateData['gender'] !== $currentAdmin->gender
            ) {
                if ($this->adminModel->updateAdminProfile($adminId, $updateData)) {
                    $profileUpdated = true;
                } else {
                    throw new Exception("Failed to update profile details. Email or Phone might already exist.");
                }
            }

            if (!$profileUpdated && !$passwordUpdated) {
                throw new Exception("No changes were made.");
            }

            $msgParts = [];
            if ($profileUpdated) $msgParts[] = "Profile details";
            if ($passwordUpdated) $msgParts[] = "Password";
            
            $_SESSION['successMessage'] = implode(" and ", $msgParts) . " updated successfully!";
            unset($_SESSION['old_input']);
            
            header("Location: index.php?controller=admin&action=admin_profile");
            exit;

        } catch (Exception $e) {

            $_SESSION['errorMessage'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            
            header("Location: index.php?controller=admin&action=admin_profile");
            exit;
        }
    }
    private function validateProfileData(array $data, $adminId)
    {
        $errors = [];
        if (empty($data['name'])) {
            $errors[] = "Full Name is required.";
        } elseif (strlen($data['name']) > 50) {
            $errors[] = "Full Name cannot be longer than 50 characters.";
        } elseif (preg_match('/[0-9]/', $data['name'])) {
            $errors[] = "Full Name cannot contain numbers.";
        }

        if (empty($data['email'])) {
            $errors[] = "Email is required.";
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format.";
        } else {

            if ($this->adminModel->isEmailExists($data['email'], $adminId)) {
                $errors[] = "This Email is already registered by another admin.";
            }
        }

        if (empty($data['phone_number'])) {
            $errors[] = "Phone number is required.";
        } else {
            $digitsOnly = preg_replace('/[^0-9]/', '', $data['phone_number']);
            
            if (strlen($digitsOnly) < 9 || strlen($digitsOnly) > 13) {
                $errors[] = "Phone number must be between 9 and 13 digits.";
            }

            if ($this->adminModel->isPhoneNumberExists($data['phone_number'], $adminId)) {
                $errors[] = "This Phone Number is already in use.";
            }
        }

        return $errors;
    }

    private function handlePasswordUpdate($adminId, $isDefaultPassword, $newPassword, $confirmPassword)
    {
        
        if (strlen($newPassword) < 6) { 
            return "New password must be at least 6 characters."; 
        }
        if ($newPassword !== $confirmPassword) {
            return "New password and confirmation do not match.";
        }
        
        $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateFlags = [];
        $updateFlags['is_default_password'] = 0;

        if ($this->adminModel->updateAdminPassword($adminId, $hashedNewPassword, $updateFlags)) {
            return true; 
        } else {
            return "Failed to update password in the database.";
        }
    }

    public function admin_deactivate() {
        
        if(!isset($_SESSION['admin'])){
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $adminId = $_SESSION['admin'] ?? null;

        if ($adminId) {
        
            $this->adminModel->updateStatus($adminId, 1);
            session_destroy();
            header("Location: index.php?controller=auth&action=cms_login&status=deactivated");
            exit();
        }
    }

}