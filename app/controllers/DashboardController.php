<?php
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/MemberModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

class DashboardController {
    private $productModel;
    private $memberModel;
    private $orderModel;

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

        $this->memberModel = new MemberModel();
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel();
    }

    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'index';

        switch ($action) {
            case 'index':
            default:
                $this->index();
                break;
        }
    }

    public function index() {
        $user = $_SESSION['user'] ?? ['name' => 'Guest'];
        $filter = $_GET['filter'] ?? 'daily';
        $date = $_GET['date'] ?? date('Y-m-d');
        $month = $_GET['month'] ?? date('Y-m');
        $year = $_GET['year'] ?? date('Y');
        $range = ['date_start' => $date, 'date_end' => $date];
        $activeVal = ($filter === 'daily') ? $date : (($filter === 'monthly') ? $month : $year);

        if ($filter === 'monthly') {
            $range = [
                'date_start' => $month . "-01",
                'date_end'   => date("Y-m-t", strtotime($month . "-01"))
            ];
        } elseif ($filter === 'yearly') {
            $range = [
                'date_start' => $year . "-01-01", 
                'date_end'   => $year . "-12-31"
            ];
        }

        try {
            $totalProductTypes = $this->productModel->countFiltered([]);
            $lowStockProducts = $this->productModel->countFiltered(['stock' => 'low_stock']);
            $outOfStockProducts = $this->productModel->countFiltered(['stock' => 'out_of_stock']);

            // Customer Stats (New Customers in period)
            $totalCustomers = $this->memberModel->countAll($range);

            $totalOrders = $this->orderModel->countAll($range);
            $totalCancelledOrders = $this->orderModel->countAll(array_merge($range, ['status' => 'Cancelled']));
            $salesByCategory = $this->orderModel->getSalesByCategory($filter, $activeVal);
           

        } catch (Exception $e) {
            $totalProductTypes = 0;
            $lowStockProducts = 0;
            $outOfStockProducts = 0;
            $totalCustomers = 0;
            $totalOrders = 0;
            $totalCancelledOrders = 0;
            $salesByCategory = [];
        }

        require_once __DIR__ . '/../views/cms/dashboard_view.php';
    }
}
