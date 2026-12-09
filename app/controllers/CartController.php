<?php
require_once __DIR__ . '/../models/CartModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../controllers/PromotionController.php';

class CartController
{
    private CartModel $cartModel;
    private ProductModel $productModel;
    private PromotionController $promotionController;
    public function __construct()
    {
        $this->cartModel = new CartModel();
        $this->productModel = new ProductModel();
        $this->promotionController = new PromotionController();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? '';
        switch ($action) {
            case 'list':
                $this->list();
                break;
            case 'item_count':
                $this->getItemCount();
                break;
            case 'add_to_cart':
                $this->addToCart();
                break;
            case 'update_item':
                $this->updateItem();
                break;
            case 'remove_item':
                $this->removeItem();
                break;
            case 'save_cart_to_session':
                $this->saveCartToSession();
                break;
            case 'remove_ordered_item':
                $this->removeOrderedItem();
                break;
            default:
                header('Location: index.php');
                return;
        }
    }

    private function list()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $member_id = $_SESSION['member_id'];

        try {
            $cart_items = $this->cartModel->getItemByMemberId($member_id);
            $cart_items = $this->promotionController->getBestPromotion($cart_items);

            if (isset($_SESSION['cartItems'])) {
                $saved_cart_items = $_SESSION['cartItems'];
                foreach ($cart_items as &$ci) {
                    foreach ($saved_cart_items as $saved) {
                        if ($ci['product_id'] == $saved['product_id']) {
                            $ci['is_selected'] = $saved['is_selected'] ?? false;
                        }
                    }
                }
            }

            $_SESSION['cartItems'] = $cart_items;

            require_once __DIR__ . '/../helpers/HtmlHelper.php';
            require __DIR__ . '/../views/cart.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }

    private function getItemCount()
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SESSION['member_id'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Unauthorized'
            ]);
            exit;
        }

        $member_id = $_SESSION['member_id'];

        try {
            $count = $this->cartModel->getItemCount($member_id);
            echo json_encode([
                'success' => true,
                'count' => (int) $count['count']
            ]);
            exit;
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Server error'
            ]);
            exit;
        }
    }


    private function addToCart()
    {
        if (!isset($_SESSION['member_id'])) {
            echo json_encode([
                'success' => false,
                'redirect' => true
            ]);
            return;
        }
        try {
            $member_id = $_SESSION['member_id'];
            $product_id = $_POST['productId'];
            $quantity = (int) $_POST['quantity'];


            $item = $this->cartModel->getItemByMemberIdAndProductId($member_id, $product_id);
            $quantity += $item['quantity'] ?? 0;
            $product = $this->productModel->getById($product_id);
            if ($quantity > $product->product_quantity) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Insufficient stock'
                ]);
                return;
            }
            if (isset($item['item_id']) && $item['item_id'] !== null) {
                $this->cartModel->updateItem($member_id, $product_id, $quantity);
            } else {
                $this->cartModel->addItem($member_id, $product_id, $quantity);
            }
            echo json_encode([
                'success' => true
            ]);
            return;
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }

    private function updateItem()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $member_id = $_SESSION['member_id'];

        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];

        try {
            $this->cartModel->updateItem($member_id, $product_id, $quantity);
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }

    private function removeItem()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $member_id = $_SESSION['member_id'];
        $product_id = $_POST['product_id'];

        try {
            $this->cartModel->removeItem($member_id, $product_id);
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }

    private function saveCartToSession()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $cartItems = json_decode($_POST['cartItems'], true) ?? [];
        $orderSummary = json_decode($_POST['orderSummary'], true) ?? null;
        $itemTotal = json_decode($_POST['itemTotal'], true) ?? null;

        $i = 0;
        foreach ($cartItems as &$saved) {
            $saved['subtotal'] = $itemTotal[$i];
            $i++;
        }

        // store in session
        $_SESSION['cartItems'] = $cartItems;
        $_SESSION['orderSummary'] = $orderSummary;
        exit;
    }

    private function removeOrderedItem()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $member_id = $_SESSION['member_id'];
        $order_items = $_SESSION['cartItems'];

        try {
            foreach ($order_items as $item) {
                if ($item['is_selected']) {
                    $this->cartModel->removeItem($member_id, $item['product_id']);
                }
            }
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }
}
