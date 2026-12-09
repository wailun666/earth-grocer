<?php
require_once __DIR__ . '/Model.php';

class RatingModel extends Model
{
    protected $table = 'ratings';

    public function __construct()
    {
        parent::__construct();
    }

    public function addRating($data)
    {
        try {
            $this->conn->beginTransaction();

            $sql = "INSERT INTO {$this->table} 
                (order_item_id, rating_score, review_text, is_anonymous, is_modified, created_at) 
                VALUES 
                (:item_id, :score, :text, :anon, :modified, NOW())";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':item_id', $data['order_item_id'], PDO::PARAM_INT);
            $stmt->bindValue(':score', $data['rating_score'], PDO::PARAM_INT);
            $stmt->bindValue(':text', $data['review_text']);
            $stmt->bindValue(':modified', $data['is_modified'], PDO::PARAM_INT);
            $stmt->bindValue(':anon', $data['is_anonymous'], PDO::PARAM_INT); // 1 or 0

            $stmt->execute();

            $sqlItem = "UPDATE order_item SET is_rated = 1 WHERE order_item_id = :item_id";
            $stmtItem = $this->conn->prepare($sqlItem);
            $stmtItem->bindValue(':item_id', $data['order_item_id'], PDO::PARAM_INT);
            $stmtItem->execute();

            $this->conn->commit();
            return true;

        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("RatingModel Error (addRating): " . $e->getMessage());
            return false;
        }
    }

    public function getRatingByOrderItem($orderItemId)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE order_item_id = :item_id LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':item_id', $orderItemId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("RatingModel Error: " . $e->getMessage());
            return null;
        }
    }

    public function updateCustomerRating($data)
    {
        try {
            $sql = "UPDATE {$this->table} SET 
                        rating_score = :score,
                        review_text = :text,
                        is_anonymous = :anon,
                        is_modified = 1,
                        updated_at = NOW()
                    WHERE order_item_id = :item_id";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':score', $data['rating_score'], PDO::PARAM_INT);
            $stmt->bindValue(':text', $data['review_text']);
            $stmt->bindValue(':anon', $data['is_anonymous'], PDO::PARAM_INT);
            $stmt->bindValue(':item_id', $data['order_item_id'], PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update Error: " . $e->getMessage());
            return false;
        }
    }

    public function getReviewsByProductId($productId, $currentMemberId = null)
    {
        try {
            $sql = "SELECT 
                        r.rating_score, 
                        r.review_text, 
                        r.is_anonymous, 
                        r.updated_at, 
                        r.admin_reply, 
                        r.reply_at,
                        o.member_id,
                        m.name AS username
                    FROM {$this->table} r
                    LEFT JOIN order_item oi ON r.order_item_id = oi.order_item_id
                    LEFT JOIN orders o ON oi.order_id = o.order_id
                    LEFT JOIN member m ON o.member_id = m.member_id
                    WHERE oi.product_id = :product_id 
                    ORDER BY 
                        (o.member_id = :current_member_id) DESC, 
                        r.created_at DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':current_member_id', $currentMemberId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_OBJ);

        } catch (PDOException $e) {
            error_log("RatingModel Error (getReviewsByProductId): " . $e->getMessage());
            return [];
        }
    }
    // ==========================================
    //       Back-End Functions (Admin)
    // ==========================================
    public function getRatingById($ratingId)
    {
        try {
            $sql = "SELECT 
                        r.*,
                        p.product_name, 
                        m.name AS customer_name,
                        m.email AS customer_email

                    FROM {$this->table} r
                    LEFT JOIN order_item oi ON r.order_item_id = oi.order_item_id
                    LEFT JOIN product p ON oi.product_id = p.product_id
                    LEFT JOIN orders o ON oi.order_id = o.order_id
                    LEFT JOIN member m ON o.member_id = m.member_id
                    
                    WHERE r.rating_id = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $ratingId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_OBJ);

        } catch (PDOException $e) {
            die("SQL ERROR: " . $e->getMessage());
        }
    }
    private function buildQuery($filters)
    {
        $where = "1 = 1";
        $params = [];

        if (!empty($filters['product_name'])) {
            $where .= " AND p.product_name LIKE :pname";
            $params[':pname'] = "%" . $filters['product_name'] . "%";
        }
        if (!empty($filters['rating_score'])) {
            $where .= " AND r.rating_score = :score";
            $params[':score'] = (int) $filters['rating_score'];
        }
        if (!empty($filters['reply_status'])) {
            if ($filters['reply_status'] === 'Replied') {
                $where .= " AND r.admin_reply IS NOT NULL AND r.admin_reply != ''";
            } elseif ($filters['reply_status'] === 'Pending') {
                $where .= " AND (r.admin_reply IS NULL OR r.admin_reply = '')";
            }
        }
        if (!empty($filters['review_text'])) {
            $where .= " AND r.review_text LIKE :rtext";
            $params[':rtext'] = "%" . $filters['review_text'] . "%";
        }

        return [$where, $params];
    }
    public function findAll($filters = [], $page = 1, $perPage = 10)
    {
        try {
            [$where, $params] = $this->buildQuery($filters);
            $sql = "SELECT r.*, p.product_name, m.name AS customer_name 
                    FROM {$this->table} r
                    LEFT JOIN order_item oi ON r.order_item_id = oi.order_item_id
                    LEFT JOIN product p ON oi.product_id = p.product_id
                    LEFT JOIN orders o ON oi.order_id = o.order_id
                    LEFT JOIN member m on o.member_id = m.member_id
                    WHERE $where 
                    ORDER BY (r.admin_reply IS NULL OR r.admin_reply = '') DESC, r.created_at DESC 
                    LIMIT :limit OFFSET :offset";

            $offset = ($page - 1) * $perPage;
            $stmt = $this->conn->prepare($sql);

            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }

            $stmt->bindValue(':limit', (int) $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_OBJ);

        } catch (PDOException $e) {
            error_log("RatingModel Error (findAll): " . $e->getMessage());
            return [];
        }
    }
    public function countAll($filters = [])
    {
        try {
            [$where, $params] = $this->buildQuery($filters);

            $sql = "SELECT COUNT(*) as total 
                        FROM {$this->table} r
                        LEFT JOIN order_item oi ON r.order_item_id = oi.order_item_id
                        LEFT JOIN product p ON oi.product_id = p.product_id
                        WHERE $where";

            $stmt = $this->conn->prepare($sql);

            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }

            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_OBJ);
            return $row ? (int) $row->total : 0;

        } catch (PDOException $e) {
            error_log("RatingModel Error (countAll): " . $e->getMessage());
            return 0;
        }
    }

    public function updateRatingDetails($ratingId, $data)
    {
        try {
            $replyAtSql = !empty($data['admin_reply']) ? ", reply_at = NOW()" : ", reply_at = NULL";
            $sql = "UPDATE {$this->table} 
                    SET admin_reply = :reply,
                        updated_at = NOW()
                        {$replyAtSql}
                    WHERE rating_id = :id";

            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(':reply', $data['admin_reply']);
            $stmt->bindValue(':id', $ratingId, PDO::PARAM_INT);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("RatingModel Update Failed: " . $e->getMessage());
            return false;
        }
    }

}