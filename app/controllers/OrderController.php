<?php
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/MemberModel.php';
require_once __DIR__ . '/../models/MembershipModel.php';
require_once __DIR__ . '/../models/BrandModel.php';



class OrderController
{
    private $orderModel;
    private $productModel;
    private $memberModel;
    private $membershipModel;
    private $brandModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->memberModel = new MemberModel();
        $this->membershipModel = new MembershipModel();
        $this->brandModel = new BrandModel();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? '';
        switch ($action) {

            //backend cms
            case 'cms_order_list':
                $this->autoCancelPendingOrders();
                $this->orderList();
                break;
            case 'cms_create_order':
                $this->cmsCreateOrder();
                break;
            case 'cms_update_order':
                $this->updateOrder();
                break;

            //yanthong front end 
            case 'details':
                $this->autoCancelPendingOrders();
                $this->getOrderDetails();
                break;
            case 'tracking':
                $this->getOrderTracking();
                break;
            case 'complete_order':
                $this->completeOrder();
                break;
            case 'cancel_order':
                $this->cancelOrder();
                break;

            //jieer front end
            case 'create_order':
                $this->createOrder();
                break;
            case 'get_order_amount':
                $this->getOrderAmount();
                break;
            case 'update_order_status':
                $this->updateOrderStatus();
                break;
            case 'download_receipt':
                $this->downloadReceipt();
                break;
            default:
                header('Location: index.php');
                return;
        }
    }

    //front end Jieer
    // if make payment liao then status to Processing if no then Pending
    private function createOrder()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $member_id = $_SESSION['member_id'];
        try {

            // member cannot create new order if got pending order 
            $pendingOrder = $this->orderModel->getPendingOrderByMemberId($member_id);
            if ($pendingOrder) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Please complete pending order before placing new order! '
                ]);
                return;
            }
            $shippingDetails = json_decode($_POST['shippingDetails'], true) ?? [];
            $receiverAddress = implode(", ", array_filter([
                $shippingDetails['address_line1'] ?? null,
                $shippingDetails['address_line2'] ?? null,
                $shippingDetails['city'] ?? null,
                $shippingDetails['state'] ?? null,
                $shippingDetails['postal_code'] ?? null,
                $shippingDetails['country'] ?? null,
            ]));
            $orderSummary = $_SESSION['orderSummary'] ?? throw new Exception('Total amount cannot be null.');
            $cartItems = $_SESSION['cartItems'] ?? throw new Exception('No items to proceed. ');
            $orderData = [
                'member_id' => $_SESSION['member_id'] ?? throw new Exception('Member ID cannot be null.'),
                'total_amount' => $orderSummary['total'] ?? throw new Exception('Total amount cannot be null.'),
                'sst_amount' => $orderSummary['sst'] ?? 0,
                'shipping_fee' => $orderSummary['shipping'] ?? 0,
                'order_status' => 'Pending',
                'payment_method' => $_POST['paymentMethod'] ?? throw new Exception('Payment method cannot be null.'),
                'receiver_name' => $shippingDetails['recipient_name'] ?? throw new Exception('Receiver name cannot be null.'),
                'receiver_phone' => $shippingDetails['phone'] ?? null,
                'receiver_address' => $receiverAddress,
                'tracking_code'    => $this->generateTrackingCode(),
                'remarks'          => $_POST['remarks'] ?? null,
                'promotion_code'  => $orderSummary['discountCode'] ?? 0,
                'promotion_value'  => $orderSummary['discountAmount'] ?? 0,
            ];

            // only selected items
            $items = array_filter($cartItems, function ($item) {
                return !empty($item['is_selected']);
            });
            $items = array_values($items);
            if (empty($items)) {
                throw new Exception('No selected items to proceed.');
            }

            $this->validateReceiverName($orderData['receiver_name']);
            $this->validateReceiverPhone($orderData['receiver_phone']);
            $this->validateAddress($orderData['receiver_address']);

            $orderID = $this->orderModel->createOrder($orderData, $items);
            foreach ($items as $item) {
                $this->productModel->updateStockQuantity($item['product_id'], $item['quantity']);
            }

            $member = $this->memberModel->findById($member_id);
            $this->sendEmail($member['email'], $member['name'], $orderID);

            echo json_encode([
                'success' => true,
                'orderId' => $orderID,
                'amount' => $orderSummary['total'],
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

    public function updateOrderStatus()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        try {
            $order_id = $_POST['orderId'] ?? throw new Exception('Order ID cannot be null.');
            $payment_method = $_POST['paymentMethod'] ?? throw new Exception('Payment method cannot be null.');
            $status = $_POST['status'] ?? throw new Exception('Status cannot be null.');

            $this->orderModel->updateOrderStatus($order_id, $payment_method, $status);

            if ($status === 'Processing') {
                $order = $this->orderModel->getOrderById($order_id);
                if ($order && isset($order['member_id']) && isset($order['total_amount'])) {
                    $this->membershipModel->updateSpending($order['member_id'], $order['total_amount']);
                }
            }

            echo json_encode([
                'success' => true,
                'orderId' => $order_id,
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

    private function getOrderAmount()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        try {
            $orderId = $_GET['orderId'] ?? throw new Exception('Order ID cannot be null.');

            $order = $this->orderModel->getOrderById($orderId);

            echo json_encode([
                'success' => true,
                'amount' => $order['total_amount'],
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

    private function downloadReceipt()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $member_id = $_SESSION['member_id'];

        ob_clean();

        $logo = $_SERVER['DOCUMENT_ROOT'] . '/earth_grocer/public/images/logo.png';

        $orderId = $_GET['orderId'] ?? throw new Exception('Order ID cannot be null.');

        $order = $this->orderModel->getOrderById($orderId);
        $member = $this->memberModel->findById($member_id);
        $items = $this->orderModel->getOrderItems($orderId);
        $subtotal = $order['total_amount'] - $order['sst_amount'] - $order['shipping_fee'] + $order['promotion_value'];

        // Security check
        if ($order['member_id'] !== $_SESSION['member_id']) {
            throw new Exception('Unauthorized access.');
        }

        // Payment method label
        $paymentMethod = match ($order['payment_method']) {
            'cod'   => 'Cash on Delivery',
            'card'  => 'Card Payment',
            default => 'Earth Grocer Wallet',
        };

        require_once 'vendor/autoload.php';
        $pdf = new \TCPDF();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 11);

        $html = '
<style>
    * {
        font-family: helvetica, sans-serif;
    }

    .header {
        text-align: center;
        padding-bottom: 12px;
        margin-bottom: 18px;
        border-bottom: 2px solid #2c2c2c;
    }

    .header img {
        width: 85px;
        margin-bottom: 6px;
    }

    .title {
        font-size: 22px;
        font-weight: bold;
        letter-spacing: 1px;
    }

    .subtext {
        font-size: 11px;
        color: #555;
    }

    .info-wrapper {
        width: 100%;
        margin-bottom: 15px;
        font-size: 11px;
    }

    .info-table {
        width: 100%;
    }

    .info-label {
        font-weight: bold;
        color: #333;
        width: 30%;
    }

    .item-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        font-size: 11px;
    }

    .item-table th {
        border-bottom: 2px solid #000;
        padding: 6px;
        text-align: left;
        font-weight: bold;
    }

    .item-table td {
        border-bottom: 1px solid #ccc;
        padding: 6px;
    }

    .item-table th.right,
    .item-table td.right {
        text-align: right;
    }

    .summary {
        width: 45%;
        margin-left: auto;
        margin-top: 15px;
        font-size: 11px;
    }

    .summary table {
        width: 100%;
    }

    .summary td {
        padding: 4px 0;
    }

    .summary .label {
        text-align: left;
    }

    .summary .value {
        text-align: right;
    }

    .summary .total {
        border-top: 2px solid #000;
        font-weight: bold;
        font-size: 13px;
        padding-top: 6px;
    }

    .footer {
        text-align: center;
        font-size: 9px;
        color: #666;
        margin-top: 30px;
        border-top: 1px solid #aaa;
        padding-top: 8px;
    }
</style>

<div class="header">
    <img src="' . $logo . '" />
    <div class="title">Order Receipt</div>
</div>

<table width="100%" cellpadding="6" cellspacing="0" border="0" style="font-size:11px;">
    <tr>
        <td width="30%" style="font-weight:bold;">Order No:</td>
        <td width="70%">#' . $order['order_id'] . '</td>
    </tr>

    <tr>
        <td style="font-weight:bold;">Order Date:</td>
        <td>' . date('d M Y, h:i A', strtotime($order['date'])) . '</td>
    </tr>

    <tr>
        <td style="font-weight:bold;">Customer Name:</td>
        <td>' . htmlspecialchars($member['name']) . '</td>
    </tr>

    <tr>
        <td style="font-weight:bold; vertical-align:top;">Shipping Address:</td>
        <td>' . nl2br(htmlspecialchars($order['receiver_address'])) . '</td>
    </tr>

    <tr>
        <td style="font-weight:bold;">Payment Method:</td>
        <td>' . $paymentMethod . '</td>
    </tr>
</table>
<br>
<br>
<br>

<table class="item-table" width="100%" cellpadding="6" cellspacing="0" border="0">
    <tr style="border-bottom:2px solid #000;">
        <th width="40%" align="left">Item</th>
        <th width="20%" align="right">Unit Price (RM)</th>
        <th width="10%" align="right">Qty</th>
        <th width="20%" align="right">Subtotal (RM)</th>
    </tr>';

        foreach ($items as $item) {
            $html .= '
        <tr>
            <td width="40%" style="padding:6px 6px;">' . htmlspecialchars($item['product_name']) . '</td>
            <td width="20%" align="right" style="padding:6px 6px;">' . number_format($item['unit_price'], 2) . '</td>
            <td width="10%" align="right" style="padding:6px 6px;">' . $item['quantity'] . '</td>
            <td width="20%" align="right" style="padding:6px 6px;">' . number_format($item['subtotal'], 2) . '</td>
        </tr>';
        }

        $html .= '
</table>

<div class="summary">
    <p>Subtotal: RM ' . number_format($subtotal, 2) . '</p>
    <p>(+) SST: RM ' . number_format($order['sst_amount'], 2) . '</p>
    <p>(+) Shipping Fee: RM ' . number_format($order['shipping_fee'], 2) . '</p>
    <p>(-) Discount: RM ' . number_format($order['promotion_value'], 2) . '</p>
    <p><strong>Total Paid: RM ' . number_format($order['total_amount'], 2) . '</strong></p>
</div>

<div class="footer">
    <p>Generated on ' . date("d M Y, h:i A") . '</p>
    <p>This is a system-generated receipt. No signature is required.</p>
</div>
';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output("receipt_order_{$orderId}.pdf", 'D');
        exit;
    }


    private function sendEmail($email, $name, $orderId)
    {
        require_once __DIR__ . '/../../vendor/autoload.php';
        $emailConfig = require __DIR__ . '/../config/email.php';

        $baseUrl = 'http://localhost/earth_grocer';

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        try {
            $orderLink = "{$baseUrl}/index.php?controller=order&action=view&orderId={$orderId}";

            $subject = 'Order Confirmed - Earth Grocer';

            $body = "
            <h2>Hello {$name},</h2>
            <p>Thank you for your purchase at <strong>Earth Grocer</strong>.</p>

            <p>Your order <strong>#{$orderId}</strong> has been successfully confirmed.</p>

            <p>You can view your order details using the link below:</p>

            <p>
                <a href='{$orderLink}' 
                   style='background:#4CAF50;color:#ffffff;padding:10px 20px;
                          text-decoration:none;border-radius:4px;display:inline-block;'>
                    View Order
                </a>
            </p>

            <p>If you have any questions, feel free to contact our support team.</p>

            <p>Thank you for shopping with us.<br>
            <strong>Earth Grocer Team</strong></p>
        ";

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
            error_log("Order email could not be sent. Error: {$mail->ErrorInfo}");
        }
    }

    //front end show customer history (order_history.php) dengxia nong
    public function getMemberOrderHistoryData($memberId)
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        $orders = [];
        $totalOrdersCount = 0;
        $totalSpentAmount = 0.0;
        $totalPurchaseQuantity = 0;

        try {
            $orders = $this->orderModel->getOrdersByMemberId($memberId);
            foreach ($orders as $order) {
                $status = $order->order_status ?? '';

                if (!empty($order->items)) {
                    foreach ($order->items as $item) {
                        $productId = $item->product_id ?? null;

                        if ($productId) {
                            $productImages = $this->productModel->getImages($productId);
                            $item->image_url = !empty($productImages) ? $productImages[0] : 'images/default.png';
                        } else {
                            $item->image_url = 'images/default.png';
                        }
                    }
                }

                if ($status !== 'Cancelled') {
                    $totalOrdersCount++;

                    if (!empty($order->items)) {
                        foreach ($order->items as $item) {
                            $qty = intval($item->quantity ?? 0);
                            $totalPurchaseQuantity += $qty;
                        }
                    }
                    if ($status !== 'Pending') {
                        $totalSpentAmount += floatval($order->total_amount ?? 0);
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Order Controller Error (getMemberOrderHistoryData): " . $e->getMessage());
            return [
                'orders' => [],
                'stats' => ['total_orders' => 0, 'total_spent' => 0, 'total_quantity' => 0]
            ];
        }

        $orderStats = [
            'total_orders' => $totalOrdersCount,
            'total_spent' => $totalSpentAmount,
            'total_quantity' => $totalPurchaseQuantity,
        ];
        return [
            'orders' => $orders,
            'stats' => $orderStats,
        ];
    }
    private function getOrderDetails()
    {

        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        $orderId = $_GET['order_id'] ?? null;

        try {
            $rawItems = $this->orderModel->getOrderAndItems($orderId);

            $orderItems = [];
            foreach ($rawItems as $row) {
                $orderItems[] = (object)$row;
            }

            $orderInfo = $orderItems[0];
            $subtotal = 0;
            $totalQuantity = 0;
            $promotionValue = floatval($orderInfo->promotion_value ?? 0);

            foreach ($orderItems as $item) {
                $qty = intval($item->quantity ?? 0);
                $effectivePrice = (!empty($item->discounted_price) && $item->discounted_price > 0)
                    ? floatval($item->discounted_price)
                    : floatval($item->unit_price);
                $subtotal += ($qty * $effectivePrice);
                $totalQuantity += $qty;
                $item->display_price = $effectivePrice;
                $productId = $item->product_id ?? null;

                if ($productId) {
                    $productImages = $this->productModel->getImages($productId);
                    $item->image_url = !empty($productImages) ? $productImages[0] : 'images/default.jpg';
                } else {
                    $item->image_url = 'images/default.jpg';
                }
            }
            $sstAmount = floatval($orderInfo->sst_amount ?? 0);
            $shippingFee = floatval($orderInfo->shipping_fee ?? 0);
            $promotionValue = floatval($orderInfo->promotion_value ?? 0);
            $grandTotal = ($subtotal + $sstAmount + $shippingFee) - $promotionValue;

            ob_start();
            require __DIR__ . '/../views/order_details.php';
            $htmlOutput = ob_get_clean();

            echo json_encode([
                'success' => true,
                'html' => $htmlOutput
            ]);
            exit;
        } catch (Exception $e) {
            error_log("Ajax Error: " . $e->getMessage());
            echo json_encode(['error' => 'Server Error']);
            exit;
        }
    }

    //bu dong ni le xian
    private function getOrderTracking()
    {

        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        $orderId = $_GET['tracking_id'] ?? null;

        if (!$orderId) {
            echo json_encode(['success' => false, 'error' => 'Missing Order ID.']);
            exit;
        }

        try {
            $orderData = $this->orderModel->getOrderStatusTimelineData($orderId);

            if (!$orderData) {
                echo json_encode(['success' => false, 'error' => 'Order not found.']);
                exit;
            }
            $historyLog = $this->orderModel->getOrderHistory($orderId);

            $stepsDefinition = [
                'Pending' => ['label' => 'Order Pending', 'desc' => 'Waiting for customer to make payment.'],
                'Processing' => ['label' => 'Order Placed', 'desc' => 'Seller is preparing your order.'],
                'Shipped' => ['label' => 'Picked Up', 'desc' => 'Parcel has been picked up by courier.'],
                'Out Of Delivery' => ['label' => 'Out For Delivery', 'desc' => 'Courier is attempting delivery today.'],
                'Delivered' => ['label' => 'Delivered', 'desc' => 'Parcel has been delivered.'],
                'Completed' => ['label' => 'Order Completed', 'desc' => 'Order completed. Thank you!']
            ];

            $timelineSteps = [];
            foreach ($stepsDefinition as $statusKey => $info) {
                $timestamp = null;
                if (isset($historyLog[$statusKey])) {
                    $timestamp = $historyLog[$statusKey];
                } elseif ($statusKey === 'Processing' && isset($orderData->created_at)) {
                    $timestamp = $orderData->created_at;
                }

                $timelineSteps[$statusKey] = [
                    'label' => $info['label'],
                    'desc' => $info['desc'],
                    'date' => $timestamp ? date('d M Y', strtotime($timestamp)) : null,
                    'time' => $timestamp ? date('H:i', strtotime($timestamp)) : null,
                ];
            }

            ob_start();
            require __DIR__ . '/../views/shipping_timeline.php';
            $htmlOutput = ob_get_clean();

            echo json_encode(['success' => true, 'html' => $htmlOutput]);
            exit;
        } catch (Exception $e) {
            error_log("Tracking Ajax Error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Server Error']);
            exit;
        }
    }


    private function cancelOrder()
    {

        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        $orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
        $response = ['success' => false, 'error' => ''];

        try {
            if (!$orderId) throw new Exception("Invalid Order ID.");
            $order = $this->orderModel->getOrderById($orderId);
            $allowedStatuses = ['Pending', 'Processing'];

            if (!in_array($order['order_status'], $allowedStatuses)) {
                throw new Exception("Order cannot be cancelled at this stage: " . $order['order_status']);
            }
            $updateResult = $this->orderModel->updateStatus($orderId, 'Cancelled');

            if ($updateResult) {
                $items = $this->orderModel->getOrderItems($orderId);
                foreach ($items as $item) {

                    $this->productModel->restoreStockQuantity($item['product_id'], $item['quantity']);
                }

                $response['success'] = true;
                $_SESSION['successMessage'] = "Order #{$orderId} cancelled and stock restored.";
            } else {
                throw new Exception("Failed to update order status.");
            }
        } catch (Exception $e) {
            error_log("Cancellation Error: " . $e->getMessage());
            $response['error'] = $e->getMessage();
        }

        echo json_encode($response);
        exit;
    }

    private function completeOrder()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        header('Content-Type: application/json');

        $orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
        $response = ['success' => false, 'error' => ''];

        if (!$orderId) {
            $response['error'] = "Invalid Order ID.";
        } else {
            try {

                $updateResult = $this->orderModel->updateStatus($orderId, 'Completed');

                if ($updateResult) {
                    $response['success'] = true;
                } else {
                    $response['error'] = "Update failed or order not found.";
                }
            } catch (Exception $e) {
                error_log("Completion Error: " . $e->getMessage());
                $response['error'] = 'Server error.';
            }
        }

        echo json_encode($response);
        exit;
    }

    // Back-end portal 
    //order_list.php
    public function orderList()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        require_once __DIR__ . '/../helpers/HtmlHelper.php';
        $filters = [
            'order_id' => $_GET['order_id'] ?? '',
            'customer_name' => $_GET['customer_name'] ?? '',
            'status' => $_GET['status'] ?? '',
            'min_amount'    => $_GET['min_amount'] ?? '',
            'date_start' => $_GET['date_start'] ?? '',
            'date_end' => $_GET['date_end'] ?? ''
        ];

        [$orders, $currentPage, $totalPages] = paginate($this->orderModel, $filters);

        require_once __DIR__ . '/../views/cms/order_list.php';
    }
    private function cmsCreateOrder()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {


            try {
                $memberId       = $_POST['member_id'] ?? '';
                $receiverName   = trim($_POST['receiver_name'] ?? '');
                $countryCode = $_POST['country_code'] ?? '+60';
                $phoneNumber = trim($_POST['receiver_phone'] ?? '');
                $receiverAddress = trim($_POST['receiver_address'] ?? '');
                $paymentMethod   = $_POST['payment_method'] ?? 'Cash';
                $trackingCode = $this->generateTrackingCode();
                $promotionValue = (float)($_POST['promotion_value'] ?? 0);
                $remarks        = trim($_POST['remarks'] ?? '');
                $shippingFee     = (float)($_POST['shipping_fee'] ?? 0);
                $productIds = $_POST['product_id'] ?? [];
                $quantities = $_POST['quantity'] ?? [];
                $receiverPhone = $countryCode . $phoneNumber;


                $this->validateReceiverName($receiverName);
                $this->validateReceiverPhone($receiverPhone);
                $this->validateAddress($receiverAddress);
                $products = $this->validateProductIdsAndQuantities($productIds, $quantities);

                $orderItems = [];
                $calculatedTotal = 0;
                foreach ($products as $i => $product) {
                    $unitPrice = $product->product_price;
                    $rowSubtotal = $unitPrice * $quantities[$i];
                    $calculatedTotal += $rowSubtotal;
                    $orderItems[] = [
                        'product_id'      => $product->product_id,
                        'quantity'        => $quantities[$i],
                        'unit_price'      => $unitPrice,
                        'discounted_price' => 0,
                        'subtotal'        => $rowSubtotal
                    ];
                }
                $sstAmount = $calculatedTotal * 0.06;
                $grandTotal = ($calculatedTotal + $sstAmount + $shippingFee) - $promotionValue;

                $orderData = [
                    'member_id'       => $memberId,
                    'receiver_name'   => $receiverName,
                    'receiver_phone'  => $receiverPhone,
                    'receiver_address' => $receiverAddress,
                    'payment_method'  => $paymentMethod,
                    'tracking_code'   => $trackingCode,
                    'promotion_code'   => null,
                    'promotion_value' => $promotionValue,
                    'shipping_fee'     => $shippingFee,
                    'sst_amount'       => $sstAmount,
                    'total_amount'    => $grandTotal,
                    'remarks'         => $remarks,
                    'order_status'    => 'Processing'
                ];

                $newOrderId = $this->orderModel->createOrder($orderData, $orderItems);

                if (!$newOrderId) {
                    throw new Exception("Database Error: Failed to create order.");
                }

                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
                $this->membershipModel->updateSpending($memberId, $grandTotal);
                $_SESSION['successMessage'] = "Order #{$newOrderId} created successfully!";
                header("Location: index.php?controller=order&action=cms_order_list");
                exit;
            } catch (Exception $e) {
                $_SESSION['old_input'] = $_POST;
                $_SESSION['errorMessage'] = $e->getMessage();

                header("Location: index.php?controller=order&action=cms_create_order");
                exit;
            }
        } else {
            $members = $this->memberModel->findAll([]);
            $products = $this->productModel->getAll(PDO::FETCH_ASSOC);
            $trackingCodeValue = $this->generateTrackingCode();

            $members = array_map(function ($m) {
                return (array) $m;
            }, $members);
            $products = array_map(function ($p) {
                return (array) $p;
            }, $products);

            require __DIR__ . '/../views/cms/order_add.php';
        }
    }
    //check liao
    private function updateOrder()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $orderId = $_POST['order_id'] ?? null;

            $_SESSION['old_input'] = $_POST;
            unset($_SESSION['errors']);

            try {
                $rawItems = $this->orderModel->getOrderAndItems($orderId);
                if (empty($rawItems)) {
                    throw new Exception("Order not found.");
                }
                $oldOrder = $rawItems[0];

                $lockedStatuses = ['Shipped', 'Out Of Delivery', 'Delivered', 'Completed', 'Cancelled'];
                $isLocked = in_array($oldOrder->order_status, $lockedStatuses);

                $name = trim($_POST['receiver_name'] ?? '');
                $address = trim($_POST['receiver_address'] ?? '');
                $trackingCode = trim($_POST['tracking_code'] ?? '');
                $newStatus = $_POST['order_status'] ?? $oldOrder->order_status;
                if (strtolower($oldOrder->order_status) === 'pending' && strtolower($newStatus) === 'processing') {
                    throw new Exception("Cannot manually set to Processing. This status is reserved for successful customer payments.");
                }

                $countryCode = $_POST['country_code'] ?? '+60';
                $inputPhone = trim($_POST['receiver_phone'] ?? '');
                $fullPhone = $countryCode . $inputPhone;

                if (!$isLocked) {
                    if (empty($name)) {
                        throw new Exception("Receiver Name is required.");
                    } elseif (preg_match('/[0-9]/', $name)) {
                        throw new Exception("Receiver Name cannot contain numbers.");
                    } elseif (strlen($name) > 50) {
                        throw new Exception("Receiver Name cannot be longer than 50 characters.");
                    }

                    if (empty($inputPhone)) {
                        throw new Exception("Receiver Phone is required.");
                    } elseif (!ctype_digit($inputPhone)) {
                        throw new Exception("Receiver Phone must contain numbers only.");
                    } elseif (strlen($inputPhone) < 9 || strlen($inputPhone) > 11) {
                        throw new Exception("Receiver Phone must be between 9 and 11 digits.");
                    }

                    if (empty($address)) {
                        throw new Exception("Shipping Address is required.");
                    }
                }
                $updateData = [
                    'order_status' => $newStatus,
                    'tracking_code' => $trackingCode,
                    'receiver_name' => $isLocked ? $oldOrder->receiver_name : $name,
                    'receiver_phone' => $isLocked ? $oldOrder->receiver_phone : $fullPhone,
                    'receiver_address' => $isLocked ? $oldOrder->receiver_address : $address,
                ];

                $result = $this->orderModel->updateAdminOrder($orderId, $updateData);

                if (!$result) {
                    throw new Exception("Database Error: Failed to update order.");
                }
                $_SESSION['successMessage'] = "Order updated successfully!";
                unset($_SESSION['old_input']);
                unset($_SESSION['errorMessage']);
                header("Location: index.php?controller=order&action=cms_update_order&order_id=$orderId");
                exit;
            } catch (Exception $e) {
                $_SESSION['errorMessage'] = $e->getMessage();
                header("Location: index.php?controller=order&action=order_update&order_id=$orderId");

                header("Location: index.php?controller=order&action=cms_update_order&order_id=$orderId");
                exit;
            }
        } else {
            $orderId = $_GET['order_id'] ?? null;
            if (isset($_SESSION['old_input']['order_id']) && $_SESSION['old_input']['order_id'] != $orderId) {
                unset($_SESSION['old_input']);
                unset($_SESSION['errorMessage']);
            }

            $rawItems = $this->orderModel->getOrderAndItems($orderId);

            $order = $rawItems[0];

            $rawPhone = $order->receiver_phone ?? '';

            if (substr($rawPhone, 0, 3) === '+60') {
                $order->country_code = '+60';
                $order->receiver_phone = substr($rawPhone, 3);
            } else {
                if (preg_match('/^(\+\d{1,3})(.*)$/', $rawPhone, $matches)) {
                    $order->country_code = $matches[1];
                    $order->receiver_phone = $matches[2];
                } else {
                    $order->country_code = '+60';
                    $order->receiver_phone = $rawPhone;
                }
            }
            $order->phone_number = $order->receiver_phone;
            $order->items = $rawItems;
            foreach ($order->items as $item) {
                $productId = $item->product_id ?? null;
                if ($productId) {
                    $productImages = $this->productModel->getImages($productId);
                    $item->image_url = !empty($productImages) ? $productImages[0] : 'images/default.jpg';
                } else {
                    $item->image_url = 'images/default.jpg';
                }
            }
            $order->historyLog = $this->orderModel->getOrderHistory($orderId);

            require __DIR__ . '/../views/cms/order_edit.php';
        }
    }

    private function validateReceiverName($name)
    {
        if (empty($name)) {
            throw new Exception("Receiver Name is required.");
        } elseif (preg_match('/[0-9]/', $name)) {
            throw new Exception("Receiver Name cannot contain numbers.");
        } elseif (strlen($name) > 50) {
            throw new Exception("Receiver Name cannot be longer than 50 characters.");
        }
        return true;
    }

    private function validateReceiverPhone($phone)
    {
        if (empty($phone)) {
            throw new Exception("Receiver Phone is required.");
        }
        return true;
    }

    private function validateAddress($address)
    {
        if (empty($address)) {
            throw new Exception("Shipping Address is required.");
        }
        return true;
    }

    private function validateProductIdsAndQuantities($productIds, $quantities)
    {
        if (empty($productIds) || !is_array($productIds) || count($productIds) === 0) {
            throw new Exception("Please add at least one product.");
        }

        if (empty($quantities) || !is_array($quantities) || count($quantities) === 0) {
            throw new Exception("Please specify quantities for the products.");
        }

        $products = $this->productModel->getByIds($productIds);

        foreach ($products as $i => $product) {
            $qty = $quantities[$i];
            if (!is_numeric($qty) || intval($qty) <= 0) {
                throw new Exception("Quantities must be positive integers.");
            }
            if (intval($qty) > $product->product_quantity) {
                throw new Exception("Insufficient stock for product: " . $product->product_name . "." . $product->product_quantity . ' items left in stock.');
            }
        }

        return $products;
    }

    private function generateTrackingCode()
    {
        $lastCode = $this->orderModel->getLastTrackingCode();

        if (!$lastCode) {
            return "SPX0000000001";
        }
        $numberPart = str_replace('SPX', '', $lastCode);
        $nextNumber = (int)$numberPart + 1;
        return "SPX" . str_pad($nextNumber, 10, "0", STR_PAD_LEFT);
    }

    private function autoCancelPendingOrders()
    {
        $orders = $this->orderModel->getOrderByStatus('Pending');
        foreach ($orders as $order) {
            $items = $this->orderModel->getOrderItems($order['order_id']);
            foreach ($items as $item) {
                $this->productModel->restoreStockQuantity($item['product_id'], $item['quantity']);
            }
        }
        $orders = $this->orderModel->autoCancelPendingOrders();
    }
}
