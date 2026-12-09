<?php
require_once __DIR__ . '/../models/MembershipModel.php';

class MembershipLevelController
{
    private $membershipModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if admin is logged in
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            exit();
        }
        
        $this->membershipModel = new MembershipModel();
    }

    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'level_list';

        switch ($action) {
            case 'level_list':
                $this->listLevels();
                break;
            case 'level_add':
                $this->showAddLevelForm();
                break;
            case 'level_edit':
                $this->showEditLevelForm();
                break;
            case 'level_create':
                $this->createLevel();
                break;
            case 'level_update':
                $this->updateLevel();
                break;
            case 'level_delete':
                $this->deleteLevel();
                break;
            default:
                $this->listLevels();
        }
    }

    /**
     * List all membership levels
     */
    private function listLevels()
    {
        $levels = $this->membershipModel->getAllLevels();
        require_once __DIR__ . '/../views/cms/membership_level_list.php';
    }

    /**
     * Show add level form
     */
    private function showAddLevelForm()
    {
        $level = []; // Empty array for new level
        $isEdit = false;
        require_once __DIR__ . '/../views/cms/membership_level_form.php';
    }

    /**
     * Show edit level form
     */
    private function showEditLevelForm()
    {
        $levelId = $_GET['id'] ?? null;
        
        if (!$levelId) {
            $_SESSION['errorMessage'] = 'Invalid level ID';
            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();
        }
        
        $level = $this->membershipModel->getLevelById($levelId);
        
        if (!$level) {
            $_SESSION['errorMessage'] = 'Membership level not found';
            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();
        }
        
        $isEdit = true;
        require_once __DIR__ . '/../views/cms/membership_level_form.php';
    }

    /**
     * Create new membership level
     */
    private function createLevel()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();
        }

        $_SESSION['old_input'] = [
            'level_name' => $_POST['level_name'] ?? '',
            'min_spend' => $_POST['min_spend'] ?? '',
            'benefits' => $_POST['benefits'] ?? ''
        ];
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($_POST['level_name'])) {
                $_SESSION['errors']['level_name'] = "Level name is required";
            }

            if (empty($_POST['min_spend']) || $_POST['min_spend'] < 0) {
                $_SESSION['errors']['min_spend'] = "Minimum spend must be 0 or greater";
            }

            if (empty($_POST['benefits'])) {
                $_SESSION['errors']['benefits'] = "Benefits description is required";
            }

            if (!empty($_SESSION['errors'])) {
                header('Location: index.php?controller=membershipLevel&action=level_add');
                exit();
            }

            // Create level
            $levelData = [
                'level_name' => $_POST['level_name'],
                'min_spend' => $_POST['min_spend'],
                'benefits' => $_POST['benefits']
            ];

            // Handle image uploads
            $this->handleImageUploads($levelData);

            $result = $this->membershipModel->createLevel($levelData);

            if ($result) {
                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
                $_SESSION['successMessage'] = "Membership level created successfully.";
            } else {
                $_SESSION['errorMessage'] = "Failed to create membership level.";
            }

            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            header('Location: index.php?controller=membershipLevel&action=level_add');
            exit();
        }
    }

    /**
     * Update membership level
     */
    private function updateLevel()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();
        }

        $levelId = $_POST['level_id'] ?? '';
        
        $_SESSION['old_input'] = [
            'level_id' => $levelId,
            'level_name' => $_POST['level_name'] ?? '',
            'min_spend' => $_POST['min_spend'] ?? '',
            'benefits' => $_POST['benefits'] ?? ''
        ];
        $_SESSION['errors'] = [];

        try {
            // Validation
            if (empty($_POST['level_name'])) {
                $_SESSION['errors']['level_name'] = "Level name is required";
            }

            if (empty($_POST['min_spend']) || $_POST['min_spend'] < 0) {
                $_SESSION['errors']['min_spend'] = "Minimum spend must be 0 or greater";
            }

            if (empty($_POST['benefits'])) {
                $_SESSION['errors']['benefits'] = "Benefits description is required";
            }

            if (!empty($_SESSION['errors'])) {
                header('Location: index.php?controller=membershipLevel&action=level_edit&id=' . $levelId);
                exit();
            }

            // Update level
            $updateData = [
                'level_name' => $_POST['level_name'],
                'min_spend' => $_POST['min_spend'],
                'benefits' => $_POST['benefits']
            ];

            // Handle image uploads
            $this->handleImageUploads($updateData, $levelId);

            $result = $this->membershipModel->updateLevel($levelId, $updateData);

            if ($result) {
                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
                $_SESSION['successMessage'] = "Membership level updated successfully.";
            } else {
                $_SESSION['errorMessage'] = "Failed to update membership level.";
            }

            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            header('Location: index.php?controller=membershipLevel&action=level_edit&id=' . $levelId);
            exit();
        }
    }

    /**
     * Delete membership level
     */
    private function deleteLevel()
    {
        $levelId = $_GET['id'] ?? '';

        if (empty($levelId)) {
            $_SESSION['errorMessage'] = "Invalid level ID.";
            header('Location: index.php?controller=membershipLevel&action=level_list');
            exit();
        }

        try {
            // Check if level is in use
            $inUse = $this->membershipModel->isLevelInUse($levelId);
            
            if ($inUse) {
                $_SESSION['errorMessage'] = "Cannot delete membership level that is currently assigned to members.";
            } else {
                $result = $this->membershipModel->deleteLevel($levelId);
                
                if ($result) {
                    $_SESSION['successMessage'] = "Membership level deleted successfully.";
                } else {
                    $_SESSION['errorMessage'] = "Failed to delete membership level.";
                }
            }

        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        header('Location: index.php?controller=membershipLevel&action=level_list');
        exit();
    }
    /**
     * Handle image uploads for membership level
     */
    private function handleImageUploads(&$data, $levelId = null)
    {
        $uploadDir = __DIR__ . '/../../public/images/member/membership_level/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Handle image_open upload
        if (isset($_FILES['image_open']) && $_FILES['image_open']['error'] === UPLOAD_ERR_OK) {
            $fileExtension = pathinfo($_FILES['image_open']['name'], PATHINFO_EXTENSION);
            $fileName = strtolower($data['level_name']) . '_open.' . $fileExtension;
            $uploadPath = $uploadDir . $fileName;

            // Delete old file if exists
            if ($levelId) {
                $oldLevel = $this->membershipModel->getLevelById($levelId);
                if (!empty($oldLevel['image_open']) && file_exists(__DIR__ . '/../../' . $oldLevel['image_open'])) {
                    unlink(__DIR__ . '/../../' . $oldLevel['image_open']);
                }
            }

            if (move_uploaded_file($_FILES['image_open']['tmp_name'], $uploadPath)) {
                $data['image_open'] = 'public/images/member/membership_level/' . $fileName;
            }
        }

        // Handle image_closed upload
        if (isset($_FILES['image_closed']) && $_FILES['image_closed']['error'] === UPLOAD_ERR_OK) {
            $fileExtension = pathinfo($_FILES['image_closed']['name'], PATHINFO_EXTENSION);
            $fileName = strtolower($data['level_name']) . '_closed.' . $fileExtension;
            $uploadPath = $uploadDir . $fileName;

            // Delete old file if exists
            if ($levelId) {
                $oldLevel = $this->membershipModel->getLevelById($levelId);
                if (!empty($oldLevel['image_closed']) && file_exists(__DIR__ . '/../../' . $oldLevel['image_closed'])) {
                    unlink(__DIR__ . '/../../' . $oldLevel['image_closed']);
                }
            }

            if (move_uploaded_file($_FILES['image_closed']['tmp_name'], $uploadPath)) {
                $data['image_closed'] = 'public/images/member/membership_level/' . $fileName;
            }
        }
    }}
?>
