<?php
require_once __DIR__ . '/Model.php';

class ProductModel extends Model
{
    protected $table = 'product';

    private function activeClause()
    {
        return "(trash = FALSE OR trash IS NULL)";
    }

    public function getProducts($fetchMode = PDO::FETCH_OBJ)
    {
        $sql = "
    SELECT 
        p.*,
        (SELECT image_url 
         FROM product_image 
         WHERE product_id = p.product_id 
         ORDER BY image_id ASC 
         LIMIT 1) AS image_url
    FROM product p
    WHERE " . $this->activeClause() . "
";
        $stmt = $this->conn->query($sql);
        $product = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $product;
    }

    // Get all products
    public function getAll($fetchMode = PDO::FETCH_OBJ)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE {$this->activeClause()} ORDER BY product_id DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch products");
        }
    }

    public function getCategories($fetchMode = PDO::FETCH_OBJ)
    {
        try {
            $sql = "SELECT * FROM category WHERE {$this->activeClause()} ORDER BY category_name";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch categories");
        }
    }

    public function getBrands($fetchMode = PDO::FETCH_OBJ)
    {
        try {
            $sql = "SELECT * FROM brand WHERE {$this->activeClause()} ORDER BY brand_name";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch brands");
        }
    }

    /**
     * Return a map of category_id => [brand_ids] using the brand_category pivot.
     */
    public function getBrandCategoryMap(): array
    {
        try {
            $sql = "
                SELECT bc.category_id, bc.brand_id
                FROM brand_category bc
                INNER JOIN brand b ON b.brand_id = bc.brand_id
                WHERE (b.trash = FALSE OR b.trash IS NULL)
                ORDER BY bc.category_id, b.brand_name
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();

            $map = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $catId = (string)($row['category_id'] ?? '');
                $brandId = (string)($row['brand_id'] ?? '');

                if ($catId === '' || $brandId === '') {
                    continue;
                }

                if (!isset($map[$catId])) {
                    $map[$catId] = [];
                }
                $map[$catId][$brandId] = true;
            }

            // Reduce to simple arrays of brand IDs
            foreach ($map as $catId => $brandSet) {
                $map[$catId] = array_keys($brandSet);
            }

            return $map;
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch brand/category map");
        }
    }

    /**
     * Lightweight search suggestions for autocomplete.
     *
     * @param string $term Search term
     * @param int $limit   Max rows to return
     * @return array{items: array<int, array>, total: int}
     */
    public function getSearchSuggestions(string $term, int $limit = 5): array
    {
        $term = trim($term);
        if ($term === '') {
            return ['items' => [], 'total' => 0];
        }

        $like = '%' . $term . '%';
        $activeProduct = "(p.trash = FALSE OR p.trash IS NULL)";
        // Don't depend on a brand.trash column existing; keep brand join purely for search/display.
        // PDO (with emulate prepares disabled) can't reuse the same named placeholder twice.
        $match = "(p.product_name LIKE :term1 OR b.brand_name LIKE :term2)";

        // Count total matches
        $countSql = "
            SELECT COUNT(*) AS total
            FROM product p
            LEFT JOIN brand b ON b.brand_id = p.product_brand_id
            WHERE {$activeProduct}
              AND {$match}
        ";
        $countStmt = $this->conn->prepare($countSql);
        $countStmt->bindValue(':term1', $like, PDO::PARAM_STR);
        $countStmt->bindValue(':term2', $like, PDO::PARAM_STR);
        $countStmt->execute();
        $total = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

        // Fetch limited rows with minimal fields
        $sql = "
            SELECT 
                p.product_id,
                p.product_name,
                p.product_price,
                p.product_brand_id,
                b.brand_name,
                (SELECT image_url 
                 FROM product_image 
                 WHERE product_id = p.product_id 
                 ORDER BY image_id ASC 
                 LIMIT 1) AS image_url
            FROM product p
            LEFT JOIN brand b ON b.brand_id = p.product_brand_id
            WHERE {$activeProduct}
              AND {$match}
            ORDER BY p.product_id DESC
            LIMIT :limit
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':term1', $like, PDO::PARAM_STR);
        $stmt->bindValue(':term2', $like, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'items' => $items,
            'total' => $total,
        ];
    }


    // Get a single product by ID
    public function getById($id, $fetchMode = PDO::FETCH_OBJ)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE product_id = :id AND {$this->activeClause()}";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch product");
        }
    }

    /**
     * Get a single product by ID, optionally including inactive (trashed) rows.
     */
    public function getByIdWithTrashed($id, $fetchMode = PDO::FETCH_ASSOC)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE product_id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch product");
        }
    }

    public function getByIds($ids)
    {
        $products = [];
        foreach ($ids as $id){
            $products[] = $this->getById($id);
        }
        return $products;
    }

    // Get products by name (search)
    public function searchByName($name)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE product_name LIKE :name";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':name', "%{$name}%", PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to search products");
        }
    }

    // Get products with filters (SQL-level filtering - MORE EFFICIENT)
    public function getFiltered($filters = [], $fetchMode = PDO::FETCH_ASSOC)
    {
        try {
            $sql = "SELECT * FROM {$this->table}";
            $conditions = [];
            $params = [];

            // Filter by product status (active/inactive)
            if (isset($filters['product_status'])) {
                if ($filters['product_status'] === 'inactive') {
                    $conditions[] = "(trash = TRUE)";
                } elseif ($filters['product_status'] === 'all') {
                    // no condition
                } else {
                    $conditions[] = $this->activeClause();
                }
            } else {
                $conditions[] = $this->activeClause();
            }

            // Filter by product name (search)
            if (!empty($filters['name'])) {
                $conditions[] = "product_name LIKE :name";
                $params['name'] = "%{$filters['name']}%";
            }

            // Filter by category
            if (!empty($filters['category'])) {
                $conditions[] = "product_category_id = :category";
                $params['category'] = $filters['category'];
            }

            // Filter by stock status
            if (!empty($filters['stock'])) {
                $conditions[] = "stock_status = :stock";
                $params['stock'] = $filters['stock'];
            }

            // Filter by brand
            if (!empty($filters['brand'])) {
                $conditions[] = "product_brand_id = :brand";
                $params['brand'] = $filters['brand'];
            }

            // Build WHERE clause if we have conditions
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }

            // Always order by product_id DESC
            $sql .= " ORDER BY product_id DESC";

            // Prepare query
            $stmt = $this->conn->prepare($sql);

            // Bind parameters BEFORE execute
            foreach ($params as $key => $value) {
                if ($key === 'category') {
                    $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
                }
            }

            // Execute query
            $stmt->execute();
            return $stmt->fetchAll($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch filtered products");
        }
    }

    // Create a new product
    public function create($data)
    {
        try {
            $sql = "INSERT INTO {$this->table} (product_brand_id, product_category_id, product_sku, product_name, product_price, product_description, product_quantity, stock_status) 
                    VALUES (:brand_id, :category_id, :sku, :name, :price, :description, :quantity, :stock_status)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':brand_id', $data['product_brand_id'], PDO::PARAM_INT);
            $stmt->bindValue(':category_id', $data['product_category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':sku', $data['product_sku'], PDO::PARAM_STR);
            $stmt->bindValue(':name', $data['product_name'], PDO::PARAM_STR);
            $stmt->bindValue(':price', $data['product_price'], PDO::PARAM_STR);
            $stmt->bindValue(':description', $data['product_description'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':quantity', $data['product_quantity'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':stock_status', $data['stock_status'] ?? 'in_stock', PDO::PARAM_STR);
            $stmt->execute();

            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }

    // Update a product
    public function update($id, $data)
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET product_brand_id = :brand_id,
                        product_category_id = :category_id,
                        product_name = :name,
                        product_price = :price, 
                        product_description = :description,
                        product_quantity = :quantity,
                        stock_status = :stock_status
                    WHERE product_id = :id";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':brand_id', $data['product_brand_id'], PDO::PARAM_INT);
            $stmt->bindValue(':category_id', $data['product_category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':name', $data['product_name'], PDO::PARAM_STR);
            $stmt->bindValue(':price', $data['product_price'], PDO::PARAM_STR);
            $stmt->bindValue(':description', $data['product_description'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':quantity', $data['product_quantity'] ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':stock_status', $data['stock_status'] ?? 'in_stock', PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Update product active/trashed status.
     */
    public function updateStatus(int $productId, bool $trashed): bool
    {
        try {
            $sql = "UPDATE {$this->table} SET trash = :trash WHERE product_id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':trash', $trashed ? 1 : 0, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("PDO Error (Product updateStatus): " . $e->getMessage());
            throw new Exception("Failed to update product status");
        }
    }

    // Get products with pagination
    public function getPaginated($page = 1, $perPage = 10)
    {
        try {
            $offset = ($page - 1) * $perPage;
            $perPage = (int)$perPage;
            $offset = (int)$offset;

            $sql = "SELECT * FROM {$this->table} WHERE {$this->activeClause()} ORDER BY product_id DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch paginated products");
        }
    }

    // Count total products
    public function count()
    {
        try {
            $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE {$this->activeClause()}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_OBJ);
            return $result->total ?? 0;
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to count products");
        }
    }

    public function getLatestId()
    {
        try {
            $sql = "SELECT MAX(product_id) FROM {$this->table}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to get latest product ID");
        }
    }

    public function getBrandById($id)
    {
        try {
            $sql = "SELECT * FROM brand WHERE brand_id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to get brand by ID");
        }
    }

    /**
     * Attach image URLs to a product (multiple).
     */
    public function addImages($productId, array $imageUrls)
    {
        if (empty($imageUrls)) {
            return;
        }

        try {
            $sql = "INSERT INTO product_image (product_id, image_url) VALUES (:product_id, :image_url)";
            $stmt = $this->conn->prepare($sql);
            foreach ($imageUrls as $url) {
                $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
                $stmt->bindValue(':image_url', $url, PDO::PARAM_STR);
                $stmt->execute();
            }
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to save product images");
        }
    }

    /**
     * Get images linked to a product.
     */
    public function getImages($productId)
    {
        $sql = "SELECT image_id, image_url FROM product_image WHERE product_id = :product_id ORDER BY image_id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_column($rows, 'image_url');
    }

    /**
     * Get image records (id + url) for a product.
     */
    public function getImageRecords($productId): array
    {
        $sql = "SELECT image_id, image_url FROM product_image WHERE product_id = :product_id ORDER BY image_id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Delete an image row and remove the file from disk.
     */
    public function deleteImage(int $imageId): bool
    {
        try {
            $this->conn->beginTransaction();

            $fetch = $this->conn->prepare("SELECT image_url FROM product_image WHERE image_id = :image_id");
            $fetch->bindValue(':image_id', $imageId, PDO::PARAM_INT);
            $fetch->execute();
            $row = $fetch->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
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
            error_log("PDO Error (Product deleteImage): " . $e->getMessage());
            throw new Exception("Failed to delete image");
        }
    }

    // Count products with filters
    public function countFiltered($filters = [])
    {
        try {
            $sql = "SELECT COUNT(*) FROM {$this->table}";
            $conditions = [];
            $params = [];

            // Filter by product status (active/inactive)
            if (isset($filters['product_status'])) {
                if ($filters['product_status'] === 'inactive') {
                    $conditions[] = "(trash = TRUE)";
                } elseif ($filters['product_status'] === 'all') {
                    // no condition
                } else {
                    $conditions[] = $this->activeClause();
                }
            } else {
                $conditions[] = $this->activeClause();
            }

            // Filter by product name (search)
            if (!empty($filters['name'])) {
                $conditions[] = "product_name LIKE :name";
                $params['name'] = "%{$filters['name']}%";
            }

            // Filter by category
            if (!empty($filters['category'])) {
                $conditions[] = "product_category_id = :category";
                $params['category'] = $filters['category'];
            }

            // Filter by stock status
            if (!empty($filters['stock'])) {
                $conditions[] = "stock_status = :stock";
                $params['stock'] = $filters['stock'];
            }

            // Filter by brand
            if (!empty($filters['brand'])) {
                $conditions[] = "product_brand_id = :brand";
                $params['brand'] = $filters['brand'];
            }

            // Build WHERE clause if we have conditions
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }

            $stmt = $this->conn->prepare($sql);

            // Bind parameters
            foreach ($params as $key => $value) {
                if ($key === 'category') {
                    $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
                }
            }

            $stmt->execute();
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to count filtered products");
        }
    }

    // Get products with filters AND pagination
    public function getFilteredPaginated($filters = [], $page = 1, $perPage = 10, $fetchMode = PDO::FETCH_ASSOC)
    {
        try {
            $offset = ($page - 1) * $perPage;
            $perPage = (int)$perPage;
            $offset = (int)$offset;

            $sql = "SELECT * FROM {$this->table}";
            $conditions = [];
            $params = [];

            // Filter by product status (active/inactive)
            if (isset($filters['product_status'])) {
                if ($filters['product_status'] === 'inactive') {
                    $conditions[] = "(trash = TRUE)";
                } elseif ($filters['product_status'] === 'all') {
                    // no condition
                } else {
                    $conditions[] = $this->activeClause();
                }
            } else {
                $conditions[] = $this->activeClause();
            }

            // Filter by product name (search)
            if (!empty($filters['name'])) {
                $conditions[] = "product_name LIKE :name";
                $params['name'] = "%{$filters['name']}%";
            }

            // Filter by category
            if (!empty($filters['category'])) {
                $conditions[] = "product_category_id = :category";
                $params['category'] = $filters['category'];
            }

            // Filter by stock status
            if (!empty($filters['stock'])) {
                $conditions[] = "stock_status = :stock";
                $params['stock'] = $filters['stock'];
            }

            // Filter by brand
            if (!empty($filters['brand'])) {
                $conditions[] = "product_brand_id = :brand";
                $params['brand'] = $filters['brand'];
            }

            // Build WHERE clause if we have conditions
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }

            // Always order by product_id DESC
            $sql .= " ORDER BY product_id DESC LIMIT :limit OFFSET :offset";

            // Prepare query
            $stmt = $this->conn->prepare($sql);

            // Bind filter parameters
            foreach ($params as $key => $value) {
                if ($key === 'category') {
                    $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
                }
            }

            // Bind pagination parameters
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            // Execute query
            $stmt->execute();
            return $stmt->fetchAll($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch paginated filtered products");
        }
    }

    // Create multiple products using transaction
    public function createMultiple($products)
    {
        try {
            $this->conn->beginTransaction();

            $insertedIds = [];
            $sql = "INSERT INTO {$this->table} (product_name, product_price, product_description) 
                    VALUES (:name, :price, :description)";

            $stmt = $this->conn->prepare($sql);

            foreach ($products as $product) {
                $stmt->bindValue(':name', $product['product_name'], PDO::PARAM_STR);
                $stmt->bindValue(':price', $product['product_price'], PDO::PARAM_STR);
                $stmt->bindValue(':description', $product['product_description'] ?? null, PDO::PARAM_STR);
                $insertedIds[] = $this->conn->lastInsertId();
            }

            $this->conn->commit();
            return $insertedIds;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to create multiple products");
        }
    }

    // update stock quantity
    public function updateStockQuantity($productId, $quantity)
    {
        try {
            $sql = "UPDATE {$this->table}
        SET product_quantity = product_quantity - :quantity
        WHERE product_id = :id
        AND product_quantity >= :quantity2";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindValue(':id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':quantity2', $quantity, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }

    public function restoreStockQuantity($productId, $quantity)
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET product_quantity = product_quantity + :quantity,
                        stock_status = 'in_stock' 
                    WHERE product_id = :id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindValue(':id', $productId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Restore Stock Error: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }
}
