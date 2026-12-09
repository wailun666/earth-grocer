<?php require_once __DIR__ . '/Model.php';

class PromotionModel extends Model
{
    protected $table = 'promotion';

    public function findAll($filters = [], $page = null, $perPage = 10)
    {
        [$where, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT * FROM $this->table WHERE $where ORDER BY trash, promotion_id";

        if ($page !== null) {
            $offset = ($page - 1) * $perPage;
            $sql .= " LIMIT $perPage OFFSET $offset";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActivePromotions()
    {
        $today = date('Y-m-d');
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} 
        WHERE trash = 0 
        AND ((start_date IS NULL OR :today_start >= start_date) AND (end_date IS NULL OR :today_end <= end_date))
        AND banner IS NOT NULL
        "
        );
        $stmt->bindParam(':today_start', $today, PDO::PARAM_STR);
        $stmt->bindParam(':today_end', $today, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getActiveAutoPromotions(): array
    {
        $today = date('Y-m-d');
        $stmt = $this->conn->prepare(
            "SELECT promotion_id, type, value, category_id
             FROM {$this->table}
             WHERE trash = 0
               AND type IN ('Percentage', 'Fixed')
               AND code IS NULL
               AND value > 0
               AND (start_date IS NULL OR :today_start >= start_date)
               AND (end_date IS NULL OR :today_end <= end_date)
             ORDER BY promotion_id DESC"
        );
        $stmt->bindParam(':today_start', $today, PDO::PARAM_STR);
        $stmt->bindParam(':today_end', $today, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getHighestPercentagePromotion($category_id)
    {
        $today = date('Y-m-d');
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} 
        WHERE trash = 0 
        AND ((start_date IS NULL OR :today_start >= start_date) AND (end_date IS NULL OR :today_end <= end_date))
        AND (category_id IS NULL OR category_id = :category_id)
        AND type = 'Percentage'
        AND code IS NULL
        ORDER BY value DESC
        LIMIT 1"
        );
        $stmt->bindParam(':today_start', $today, PDO::PARAM_STR);
        $stmt->bindParam(':today_end', $today, PDO::PARAM_STR);
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getHighestFixedPromotion($category_id)
    {
        $today = date('Y-m-d');
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} 
        WHERE trash = 0 
        AND ((start_date IS NULL OR :today_start >= start_date) AND (end_date IS NULL OR :today_end <= end_date))
        AND (category_id IS NULL OR category_id = :category_id)
        AND type = 'Fixed'
        AND code IS NULL
        ORDER BY value DESC
        LIMIT 1"
        );
        $stmt->bindParam(':today_start', $today, PDO::PARAM_STR);
        $stmt->bindParam(':today_end', $today, PDO::PARAM_STR);
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPromotionByID($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE promotion_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function editPromotion($promotion)
    {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET title = :title, banner = :banner, code = :code, description = :description, type = :type, value = :value, min_spend = :min_spend, category_id = :category_id, start_date = :start_date, end_date = :end_date, trash = :trash WHERE promotion_id = :id");
        $stmt->bindParam(':title', $promotion['title'], PDO::PARAM_STR);
        $stmt->bindParam(':banner', $promotion['banner'], PDO::PARAM_STR);
        $stmt->bindParam(':code', $promotion['code'], PDO::PARAM_STR);
        $stmt->bindParam(':description', $promotion['description'], PDO::PARAM_STR);
        $stmt->bindParam(':type', $promotion['type'], PDO::PARAM_STR);
        $stmt->bindParam(':value', $promotion['value'], PDO::PARAM_STR);
        $stmt->bindParam(':min_spend', $promotion['min_spend'], PDO::PARAM_STR);
        $stmt->bindParam(':category_id', $promotion['category_id'], PDO::PARAM_INT);
        $stmt->bindParam(':start_date', $promotion['start_date'], PDO::PARAM_STR);
        $stmt->bindParam(':end_date', $promotion['end_date'], PDO::PARAM_STR);
        $trashValue = ($promotion['trash'] === 'true') ? 1 : 0;
        $stmt->bindParam(':trash', $trashValue, PDO::PARAM_INT);
        $stmt->bindParam(':id', $promotion['promotion_id'], PDO::PARAM_INT);
        $promotion = $stmt->execute();
        return $promotion;
    }

    public function addPromotion($promotion)
    {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (title, banner, code, description, type, value, min_spend, category_id, start_date, end_date, trash) VALUES (:title, :banner, :code, :description, :type, :value, :min_spend, :category_id, :start_date, :end_date, :trash)");
        $stmt->bindParam(':title', $promotion['title'], PDO::PARAM_STR);
        $stmt->bindParam(':banner', $promotion['banner'], PDO::PARAM_STR);
        $stmt->bindParam(':code', $promotion['code'], PDO::PARAM_STR);
        $stmt->bindParam(':description', $promotion['description'], PDO::PARAM_STR);
        $stmt->bindParam(':type', $promotion['type'], PDO::PARAM_STR);
        $stmt->bindParam(':value', $promotion['value'], PDO::PARAM_STR);
        $stmt->bindParam(':min_spend', $promotion['min_spend'], PDO::PARAM_STR);
        $stmt->bindParam(':category_id', $promotion['category_id'], PDO::PARAM_INT);
        $stmt->bindParam(':start_date', $promotion['start_date'], PDO::PARAM_STR);
        $stmt->bindParam(':end_date', $promotion['end_date'], PDO::PARAM_STR);
        $trashValue = ($promotion['trash'] === 'true') ? 1 : 0;
        $stmt->bindParam(':trash', $trashValue, PDO::PARAM_INT);
        $promotion = $stmt->execute();
        return $promotion;
    }

    public function getActivePromotionByCode($code)
    {
        $today = date('Y-m-d');
        $stmt = $this->conn->prepare("
        SELECT * FROM $this->table 
        WHERE trash = 0
        AND ((start_date IS NULL OR :today_start >= start_date) AND (end_date IS NULL OR :today_end <= end_date))
        AND BINARY code = :code
        LIMIT 1");
        $stmt->bindParam(':today_start', $today, PDO::PARAM_STR);
        $stmt->bindParam(':today_end', $today, PDO::PARAM_STR);
        $stmt->bindParam(':code', $code, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateStatusById($id)
    {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET trash = !trash WHERE promotion_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function countAll($filters = [])
    {
        [$where, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT COUNT(*) FROM $this->table WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function buildFilterQuery($filters = [])
    {
        $where = "1=1";
        $params = [];

        if (!empty($filters['title'])) {
            $where .= " AND title LIKE :title";
            $params[':title'] = "%" . $filters['title'] . "%";
        }
        if (!empty($filters['code'])) {
            $where .= " AND code LIKE :code";
            $params[':code'] = "%" . $filters['code'] . "%";
        }
        if (!empty($filters['start_date'])) {
            $where .= " AND (start_date IS NULL OR start_date <= :start_date)";
            $params[':start_date'] = $filters['start_date'] . " 00:00:00";
        }
        if (!empty($filters['end_date'])) {
            $where .= " AND (end_date IS NULL OR end_date >= :end_date)";
            $params[':end_date'] = $filters['end_date'] . " 23:59:59";
        }
        if (!empty($filters['trash'])) {
            if ($filters['trash'] === 'true' || $filters['trash'] === '1') {
                $where .= " AND trash = 1";
            } elseif ($filters['trash'] === 'false' || $filters['trash'] === '0') {
                $where .= " AND trash = 0";
            }
        }

        return [$where, $params];
    }
}
