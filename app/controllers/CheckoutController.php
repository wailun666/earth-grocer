<?php
require_once __DIR__ . '/../models/ShippingAddressModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

class CheckoutController
{
    private ShippingAddressModel $shippingModel;
    private OrderModel $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->shippingModel = new ShippingAddressModel();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? '';
        switch ($action) {
            case 'checkout':
                $this->checkout();
                break;
            case 'checkout_success':
                $this->checkoutSuccess();
                break;
            default:
                header('Location: index.php');
                return;
        }
    }

    private function checkout()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $memberId = $_SESSION['member_id'];
        $cartItems = $_SESSION['cartItems'] ?? [];
        $orderSummary = $_SESSION['orderSummary'] ?? null;

        try {
            $shippingAddresses =  $this->shippingModel->getByMemberId($memberId);

            require_once __DIR__ . '/../views/checkout.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }

    private function checkoutSuccess()
    {
        if(!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        $order_id = $_GET['orderId'] ?? null;

        try {
            $order = $this->orderModel->getOrderById($order_id);

            require_once __DIR__ . '/../views/checkout_success.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error: " . $e->getMessage();
        }
    }
}
