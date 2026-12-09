<?php
require_once __DIR__ . '/Model.php';

class OrderModel extends Model
{
    protected $table = 'orders';

    public function __construct()
    {
        parent::__construct();
    }

    public function getOrderByMemberIDAndPromotionCode($member_id, $promotion_code)
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
            WHERE member_id = :member_id 
            AND promotion_code = :promotion_code";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $member_id, PDO::PARAM_INT);
            $stmt->bindValue(':promotion_code', $promotion_code, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("OrderModel Error (getOrderByMemberIDAndPromotionCode): " . $e->getMessage());
        }
    }

    public function updateOrderStatus($order_id, $payment_method, $status)
    {
        try {
            $stmt = $this->conn->prepare("
            UPDATE orders 
            SET payment_method = :payment_method, order_status = :order_status
            WHERE order_id = :order_id");

            return $stmt->execute([
                ':payment_method' => $payment_method,
                ':order_status' => $status,
                ':order_id' => $order_id,
            ]);
        } catch (PDOException $e) {
            error_log("OrderModel Error (updateOrderStatus): " . $e->getMessage());
        }
    }

    public function getAllOrders()
    {
        try {

            $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("OrderModel Error (getAllOrders): " . $e->getMessage());
        }
    }

    public function getOrderById($orderId)
    {
        try {

            $sql = "SELECT * FROM {$this->table} WHERE order_id = :order_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("OrderModel Error (getOrderById): " . $e->getMessage());
            return null;
        }
    }

    public function getOrderByStatus($status)
    {
        try {

            $sql = "SELECT * FROM {$this->table} WHERE order_status = :status";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':status', $status, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("OrderModel Error (getOrderByStatus): " . $e->getMessage());
            return null;
        }
    }

    public function getOrderItems($orderId)
    {
        try {
            $sql = "SELECT oi.*, p.product_name, pi.image_url,
                       IFNULL(r.is_modified, 0) AS is_modified,
                       CASE WHEN r.rating_id IS NOT NULL THEN 1 ELSE 0 END AS is_rated
                FROM order_item oi
                JOIN product p ON oi.product_id = p.product_id
                LEFT JOIN product_image pi ON p.product_id = pi.product_id 
                LEFT JOIN ratings r ON r.order_item_id = oi.order_item_id
                WHERE oi.order_id = :order_id
                GROUP BY oi.order_item_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("OrderModel Error (getOrderItems): " . $e->getMessage());
            return [];
        }
    }

    public function getOrdersByMemberId($memberId)
    {
        try {
            $sqlOrders = "SELECT * FROM {$this->table} 
                        WHERE member_id = :member_id 
                        ORDER BY 
                        CASE WHEN order_status = 'Cancelled' THEN 1 ELSE 0 END ASC, 
                        created_at DESC";

            $stmtOrders = $this->conn->prepare($sqlOrders);
            $stmtOrders->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmtOrders->execute();
            $orders = $stmtOrders->fetchAll(PDO::FETCH_OBJ);
            $orderIds = array_column($orders, 'order_id');
            $itemsByOrder = $this->getBatchOrderItems($orderIds);

            foreach ($orders as $order) {
                $order->items = $itemsByOrder[$order->order_id] ?? [];
            }

            return $orders;
        } catch (PDOException $e) {
            error_log("OrderModel Error (getOrdersByMemberId): " . $e->getMessage());
            return [];
        }
    }

    public function getBatchOrderItems(array $orderIds)
    {
        if (empty($orderIds)) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

            $sql = "SELECT 
                    oi.*, 
                    p.product_name, 
                    p.product_brand_id 
                    FROM order_item oi
                    LEFT JOIN product p ON oi.product_id = p.product_id
                    WHERE oi.order_id IN ($placeholders)";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($orderIds);

            $items = $stmt->fetchAll(PDO::FETCH_OBJ);

            $itemsByOrder = [];
            foreach ($items as $item) {
                $itemsByOrder[$item->order_id][] = $item;
            }

            return $itemsByOrder;
        } catch (PDOException $e) {
            error_log("OrderModel Error (getBatchOrderItems): " . $e->getMessage());
            return [];
        }
    }

    //update order back end
    public function getOrderAndItems($orderId)
    {
        try {
            $sql = "SELECT 
                    o.*,       
                    oi.*,      
                    p.*,
                    IFNULL(r.is_modified, 0) AS is_modified,
                    CASE WHEN r.rating_id IS NOT NULL THEN 1 ELSE 0 END AS is_rated
                FROM 
                    orders o
                LEFT JOIN 
                    order_item oi ON o.order_id = oi.order_id
                LEFT JOIN 
                    product p ON oi.product_id = p.product_id
                LEFT JOIN 
                    ratings r ON r.order_item_id = oi.order_item_id
                WHERE 
                    o.order_id = :order_id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("OrderModel Error (getOrderAndItems): " . $e->getMessage());
            return [];
        }
    }

    public function getOrderStatusTimelineData($orderId)
    {
        try {
            $sql = "SELECT order_id, order_status, date 
                FROM {$this->table} 
                WHERE order_id = :order_id 
                LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("Timeline Data Error: " . $e->getMessage());
            return null;
        }
    }

    // back-end portal

    private function buildFilterQuery($filters = [])
    {
        $where = "1 = 1";
        $params = [];

        if (!empty($filters['order_id'])) {
            $where .= " AND o.order_id LIKE :order_id";
            $params[':order_id'] = "%" . $filters['order_id'] . "%";
        }
        if (!empty($filters['customer_name'])) {
            $where .= " AND (m.name LIKE :customer_name)";
            $params[':customer_name'] = "%" . $filters['customer_name'] . "%";
        }
        if (!empty($filters['status'])) {
            $where .= " AND o.order_status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['date_start'])) {
            $where .= " AND o.created_at >= :date_start";
            $params[':date_start'] = $filters['date_start'] . " 00:00:00";
        }
        if (!empty($filters['date_end'])) {
            $where .= " AND o.created_at <= :date_end";
            $params[':date_end'] = $filters['date_end'] . " 23:59:59";
        }
        if (!empty($filters['min_amount'])) {
            $where .= " AND o.total_amount >= :min_amount";
            $params[':min_amount'] = (float)$filters['min_amount'];
        }

        return [$where, $params];
    }

    public function findAll($filters = [], $page = null, $perPage = 10)
    {
        [$where, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT o.*, m.name AS member_name 
                FROM {$this->table} o 
                LEFT JOIN member m ON o.member_id = m.member_id 
                WHERE $where 
                ORDER BY o.created_at DESC";

        if ($page !== null) {
            $offset = ($page - 1) * $perPage;
            $sql .= " LIMIT $perPage OFFSET $offset";
        }

        $stmt = $this->conn->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function countAll($filters = [])
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $sql = "SELECT COUNT(*) 
                FROM {$this->table} o 
                LEFT JOIN member m ON o.member_id = m.member_id 
                WHERE $where";

        $stmt = $this->conn->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }

        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function createOrder($data, $items)
    {
        $this->conn->beginTransaction();

        $sqlOrder = "INSERT INTO orders 
                (member_id, total_amount, sst_amount, shipping_fee, order_status, payment_method, tracking_code,
                 receiver_name, receiver_phone, receiver_address, remarks, promotion_code, promotion_value)
                VALUES 
                (:mid, :total, :sst, :shipping, :status, :pay, :track, 
                 :rname, :rphone, :raddr, :remarks, :promocode, :promovalue)";

        $stmt = $this->conn->prepare($sqlOrder);

        $stmt->bindValue(':mid', $data['member_id'], PDO::PARAM_INT);
        $stmt->bindValue(':total', $data['total_amount'], PDO::PARAM_STR);
        $stmt->bindValue(':sst', $data['sst_amount'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping', $data['shipping_fee'], PDO::PARAM_STR);
        $stmt->bindValue(':status', $data['order_status'], PDO::PARAM_STR);
        $stmt->bindValue(':pay', $data['payment_method'], PDO::PARAM_STR);
        $stmt->bindValue(':track', $data['tracking_code'], PDO::PARAM_STR);
        $stmt->bindValue(':rname', $data['receiver_name'], PDO::PARAM_STR);
        $stmt->bindValue(':rphone', $data['receiver_phone'], PDO::PARAM_STR);
        $stmt->bindValue(':raddr', $data['receiver_address'], PDO::PARAM_STR);
        $stmt->bindValue(':remarks', $data['remarks'], PDO::PARAM_STR);
        $stmt->bindValue(':promocode',  $data['promotion_code'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':promovalue', $data['promotion_value'], PDO::PARAM_STR);

        $stmt->execute();

        $newOrderId = $this->conn->lastInsertId();

        $sqlItem = "INSERT INTO order_item 
                (order_id, product_id, quantity, unit_price, discounted_price, subtotal)
                VALUES 
                (:oid, :pid, :qty, :price, :disc, :sub)";

        $stmtItem = $this->conn->prepare($sqlItem);

        foreach ($items as $item) {
            $stmtItem->bindValue(':oid', $newOrderId, PDO::PARAM_INT);
            $stmtItem->bindValue(':pid', $item['product_id'], PDO::PARAM_INT);
            $stmtItem->bindValue(':qty', $item['quantity'], PDO::PARAM_INT);
            $stmtItem->bindValue(':price', $item['unit_price']);
            $stmtItem->bindValue(':disc', $item['discounted_price'] ?? $item['unit_price']);
            $stmtItem->bindValue(':sub', $item['subtotal']);
            $stmtItem->execute();
        }


        $sqlLog = "INSERT INTO order_status_log (order_id, status, created_at) VALUES (:oid, 'Processing', NOW())";
        $stmtLog = $this->conn->prepare($sqlLog);
        $stmtLog->bindValue(':oid', $newOrderId, PDO::PARAM_INT);
        $stmtLog->execute();
        $this->conn->commit();
        return $newOrderId;
    }
    public function updateAdminOrder($orderId, $data)
    {
        try {
            $stmtGet = $this->conn->prepare("SELECT order_status FROM {$this->table} WHERE order_id = :id");
            $stmtGet->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmtGet->execute();
            $currentOrder = $stmtGet->fetch(PDO::FETCH_OBJ);

            $oldStatus = $currentOrder->order_status ?? null;
            $newStatus = $data['order_status'];

            $this->conn->beginTransaction();
            $sql = "UPDATE {$this->table} 
                    SET order_status = :status, 
                        receiver_name = :rname,
                        receiver_phone = :rphone,
                        receiver_address = :raddr,
                        updated_at = NOW()
                    WHERE order_id = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':status', $data['order_status']);
            $stmt->bindValue(':rname',  $data['receiver_name']);
            $stmt->bindValue(':rphone', $data['receiver_phone']);
            $stmt->bindValue(':raddr',  $data['receiver_address']);
            $stmt->bindValue(':id',     $orderId, PDO::PARAM_INT);
            $stmt->execute();

            if ($oldStatus !== $newStatus) {
                $sqlLog = "INSERT INTO order_status_log (order_id, status, created_at) VALUES (:oid, :status, NOW())";
                $stmtL = $this->conn->prepare($sqlLog);
                $stmtL->bindValue(':oid', $orderId, PDO::PARAM_INT);
                $stmtL->bindValue(':status', $newStatus);
                $stmtL->execute();
            }

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Admin Update Error: " . $e->getMessage());
            return false;
        }
    }


    //complete order
    public function updateStatus($orderId, $status)
    {
        try {
            $this->conn->beginTransaction();

            $query = "UPDATE " . $this->table . " 
                    SET order_status = :status, updated_at = NOW() 
                    WHERE order_id = :order_id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            $rowsAffected = $stmt->rowCount();

            if ($rowsAffected > 0) {
                $sqlLog = "INSERT INTO order_status_log (order_id, status, created_at) VALUES (:oid, :status, NOW())";
                $stmtLog = $this->conn->prepare($sqlLog);
                $stmtLog->bindParam(':oid', $orderId, PDO::PARAM_INT);
                $stmtLog->bindParam(':status', $status, PDO::PARAM_STR);
                $stmtLog->execute();
            }

            $this->conn->commit();
            return $rowsAffected > 0;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Order Update Status Failed: " . $e->getMessage());
            return false;
        }
    }

    //update order back end
    public function getOrderHistory($orderId)
    {
        $sql = "SELECT status, created_at FROM order_status_log WHERE order_id = :oid ORDER BY created_at ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':oid', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_OBJ);

        $logs = [];
        foreach ($rows as $row) {
            $logs[$row->status] = $row->created_at;
        }
        return $logs;
    }

    // get pending order of a member
    public function getPendingOrderByMemberId($member_id)
    {
        try {
            $query = "SELECT * FROM orders
                WHERE order_status = 'Pending'
                AND member_id = :id ";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':id', $member_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Pending Order Failed: " . $e->getMessage());
            return false;
        }
    }

    // payment pending more than 24 hours -> cancelled
    public function autoCancelPendingOrders()
    {
        try {
            $query = "UPDATE orders
                SET status = 'Cancelled'
                WHERE order_status = 'Pending'
                AND created_at <= NOW() - INTERVAL 24 HOUR";

            $stmt = $this->conn->prepare($query);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Check Pending Failed: " . $e->getMessage());
            return false;
        }
    }

    public function getLastTrackingCode()
    {
        $sql = "SELECT tracking_code FROM orders 
                WHERE tracking_code LIKE 'SPX%' 
                ORDER BY order_id DESC LIMIT 1";

        $result = $this->conn->query($sql);
        return $result ? $result->fetchColumn() : false;
    }

    public function getSalesByCategory($filter, $value)
    {

        $condition = "1=1";
        if ($filter === 'daily') {
            $condition = "DATE(o.created_at) = " . $this->conn->quote($value);
        } elseif ($filter === 'monthly') {
            $condition = "DATE_FORMAT(o.created_at, '%Y-%m') = " . $this->conn->quote($value);
        } elseif ($filter === 'yearly') {
            $condition = "YEAR(o.created_at) = " . $this->conn->quote($value);
        }

        $sql = "SELECT 
                    c.category_name, 
                    SUM(oi.subtotal) as total_sales
                FROM category c
                JOIN product p ON c.category_id = p.product_category_id
                JOIN order_item oi ON p.product_id = oi.product_id
                JOIN orders o ON oi.order_id = o.order_id
                WHERE $condition AND o.order_status != 'Cancelled'
                GROUP BY c.category_id
                ORDER BY total_sales DESC";

        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_NUM);
    }

    /**
     * Top selling products for the current month (by quantity sold).
     *
     * Uses order_item.created_at to determine "current month" and excludes unpaid/cancelled orders.
     *
     * @return array<int, array{product_id: string|int, total_sold: string|int}>
     */
    public function getTopSellingProductIdsCurrentMonth(int $limit = 5): array
    {
        $limit = max(1, (int)$limit);

        try {
            $sql = "
                SELECT
                    oi.product_id,
                    SUM(oi.quantity) AS total_sold
                FROM order_item oi
                INNER JOIN orders o ON o.order_id = oi.order_id
                INNER JOIN product p ON p.product_id = oi.product_id
                WHERE oi.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                  AND oi.created_at <  DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)
                  AND o.order_status NOT IN ('Cancelled', 'Pending')
                  AND (p.trash = FALSE OR p.trash IS NULL)
                GROUP BY oi.product_id
                ORDER BY total_sold DESC, oi.product_id DESC
                LIMIT {$limit}
            ";

            $stmt = $this->conn->query($sql);
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (PDOException $e) {
            error_log("OrderModel Error (getTopSellingProductIdsCurrentMonth): " . $e->getMessage());
            return [];
        }
    }
}
