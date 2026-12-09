<?php
require_once __DIR__ . '/../models/BrandModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';

class BrandController
{
    private $brandModel;
    private $categoryModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->brandModel = new BrandModel();

        // Only CMS management actions require admin session.
        // Frontend actions (e.g. brand listing) are public and must not redirect to CMS login.
        $action = $_GET['action'] ?? 'brand_list';
        $publicActions = ['shop', 'view_products'];
        if (!in_array($action, $publicActions, true)) {
            if (!isset($_SESSION['admin'])) {
                header('Location: index.php?controller=auth&action=cms_login');
                exit();
            }
            $this->categoryModel = new CategoryModel();
        }
    }

    /**
     * Main entry point - handles all brand actions.
     */
    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'brand_list';

        switch ($action) {
            case 'shop':
                $this->shop();
                break;
            case 'view_products':
                $this->viewProducts();
                break;
            case 'brand_update_status':
                $this->updateStatus();
                break;
            case 'brand_list':
                $this->listBrands();
                break;
            case 'brand_add':
                $this->showAddBrandForm();
                break;
            case 'brand_edit':
                $this->showEditBrandForm();
                break;
            case 'brand_create':
                $this->createBrand();
                break;
            case 'brand_update':
                $this->updateBrand();
                break;
            case 'brand_delete_image':
                $this->deleteImage();
                break;
            default:
                $this->listBrands();
        }
    }

    /**
     * Public brand listing page (frontend).
     */
    public function shop(): void
    {
        try {
            $brands = $this->brandModel->findActiveWithPrimaryImage();
            require_once __DIR__ . '/../views/brand.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error loading brands: " . $e->getMessage();
            header('Location: index.php');
            exit;
        }
    }

    /**
     * Optional helper route: send users to the product shop with a selected brand.
     * Accepts ?id={brand_id}.
     */
    public function viewProducts(): void
    {
        $brandId = $_GET['id'] ?? '';
        $brandId = (string)(int)$brandId;
        if ($brandId === '0' || $brandId === '') {
            header('Location: index.php?controller=product&action=shop');
            exit;
        }

        header('Location: index.php?controller=product&action=shop&brand[]=' . urlencode($brandId));
        exit;
    }

    /**
     * Display brand list with filters and pagination.
     */
    public function listBrands()
    {
        require_once __DIR__ . '/../helpers/HtmlHelper.php';

        $filters = [
            'brand_name' => $_GET['brand_name'] ?? '',
            'date_start' => $_GET['date_start'] ?? '',
            'date_end' => $_GET['date_end'] ?? '',
            'status' => $_GET['status'] ?? ''
        ];

        [$brands, $currentPage, $totalPages] = paginate($this->brandModel, $filters);

        require_once __DIR__ . '/../views/cms/brand_list.php';
    }

    /**
     * Show add brand form.
     */
    public function showAddBrandForm()
    {
        $isEdit = false;
        $brand = [];
        $brandImages = [];
        $brandCategoryIds = [];
        $selectedCategoryIds = array_map('strval', (array)($_SESSION['old_input']['category_ids'] ?? []));
        $categories = $this->categoryModel->findAll();
        require_once __DIR__ . '/../views/cms/brand_form.php';
    }

    /**
     * Show edit brand form.
     */
    public function showEditBrandForm()
    {
        $brandId = $_GET['id'] ?? '';
        if (empty($brandId)) {
            $_SESSION['errorMessage'] = 'Invalid brand ID.';
            $this->redirect('brand_list');
            return;
        }

        $brand = $this->brandModel->findById($brandId, true);
        if (!$brand) {
            $_SESSION['errorMessage'] = 'Brand not found';
            $this->redirect('brand_list');
            return;
        }

        // Clear stale session data if editing a different brand
        $sessionBrandId = $_SESSION['old_input']['brand_id'] ?? null;
        if ($sessionBrandId != $brand['brand_id']) {
            unset($_SESSION['old_input'], $_SESSION['errors']);
        }

        $brandImages = $this->brandModel->getImageRecords($brandId);
        $brandCategoryIds = $this->brandModel->getCategoryIds($brandId);
        $selectedCategoryIds = array_map('strval', (array)($_SESSION['old_input']['category_ids'] ?? $brandCategoryIds));
        $isEdit = true;
        $categories = $this->categoryModel->findAll();
        require_once __DIR__ . '/../views/cms/brand_form.php';
    }

    /**
     * Create new brand.
     */
    public function createBrand()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('brand_list');
            return;
        }

        $name = trim($_POST['brand_name'] ?? '');
        $imageUrls = $this->handleUploads();
        $categoryIds = $this->sanitizeCategoryIds($_POST['category_ids'] ?? []);

        $_SESSION['old_input'] = [
            'brand_name' => $name,
            'category_ids' => $categoryIds
        ];
        $_SESSION['errors'] = [];

        if ($name === '') {
            $_SESSION['errors']['brand_name'] = 'Brand name is required';
        } elseif (strlen($name) < 2) {
            $_SESSION['errors']['brand_name'] = 'Brand name must be at least 2 characters';
        } elseif ($this->brandModel->findByName($name)) {
            $_SESSION['errors']['brand_name'] = 'Brand name already exists';
        }

        if (empty($categoryIds)) {
            $_SESSION['errors']['category_ids'] = 'Select at least one category';
        } else {
            $validCategories = $this->categoryModel->findActiveByIds($categoryIds);
            if (count($validCategories) !== count($categoryIds)) {
                $_SESSION['errors']['category_ids'] = 'One or more selected categories are invalid';
            }
        }

        if (!empty($_SESSION['errors'])) {
            $this->redirect('brand_add');
            return;
        }

        try {
            $brandId = $this->brandModel->create([
                'brand_name' => $name,
                'trash' => false
            ]);

            $this->brandModel->syncCategories($brandId, $categoryIds);

            if (!empty($imageUrls)) {
                $this->brandModel->addImages($brandId, $imageUrls);
            }

            unset($_SESSION['old_input'], $_SESSION['errors']);
            $_SESSION['successMessage'] = 'Brand created successfully.';
            $this->redirect('brand_list');
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('brand_add');
        }
    }

    /**
     * Update brand.
     */
    public function updateBrand()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('brand_list');
            return;
        }

        $brandId = $_POST['brand_id'] ?? '';
        if (empty($brandId)) {
            $_SESSION['errorMessage'] = 'Invalid brand ID.';
            $this->redirect('brand_list');
            return;
        }

        $name = trim($_POST['brand_name'] ?? '');
        $imageUrls = $this->handleUploads();
        $categoryIds = $this->sanitizeCategoryIds($_POST['category_ids'] ?? []);

        $_SESSION['old_input'] = [
            'brand_id' => $brandId,
            'brand_name' => $name,
            'category_ids' => $categoryIds
        ];
        $_SESSION['errors'] = [];

        if ($name === '') {
            $_SESSION['errors']['brand_name'] = 'Brand name is required';
        } elseif (strlen($name) < 2) {
            $_SESSION['errors']['brand_name'] = 'Brand name must be at least 2 characters';
        } else {
            $existing = $this->brandModel->findByName($name);
            if ($existing && (int)$existing['brand_id'] !== (int)$brandId) {
                $_SESSION['errors']['brand_name'] = 'Brand name already exists';
            }
        }

        if (empty($categoryIds)) {
            $_SESSION['errors']['category_ids'] = 'Select at least one category';
        } else {
            $validCategories = $this->categoryModel->findActiveByIds($categoryIds);
            if (count($validCategories) !== count($categoryIds)) {
                $_SESSION['errors']['category_ids'] = 'One or more selected categories are invalid';
            }
        }

        if (!empty($_SESSION['errors'])) {
            $this->redirect('brand_edit', "id={$brandId}");
            return;
        }

        try {
            $this->brandModel->update($brandId, [
                'brand_name' => $name,
            ]);

            $this->brandModel->syncCategories($brandId, $categoryIds);

            if (!empty($imageUrls)) {
                $this->brandModel->addImages($brandId, $imageUrls);
            }

            unset($_SESSION['old_input'], $_SESSION['errors']);
            $_SESSION['successMessage'] = 'Brand updated successfully.';
            $this->redirect('brand_list');
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('brand_edit', "id={$brandId}");
        }
    }


    /**
     * Toggle brand status (activate/deactivate) based on current trash value.
     */
    public function updateStatus(): void
    {
        $brandId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($brandId <= 0) {
            $_SESSION['errorMessage'] = 'Invalid brand ID.';
            $this->redirect('brand_list');
            return;
        }

        try {
            $brand = $this->brandModel->findById($brandId, true);
            if (!$brand) {
                $_SESSION['errorMessage'] = 'Brand not found.';
                $this->redirect('brand_list');
                return;
            }

            $isTrashed = !empty($brand['trash']);
            $newTrashed = !$isTrashed; // if active -> deactivate; if trashed -> activate
            $this->brandModel->updateStatus($brandId, $newTrashed);

            $_SESSION['successMessage'] = $newTrashed
                ? 'Brand deactivated successfully.'
                : 'Brand activated successfully.';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        $this->redirect('brand_list');
    }

    /**
     * Delete a specific brand image.
     */
    public function deleteImage()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('brand_list');
            return;
        }

        $brandId = isset($_POST['brand_id']) ? (int)$_POST['brand_id'] : 0;
        $imageId = isset($_POST['image_id']) ? (int)$_POST['image_id'] : 0;

        if ($imageId <= 0) {
            $_SESSION['errorMessage'] = 'Invalid image ID.';
            $this->redirect($brandId ? 'brand_edit' : 'brand_list', $brandId ? "id={$brandId}" : '');
            return;
        }

        try {
            $deleted = $this->brandModel->deleteImage($imageId, $brandId ?: null);
            if ($deleted) {
                $_SESSION['successMessage'] = 'Image removed successfully.';
            } else {
                $_SESSION['errorMessage'] = 'Image not found or already removed.';
            }
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        $this->redirect($brandId ? 'brand_edit' : 'brand_list', $brandId ? "id={$brandId}" : '');
    }

    /**
     * Redirect helper
     */
    private function redirect($action, $params = '')
    {
        $url = "index.php?controller=brand&action={$action}";
        if (!empty($params)) {
            $url .= '&' . $params;
        }
        header("Location: " . $url);
        exit;
    }

    /**
     * Handle brand image uploads and return relative URLs.
     */
    private function handleUploads(): array
    {
        if (empty($_FILES['images']) || !isset($_FILES['images']['name'])) {
            return [];
        }

        $brandName = trim($_POST['brand_name'] ?? 'brand');
        if ($brandName === '') {
            $brandName = 'brand';
        }

        // Sanitize brand name for filenames
        $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $brandName);
        $sanitized = preg_replace('/_+/', '_', $sanitized);
        $sanitized = trim($sanitized, '_');
        $sanitized = strtolower($sanitized ?: 'brand');

        $dateFormatted = date('dmY');
        $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'brand' . DIRECTORY_SEPARATOR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp','heic'];
        $urls = [];
        $names = $_FILES['images']['name'];
        $tmpNames = $_FILES['images']['tmp_name'];
        $errors = $_FILES['images']['error'];

        $counter = 1;
        foreach ($names as $idx => $originalName) {
            if (!isset($errors[$idx]) || $errors[$idx] !== UPLOAD_ERR_OK) {
                continue;
            }

            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }

            $fileName = $sanitized . '_' . $dateFormatted;
            if (count(array_filter($names)) > 1) {
                $fileName .= '_' . $counter;
            }
            $fileName .= '.' . $ext;

            $destPath = $uploadDir . $fileName;

            if (move_uploaded_file($tmpNames[$idx], $destPath)) {
                $urls[] = 'images/brand/' . $fileName;
                $counter++;
            }
        }

        return $urls;
    }

    /**
     * Normalize category IDs from incoming requests.
     */
    private function sanitizeCategoryIds($input): array
    {
        $ids = is_array($input) ? $input : [$input];
        $ids = array_map('intval', $ids);
        $ids = array_filter($ids, fn($id) => $id > 0);

        return array_values(array_unique($ids));
    }
}
?>

