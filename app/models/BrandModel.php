<?php
require_once __DIR__ . '/Model.php';

class BrandModel extends Model
{
    /**
     * Public listing: return active brands with a primary image (if any).
     *
     * Uses product_image.brand_id to store brand images.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findActiveWithPrimaryImage(): array
    {
        $sql = "
            SELECT
                b.brand_id,
                b.brand_name,
                b.trash,
                b.created_at,
                pi.image_url
            FROM brand b
            LEFT JOIN (
                SELECT brand_id, MAX(image_id) AS image_id
                FROM product_image
                WHERE brand_id IS NOT NULL
                GROUP BY brand_id
            ) pim ON pim.brand_id = b.brand_id
            LEFT JOIN product_image pi ON pi.image_id = pim.image_id
            WHERE (b.trash = FALSE OR b.trash IS NULL)
            ORDER BY b.brand_name ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new brand record.
     */
    public function create(array $data)
    {
        try {
            $sql = "INSERT INTO brand (brand_name, trash) 
                    VALUES (:name, :trash)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':name', $data['brand_name'], PDO::PARAM_STR);
            $stmt->bindValue(':trash', !empty($data['trash']) ? 1 : 0, PDO::PARAM_BOOL);
            $stmt->execute();

            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("PDO Error (Brand create): " . $e->getMessage());
            throw new Exception("Failed to create brand");
        }
    }

    /**
     * Update brand details.
     */
    public function update($brandId, array $data)
    {
        try {
            $sql = "UPDATE brand 
                    SET brand_name = :name 
                    WHERE brand_id = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $brandId, PDO::PARAM_INT);
            $stmt->bindValue(':name', $data['brand_name'], PDO::PARAM_STR);

            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("PDO Error (Brand update): " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }



    /**
     * Update brand active/trashed status.
     */
    public function updateStatus(int $brandId, bool $trashed): bool
    {
        try {
            $sql = "UPDATE brand SET trash = :trash WHERE brand_id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $brandId, PDO::PARAM_INT);
            $stmt->bindValue(':trash', $trashed ? 1 : 0, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("PDO Error (Brand updateStatus): " . $e->getMessage());
            throw new Exception("Failed to update brand status");
        }
    }

    /**
     * Find a brand by ID.
     */
    public function findById($brandId, $includeTrashed = false)
    {
        $where = "brand_id = :id";
        if (!$includeTrashed) {
            $where .= " AND (trash = FALSE OR trash IS NULL)";
        }

        $sql = "SELECT brand_id, brand_name, trash, created_at 
                FROM brand WHERE $where";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $brandId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Find a brand by exact name (used to prevent duplicates).
     */
    public function findByName($name)
    {
        $sql = "SELECT * FROM brand WHERE brand_name = :name AND (trash = FALSE OR trash IS NULL)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Build WHERE clause and params based on filters.
     */
    private function buildFilterQuery($filters = [])
    {
        $where = "1=1";
        $params = [];

        $status = $filters['status'] ?? '';
        if ($status === 'trashed') {
            $where .= " AND trash = TRUE";
        } elseif ($status === 'all') {
            // no additional condition; show both active and trashed
        } else {
            $where .= " AND (trash = FALSE OR trash IS NULL)";
        }

        if (!empty($filters['brand_name'])) {
            $where .= " AND brand_name LIKE :brand_name";
            $params[':brand_name'] = '%' . $filters['brand_name'] . '%';
        }

        if (!empty($filters['date_start'])) {
            $where .= " AND created_at >= :date_start";
            $params[':date_start'] = $filters['date_start'] . " 00:00:00";
        }

        if (!empty($filters['date_end'])) {
            $where .= " AND created_at <= :date_end";
            $params[':date_end'] = $filters['date_end'] . " 23:59:59";
        }

        return [$where, $params];
    }

    /**
     * Get all brands with optional pagination and filters.
     */
    public function findAll($filters = [], $page = null, $perPage = 10)
    {
        [$where, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT brand_id, brand_name, trash, created_at 
                FROM brand 
                WHERE $where 
                ORDER BY created_at DESC";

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
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count brands that match filters.
     */
    public function countAll($filters = [])
    {
        [$where, $params] = $this->buildFilterQuery($filters);

        $sql = "SELECT COUNT(*) FROM brand WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Get images linked to a brand (from product_image table).
     */
    public function getImages($brandId)
    {
        // Preserve legacy behavior (URLs only) while reusing the richer fetch.
        $rows = $this->getImageRecords($brandId);
        return array_column($rows, 'image_url');
    }

    /**
     * Get image records (id + url) for a brand.
     */
    public function getImageRecords($brandId): array
    {
        $sql = "SELECT image_id, image_url FROM product_image WHERE brand_id = :brand_id ORDER BY image_id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Delete an image row and remove the file from disk.
     */
    public function deleteImage(int $imageId, ?int $brandId = null): bool
    {
        try {
            $this->conn->beginTransaction();

            $fetch = $this->conn->prepare("SELECT image_url, brand_id FROM product_image WHERE image_id = :image_id");
            $fetch->bindValue(':image_id', $imageId, PDO::PARAM_INT);
            $fetch->execute();
            $row = $fetch->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->conn->rollBack();
                return false;
            }

            if ($brandId !== null && (int)$row['brand_id'] !== (int)$brandId) {
                $this->conn->rollBack();
                return false;
            }

            $delete = $this->conn->prepare("DELETE FROM product_image WHERE image_id = :image_id");
            $delete->bindValue(':image_id', $imageId, PDO::PARAM_INT);
            $delete->execute();

            $this->conn->commit();

            $imageUrl = $row['image_url'] ?? '';
            if (!empty($imageUrl)) {
                $imagePath = ltrim($imageUrl, '/\\');
                $imagePath = preg_replace('#^public[/\\\\]#i', '', $imagePath);
                $fullPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $imagePath);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }

            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("PDO Error (Brand deleteImage): " . $e->getMessage());
            throw new Exception("Failed to delete brand image");
        }
    }

    /**
     * Attach image URLs to a brand using product_image table (brand_id column).
     */
    public function addImages($brandId, array $imageUrls)
    {
        if (empty($imageUrls)) {
            return;
        }

        try {
            $sql = "INSERT INTO product_image (brand_id, image_url) VALUES (:brand_id, :image_url)";
            $stmt = $this->conn->prepare($sql);
            foreach ($imageUrls as $url) {
                $stmt->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
                $stmt->bindValue(':image_url', $url, PDO::PARAM_STR);
                $stmt->execute();
            }
        } catch (PDOException $e) {
            error_log("PDO Error (Brand addImages): " . $e->getMessage());
            throw new Exception("Failed to save brand images");
        }
    }

    /**
     * Get all category IDs linked to a brand.
     */
    public function getCategoryIds($brandId): array
    {
        $sql = "SELECT category_id FROM brand_category WHERE brand_id = :brand_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
        $stmt->execute();

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Replace category associations for a brand.
     */
    public function syncCategories($brandId, array $categoryIds): void
    {
        try {
            $this->conn->beginTransaction();

            $delete = $this->conn->prepare("DELETE FROM brand_category WHERE brand_id = :brand_id");
            $delete->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
            $delete->execute();

            if (!empty($categoryIds)) {
                $insert = $this->conn->prepare("INSERT INTO brand_category (brand_id, category_id) VALUES (:brand_id, :category_id)");
                foreach ($categoryIds as $categoryId) {
                    $insert->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
                    $insert->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
                    $insert->execute();
                }
            }

            $this->conn->commit();
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("PDO Error (Brand syncCategories): " . $e->getMessage());
            throw new Exception("Failed to save brand categories");
        }
    }
}

