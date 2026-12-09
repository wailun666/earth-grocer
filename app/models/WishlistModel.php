<?php
require_once __DIR__ . '/Model.php';

class WishlistModel extends Model
{
    protected $table = 'wishlist';

    private function activeClause(string $alias = '')
    {
        // Be permissive about boolean storage (tinyint/bool/null)
        $prefix = $alias ? "{$alias}." : '';
        return "({$prefix}trash = FALSE OR {$prefix}trash = 0 OR {$prefix}trash IS NULL)";
    }

    /**
     * Add a product to the wishlist
     */
    public function addToWishlist($memberId, $productId, $priceWhenAdded)
    {
        try {
            // Check if already in wishlist (not trashed)
            $existing = $this->getWishlistItem($memberId, $productId);
            if ($existing) {
                // If it was trashed, restore it with new price
                if ($existing['trash']) {
                    $sql = "UPDATE {$this->table} 
                            SET trash = FALSE, price_when_added = :price, created_at = NOW() 
                            WHERE wishlist_id = :wishlist_id";
                    $stmt = $this->conn->prepare($sql);
                    $stmt->bindValue(':price', $priceWhenAdded, PDO::PARAM_STR);
                    $stmt->bindValue(':wishlist_id', $existing['wishlist_id'], PDO::PARAM_INT);
                    $stmt->execute();
                    return $existing['wishlist_id'];
                }
                // Already in wishlist and not trashed
                return $existing['wishlist_id'];
            }

            $sql = "INSERT INTO {$this->table} (member_id, product_id, price_when_added, trash, created_at) 
                    VALUES (:member_id, :product_id, :price_when_added, FALSE, NOW())";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':price_when_added', $priceWhenAdded, PDO::PARAM_STR);
            $stmt->execute();

            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to add product to wishlist");
        }
    }

    /**
     * Remove a product from the wishlist (soft delete)
     */
    public function removeFromWishlist($memberId, $productId)
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET trash = TRUE 
                    WHERE member_id = :member_id AND product_id = :product_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to remove product from wishlist");
        }
    }

    /**
     * Remove a product from the wishlist by wishlist_id (soft delete)
     */
    public function removeById($wishlistId, $memberId)
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET trash = TRUE 
                    WHERE wishlist_id = :wishlist_id AND member_id = :member_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':wishlist_id', $wishlistId, PDO::PARAM_INT);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to remove product from wishlist");
        }
    }

    /**
     * Get a specific wishlist item (including trashed)
     */
    public function getWishlistItem($memberId, $productId)
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE member_id = :member_id AND product_id = :product_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch wishlist item");
        }
    }

    /**
     * Get all wishlist items for a member with product details
     */
    public function getWishlistByMember($memberId, $fetchMode = PDO::FETCH_ASSOC)
    {
        try {
            $sql = "SELECT 
                        w.wishlist_id,
                        w.member_id,
                        w.product_id,
                        w.price_when_added,
                        w.created_at,
                        p.product_name,
                        p.product_price,
                        p.product_brand_id,
                        p.product_category_id,
                        b.brand_name,
                        (SELECT image_url 
                         FROM product_image 
                         WHERE product_id = p.product_id 
                         ORDER BY image_id ASC 
                         LIMIT 1) AS image_url
                    FROM {$this->table} w
                    INNER JOIN product p ON w.product_id = p.product_id
                    LEFT JOIN brand b ON p.product_brand_id = b.brand_id
                    WHERE w.member_id = :member_id 
                      AND {$this->activeClause('w')}
                      AND (p.trash = FALSE OR p.trash IS NULL)
                    ORDER BY w.created_at DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll($fetchMode);
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch wishlist");
        }
    }

    /**
     * Check if a product is in the member's wishlist
     */
    public function isInWishlist($memberId, $productId)
    {
        try {
            $sql = "SELECT COUNT(*) FROM {$this->table} 
                    WHERE member_id = :member_id 
                      AND product_id = :product_id 
                      AND {$this->activeClause()}";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->execute();

            return (int)$stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to check wishlist");
        }
    }

    /**
     * Count wishlist items for a member
     */
    public function countByMember($memberId)
    {
        try {
            $sql = "SELECT COUNT(*) FROM {$this->table} 
                    WHERE member_id = :member_id AND {$this->activeClause()}";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->execute();

            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to count wishlist items");
        }
    }

    /**
     * Get all product IDs in member's wishlist (for quick lookup)
     */
    public function getWishlistProductIds($memberId)
    {
        try {
            $sql = "SELECT product_id FROM {$this->table} 
                    WHERE member_id = :member_id AND {$this->activeClause()}";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $stmt->execute();

            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'product_id');
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to fetch wishlist product IDs");
        }
    }

    /**
     * Count wishlist entries by product (for UI popularity display).
     * Only counts active (non-trashed) rows.
     *
     * @param array<int|string> $productIds
     * @return array<int, int> [product_id => count]
     */
    public function countByProductIds(array $productIds): array
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn($v) => $v > 0)));
            if (empty($ids)) {
                return [];
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "SELECT product_id, COUNT(*) AS cnt
                    FROM {$this->table}
                    WHERE product_id IN ({$placeholders})
                      AND {$this->activeClause()}
                    GROUP BY product_id";

            $stmt = $this->conn->prepare($sql);
            foreach ($ids as $i => $id) {
                $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
            }
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $out = [];
            foreach ($rows as $row) {
                $out[(int)$row['product_id']] = (int)$row['cnt'];
            }
            return $out;
        } catch (PDOException $e) {
            error_log("PDO Error: " . $e->getMessage());
            throw new Exception("Failed to count wishlist by product");
        }
    }
}
