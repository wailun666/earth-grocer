<?php
require_once __DIR__ . '/../models/CategoryModel.php';

class CategoryController
{
    private $categoryModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Restrict to CMS admins
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            exit();
        }

        $this->categoryModel = new CategoryModel();
    }

    /**
     * Router.
     */
    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'category_list';

        switch ($action) {
            case 'category_list':
                $this->listCategories();
                break;
            case 'category_add':
                $this->showAddForm();
                break;
            case 'category_edit':
                $this->showEditForm();
                break;
            case 'category_create':
                $this->createCategory();
                break;
            case 'category_update':
                $this->updateCategory();
                break;
            case 'category_update_status':
                $this->updateStatus();
                break;
            default:
                $this->listCategories();
        }
    }

    /**
     * List categories with filters/pagination.
     */
    private function listCategories()
    {
        require_once __DIR__ . '/../helpers/HtmlHelper.php';

        $filters = [
            'category_name' => $_GET['category_name'] ?? '',
            'parent_id' => $_GET['parent_id'] ?? '',
            'date_start' => $_GET['date_start'] ?? '',
            'date_end' => $_GET['date_end'] ?? '',
            'status' => $_GET['status'] ?? ''
        ];

        [$categories, $currentPage, $totalPages] = paginate($this->categoryModel, $filters);

        // Parent options for search dropdown
        $parentOptions = $this->categoryModel->getParentOptions();
        $parentOptions[''] = '-- All parents --';
        ksort($parentOptions);

        require_once __DIR__ . '/../views/cms/category_list.php';
    }

    /**
     * Show add form.
     */
    private function showAddForm()
    {
        $isEdit = false;
        $category = [];
        $parentOptions = $this->categoryModel->getParentOptions();
        require_once __DIR__ . '/../views/cms/category_form.php';
    }

    /**
     * Show edit form.
     */
    private function showEditForm()
    {
        $categoryId = $_GET['id'] ?? '';
        if (empty($categoryId)) {
            $_SESSION['errorMessage'] = 'Invalid category ID.';
            $this->redirect('category_list');
            return;
        }

        $category = $this->categoryModel->findById($categoryId, true);
        if (!$category) {
            $_SESSION['errorMessage'] = 'Category not found';
            $this->redirect('category_list');
            return;
        }

        // Clear stale session data if editing a different category
        $sessionCategoryId = $_SESSION['old_input']['category_id'] ?? null;
        if ($sessionCategoryId != $category['category_id']) {
            unset($_SESSION['old_input'], $_SESSION['errors']);
        }

        $isEdit = true;
        $parentOptions = $this->categoryModel->getParentOptions($category['category_id']);
        require_once __DIR__ . '/../views/cms/category_form.php';
    }

    /**
     * Create new category.
     */
    private function createCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('category_list');
            return;
        }

        $name = trim($_POST['category_name'] ?? '');
        $parentId = $_POST['parent_id'] ?? '';

        $_SESSION['old_input'] = [
            'category_name' => $name,
            'parent_id' => $parentId,
        ];
        $_SESSION['errors'] = [];

        // Validation
        if ($name === '') {
            $_SESSION['errors']['category_name'] = 'Category name is required';
        } elseif (strlen($name) < 2) {
            $_SESSION['errors']['category_name'] = 'Category name must be at least 2 characters';
        } elseif ($this->categoryModel->findByName($name)) {
            $_SESSION['errors']['category_name'] = 'Category name already exists';
        }

        // Validate parent
        $parentId = $parentId === '' ? null : (int)$parentId;
        if ($parentId !== null) {
            $parent = $this->categoryModel->findById($parentId);
            if (!$parent) {
                $_SESSION['errors']['parent_id'] = 'Selected parent does not exist';
            }
        }

        if (!empty($_SESSION['errors'])) {
            $this->redirect('category_add');
            return;
        }

        try {
            $this->categoryModel->create([
                'category_name' => $name,
                'parent_id' => $parentId,
                'trash' => false
            ]);

            unset($_SESSION['old_input'], $_SESSION['errors']);
            $_SESSION['successMessage'] = 'Category created successfully.';
            $this->redirect('category_list');
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('category_add');
        }
    }

    /**
     * Update category.
     */
    private function updateCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('category_list');
            return;
        }

        $categoryId = $_POST['category_id'] ?? '';
        if (empty($categoryId)) {
            $_SESSION['errorMessage'] = 'Invalid category ID.';
            $this->redirect('category_list');
            return;
        }

        $name = trim($_POST['category_name'] ?? '');
        $parentId = $_POST['parent_id'] ?? '';

        $_SESSION['old_input'] = [
            'category_id' => $categoryId,
            'category_name' => $name,
            'parent_id' => $parentId,
        ];
        $_SESSION['errors'] = [];

        // Validation
        if ($name === '') {
            $_SESSION['errors']['category_name'] = 'Category name is required';
        } elseif (strlen($name) < 2) {
            $_SESSION['errors']['category_name'] = 'Category name must be at least 2 characters';
        } else {
            $existing = $this->categoryModel->findByName($name);
            if ($existing && (int)$existing['category_id'] !== (int)$categoryId) {
                $_SESSION['errors']['category_name'] = 'Category name already exists';
            }
        }

        // Parent validation
        $parentId = $parentId === '' ? null : (int)$parentId;
        if ($parentId !== null) {
            if ((int)$parentId === (int)$categoryId) {
                $_SESSION['errors']['parent_id'] = 'A category cannot be its own parent';
            } else {
                $parent = $this->categoryModel->findById($parentId);
                if (!$parent) {
                    $_SESSION['errors']['parent_id'] = 'Selected parent does not exist';
                }
            }
        }

        if (!empty($_SESSION['errors'])) {
            $this->redirect('category_edit', "id={$categoryId}");
            return;
        }

        try {
            $this->categoryModel->update($categoryId, [
                'category_name' => $name,
                'parent_id' => $parentId
            ]);

            unset($_SESSION['old_input'], $_SESSION['errors']);
            $_SESSION['successMessage'] = 'Category updated successfully.';
            $this->redirect('category_list');
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('category_edit', "id={$categoryId}");
        }
    }

    /**
     * Toggle category status (activate/deactivate) based on current trash value.
     */
    private function updateStatus(): void
    {
        $categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($categoryId <= 0) {
            $_SESSION['errorMessage'] = 'Invalid category ID.';
            $this->redirect('category_list');
            return;
        }

        try {
            $category = $this->categoryModel->findById($categoryId, true);
            if (!$category) {
                $_SESSION['errorMessage'] = 'Category not found.';
                $this->redirect('category_list');
                return;
            }

            $isTrashed = !empty($category['trash']);
            $newTrashed = !$isTrashed;
            $this->categoryModel->updateStatus($categoryId, $newTrashed);

            $_SESSION['successMessage'] = $newTrashed
                ? 'Category deactivated successfully.'
                : 'Category activated successfully.';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        $this->redirect('category_list');
    }

    /**
     * Redirect helper.
     */
    private function redirect($action, $params = '')
    {
        $url = "index.php?controller=category&action={$action}";
        if (!empty($params)) {
            $url .= '&' . $params;
        }
        header("Location: " . $url);
        exit;
    }
}

