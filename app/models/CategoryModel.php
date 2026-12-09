<?php
require_once __DIR__ . '/Model.php';

class CategoryModel extends Model
{
    /**
     * Create a new category.
     */
    public function create(array $data)
    {
        try {
            $sql = "INSERT INTO category (category_name, parent_id, trash) 
                    VALUES (:name, :parent_id, :trash)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':name', $data['category_name'], PDO::PARAM_STR);
            $stmt->bindValue(':parent_id', $data['parent_id'] ?: null, $data['parent_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':trash', !empty($data['trash']) ? 1 : 0, PDO::PARAM_BOOL);
            $stmt->execute();

            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("PDO Error (Category create): " . $e->getMessage());
            throw new Exception("Failed to create category");
        }
    }

    /**
     * Update an existing category.
     */
    public function update($categoryId, array $data)
    {
        try {
            $sql = "UPDATE category
                    SET category_name = :name,
                        parent_id = :parent_id
                    WHERE category_id = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(':name', $data['category_name'], PDO::PARAM_STR);
            $stmt->bindValue(':parent_id', $data['parent_id'] ?: null, $data['parent_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->execute();

            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("PDO Error (Category update): " . $e->getMessage());
            throw new Exception("Failed to update category");
        }
    }

    /**
     * Update category active/trashed status.
     */
    public function updateStatus(int $categoryId, bool $trashed): bool
    {
        try {
            $sql = "UPDATE category SET trash = :trash WHERE category_id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(':trash', $trashed ? 1 : 0, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("PDO Error (Category updateStatus): " . $e->getMessage());
            throw new Exception("Failed to update category status");
        }
    }

    /**
     * Find by ID.
     */
    public function findById($categoryId, $includeTrashed = false)
    {
        $where = "c.category_id = :id";
        if (!$includeTrashed) {
            $where .= " AND (c.trash = FALSE OR c.trash IS NULL)";
        }

        $sql = "SELECT c.category_id, c.category_name, c.parent_id, c.trash, c.created_at, c.updated_at,
                       p.category_name AS parent_name
                FROM category c
                LEFT JOIN category p ON c.parent_id = p.category_id
                WHERE $where";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Find by exact name (active only unless includeTrashed).
     */
    public function findByName($name, $includeTrashed = false)
    {
        $where = "category_name = :name";
        if (!$includeTrashed) {
            $where .= " AND (trash = FALSE OR trash IS NULL)";
        }
        $sql = "SELECT * FROM category WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Build filter query.
     */
    private function buildFilterQuery($filters = [])
    {
        $where = "1=1";
        $params = [];

        $status = $filters['status'] ?? '';
        if ($status === 'trashed') {
            $where .= " AND c.trash = TRUE";
        } elseif ($status === 'all') {
            // no condition
        } else {
            $where .= " AND (c.trash = FALSE OR c.trash IS NULL)";
        }

        if (!empty($filters['category_name'])) {
            $where .= " AND c.category_name LIKE :category_name";
            $params[':category_name'] = '%' . $filters['category_name'] . '%';
        }

        if (!empty($filters['parent_id'])) {
            $where .= " AND c.parent_id = :parent_id";
            $params[':parent_id'] = $filters['parent_id'];
        }

        if (!empty($filters['date_start'])) {
            $where .= " AND c.created_at >= :date_start";
            $params[':date_start'] = $filters['date_start'] . " 00:00:00";
        }

        if (!empty($filters['date_end'])) {
            $where .= " AND c.created_at <= :date_end";
            $params[':date_end'] = $filters['date_end'] . " 23:59:59";
        }

        return [$where, $params];
    }

    /**
     * List with optional pagination.
     */
    public function findAll($filters = [], $page = null, $perPage = 10)
    {
        [$where, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT c.category_id, c.category_name, c.parent_id, c.trash, c.created_at, c.updated_at,
                       p.category_name AS parent_name
                FROM category c
                LEFT JOIN category p ON c.parent_id = p.category_id
                WHERE $where
                ORDER BY c.created_at DESC";

        if ($page !== null) {
            $offset = ($page - 1) * $perPage;
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit'] = (int)$perPage;
            $params[':offset'] = (int)$offset;
        }

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            if (in_array($key, [':limit', ':offset'], true)) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } elseif ($key === ':parent_id') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count filtered.
     */
    public function countAll($filters = [])
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $sql = "SELECT COUNT(*) FROM category c WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get parent options (active categories), optionally excluding one ID.
     */
    public function getParentOptions($excludeId = null)
    {
        $sql = "SELECT category_id, category_name FROM category WHERE (trash = FALSE OR trash IS NULL)";
        $params = [];
        if ($excludeId) {
            $sql .= " AND category_id != :excludeId";
            $params[':excludeId'] = $excludeId;
        }
        $sql .= " ORDER BY category_name ASC";

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $options = ['' => '-- No parent (top-level) --'];
        foreach ($rows as $row) {
            $options[$row['category_id']] = $row['category_name'];
        }
        return $options;
    }

    /**
     * Fetch active categories by IDs (ignores trashed/missing).
     */
    public function findActiveByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT category_id, category_name 
                FROM category 
                WHERE category_id IN ($placeholders) 
                  AND (trash = FALSE OR trash IS NULL)";

        $stmt = $this->conn->prepare($sql);
        foreach ($ids as $idx => $id) {
            $stmt->bindValue($idx + 1, $id, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

