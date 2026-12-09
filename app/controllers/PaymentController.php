<?php
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../helpers/StripeHelper.php';

class PaymentController
{
    private PaymentModel $paymentModel;
    private StripeHelper $stripeHelper;

    public function __construct()
    {
        $this->paymentModel = new PaymentModel();
        $this->stripeHelper = new StripeHelper();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? '';

        switch ($action) {
            case 'create_payment_intent':
                $this->createPaymentIntent();
                break;
            case 'get_publishable_key':
                $this->getPublishableKey();
                break;
            case 'record_transaction':
                $this->recordTransaction();
                break;
            default:
                header('Location: index.php');
                exit();
        }
    }

    private function getPublishableKey()
    {
        header('Content-Type: application/json');
        echo json_encode([
            'publishable_key' => $this->stripeHelper->getPublishableKey()
        ]);
        exit();
    }

    private function createPaymentIntent()
    {
        header('Content-Type: application/json');

        try {

            $orderId = $_POST['orderId'] ?? throw new Exception('Invalid order ID. ');
            $amount = $_POST['amount'] ??  throw new Exception('Invalid amount. ');


            $amount = floatval($_POST['amount'] ?? 0);
            if ($amount <= 0) {
                throw new Exception("Invalid amount");
            }

            $memberId = $_SESSION['member_id'];

            if (!isset($_SESSION['member_id'])) {
                throw new Exception("Please login first");
            }

            // Create payment intent via Stripe
            $result = $this->stripeHelper->createOrderPaymentIntent(
                $orderId,
                $memberId,
                $amount,
                'Order Payment'
            );

            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'client_secret' => $result['client_secret'],
                    'payment_intent_id' => $result['payment_intent_id'],
                    'amount' => $result['amount']
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => $result['error']
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        exit();
    }

    private function recordTransaction()
    {
        try {
            $data = [
                'order_id' => $_POST['orderId'] ?? throw new Exception('Order ID cannot be null. '),
                'payment_method' => $_POST['paymentMethod'] ?? throw new Exception('Payment method cannot be null. '),
                'amount' => $_POST['amount'] ?? throw new Exception('Amount cannot be null. '),
                'stripe_payment_intent_id' => $_POST['paymentIntentId'] ?? throw new Exception('Order ID cannot be null. '),
                'status' => $_POST['status'] ?? throw new Exception('Status cannot be null. '),
            ];
            $this->paymentModel->createTransaction($data);
            echo json_encode([
                'success' => true,
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
