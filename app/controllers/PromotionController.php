<?php
require_once __DIR__ . '/../models/PromotionModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../helpers/HtmlHelper.php';

class PromotionController
{
    private $promotionModel;
    private $productModel;
    private $orderModel;

    public function __construct()
    {
        $this->promotionModel = new PromotionModel();
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? '';

        switch ($action) {
            case 'list':
                $this->list();
                break;
            case 'new':
            case 'edit':
                $this->showForm();
                break;
            case 'new_submit':
            case 'edit_submit':
                $this->newOrEdit();
                break;
            case 'update_status':
                $this->updateStatus();
                break;
            case 'apply_code':
                $this->applyCode();
                break;
            default:
                header('Location: index.php');
                break;
        }
    }

    public function list()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $filters = [
            'title' => $_GET['title'] ?? '',
            'code' => $_GET['code'] ?? '',
            'start_date' => $_GET['start_date'] ?? '',
            'end_date' => $_GET['end_date'] ?? '',
            'trash' => $_GET['trash'] ?? '',
        ];

        [$promotions, $currentPage, $totalPages] = paginate($this->promotionModel, $filters);

        require __DIR__ . '/../views/cms/promotion_list.php';
    }

    public function showForm()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $isEdit = isset($_GET['id']) && !empty($_GET['id']);
        $promotion = [];

        // get product categories
        $categories = $this->productModel->getCategories(PDO::FETCH_ASSOC);
        if (!$categories) {
            $_SESSION['errorMessage'] = "Product categories not found.";
            header('Location: index.php?controller=promotion&action=list');
            exit();
        }
        $categoryOptions = ['' => 'All Categories'];
        foreach ($categories as $c) {
            $categoryOptions[$c['category_id']] = $c['category_name'];
        }

        if ($isEdit) {
            // get promotion data
            $promotion = (new PromotionModel())->getPromotionByID($_GET['id']);

            if (!$promotion) {
                $_SESSION['errorMessage'] = 'Promotion not found.';
                header('Location: index.php?controller=promotion&action=list');
                exit();
            }

            $promotion['trash'] = $promotion['trash'] ? 'true' : 'false';

            // Only use session if editing same promotion (to avoid overlap)
            $sessionPromotionId = $_SESSION['old_input']['promotion_id'] ?? null;
            if ($sessionPromotionId != $promotion['promotion_id']) {
                unset($_SESSION['old_input'], $_SESSION['errors']);
            }
        }

        require __DIR__ . '/../views/cms/promotion_form.php';
    }

    public function newOrEdit()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $isEdit = !empty($_POST['promotion_id']);

        // Fetch existing promotion for edit mode
        $existingPromotion = [];
        if ($isEdit) {
            $existingPromotion = $this->promotionModel->getPromotionByID($_POST['promotion_id']);
            if (!$existingPromotion) {
                $_SESSION['errorMessage'] = "Promotion not found.";
                header("Location: index.php?controller=promotion&action=list");
                exit();
            }
        }

        $promotion = [
            'promotion_id' => $_POST['promotion_id'] ?? null,
            'title' => $_POST['title'] ?? null,
            'code' => ($_POST['code'] ?? '') === '' ? null : $_POST['code'],
            'description' => $_POST['description'] ?? null,
            'type' => $_POST['type'] ?? null,
            'value' => $_POST['value'] ?? 0,
            'min_spend' => $_POST['min_spend'] ?? 0,
            'category_id' => ($_POST['category_id'] ?? '') === '' ? null : $_POST['category_id'],
            'start_date' => ($_POST['start_date'] ?? '') === '' ? null : $_POST['start_date'],
            'end_date' => ($_POST['end_date'] ?? '') === '' ? null : $_POST['end_date'],
            'trash' => $_POST['trash'] ?? false,
            'banner' => $existingPromotion['banner'] ?? null
        ];

        try {
            // Validation
            if ($promotion['code'] && preg_match('/\s/', $promotion['code'])) {
                throw new Exception("Promotion code cannot contain spaces.");
            }
            if ($promotion['type'] === 'Percentage' && ($promotion['value'] < 0 || $promotion['value'] > 100)) {
                throw new Exception("Percentage value must be between 0 and 100.");
            }
            if ($promotion['start_date'] && $promotion['end_date'] && ($promotion['end_date'] < $promotion['start_date'])) {
                throw new Exception("End date cannot be earlier than start date.");
            }

            // Handle banner upload
            $this->handleBannerUpload($promotion);

            // Save promotion
            if ($isEdit) {
                $this->promotionModel->editPromotion($promotion);
                $_SESSION['successMessage'] = "Promotion updated successfully.";
            } else {
                $this->promotionModel->addPromotion($promotion);
                $_SESSION['successMessage'] = "New promotion added successfully.";
            }
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
            // Keep old input to refill form
            $_SESSION['old_input'] = $promotion;
        }
        header("Location: index.php?controller=promotion&action=list");
    }

    private function updateStatus()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        $id = $_GET['id'] ?? null;
        if ($id) {
            $this->promotionModel->updateStatusById($id);
            $_SESSION['successMessage'] = "Promotion updated successfully.";
        } else {
            $_SESSION['errorMessage'] = "Invalid promotion ID.";
        }
        header("Location: index.php?controller=promotion&action=list");
    }

    public function applyCode()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        $member_id = $_SESSION['member_id'];
        $code = $_POST['code'];
        $subtotal = $_POST['subtotal'];

        try {
            $promotionApplied = $this->promotionModel->getActivePromotionByCode($code);
            if ($promotionApplied) {
                $usedCodeOrder = $this->orderModel->getOrderByMemberIDAndPromotionCode($member_id, $code);
                
                // promotion with code can only used once.
                if ($usedCodeOrder) {
                    throw new Exception('The discount has been used. ');

                // check min spend
                } else if($subtotal < $promotionApplied['min_spend']){
                    throw new Exception('Minimum spend RM' . $promotionApplied['min_spend'] . ' needed. ');
                }
            } else {
                throw new Exception('Invalid discount code.');
            }
            echo json_encode([
                'success' => true,
                'message' => 'Discount applied. ',
                'promotionApplied' => $promotionApplied
            ]);
            return;
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
            return;
        }
    }

    public function getBestPromotion($items)
    {
        foreach ($items as &$item) {
            $percent_promo = $this->promotionModel->getHighestPercentagePromotion($item['category_id']);
            $fixed_promo = $this->promotionModel->getHighestFixedPromotion($item['category_id']);

            $percent_disc = $fixed_disc = 0;
            if($percent_promo != null){
                $percent_disc = $item['unit_price'] * $percent_promo['value'] / 100;
            }
            if($fixed_promo != null){
                $fixed_disc = $fixed_promo['value'];
            }

            if($percent_disc === 0 && $fixed_disc === 0){
                $item['discount'] = null;
            }else if($percent_disc >= $fixed_disc){
                $item['discount'] = $percent_promo;
                $item['discounted_price'] = $item['unit_price'] - $percent_disc;
            }else{
                $item['discount'] = $fixed_promo;
                $item['discounted_price'] = $item['unit_price'] - $fixed_disc;
            }
            if(isset($item['discounted_price']) && $item['discounted_price'] <= 0){
                $item['discount'] = null;
                unset($item['discounted_price']);
            }
        }

        return $items;
    }

    private function handleBannerUpload(&$promotion)
    {
        if (!isset($_FILES['banner']) || empty($_FILES['banner']['name'])) {
            return;
        }

        $uploadDir = __DIR__ . '/../../public/images/banner/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Delete old banner if exists
        if (!empty($promotion['banner']) && file_exists(__DIR__ . '/../../' . $promotion['banner'])) {
            unlink(__DIR__ . '/../../' . $promotion['banner']);
        }

        $fileExtension = pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);
        $fileName = ($promotion['id'] ?? time()) . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['banner']['tmp_name'], $uploadPath)) {
            $_SESSION['errorMessage'] = "Failed to upload banner. Please try again.";
            return;
        }

        // Validate image
        $check = getimagesize($uploadPath);
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if ($check === false || !in_array($check['mime'], $allowed)) {
            unlink($uploadPath);
            $_SESSION['errorMessage'] = "Invalid image file. Allowed types: JPG, PNG, GIF, WEBP.";
            return;
        }

        $promotion['banner'] = $fileName;
    }
}
