<?php
require_once __DIR__ . '/Model.php';

class CartModel extends Model
{
    protected $table = 'cart_item';

    // Get cart items by member ID (joined with product image & name)
    public function getItemByMemberId($memberID)
    {
        $stmt = $this->conn->prepare("
        SELECT c.*, p.product_name, p.product_price as unit_price, p.product_quantity, ca.category_id, ca.category_name,
                (SELECT pi.image_url FROM product_image pi WHERE pi.product_id = p.product_id LIMIT 1) AS image_url
        FROM {$this->table} c
        INNER JOIN product p ON c.product_id = p.product_id
        INNER JOIN category AS ca ON ca.category_id = p.product_category_id
        WHERE member_id = :memberID");
        $stmt->bindParam(':memberID', $memberID, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getItemCount($memberID)
    {
        $stmt = $this->conn->prepare("
        SELECT count(*) as count
        FROM {$this->table}
        WHERE member_id = :memberID");
        $stmt->bindParam(':memberID', $memberID, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getItemByMemberIdAndProductId($memberId, $productId)
    {
        $stmt = $this->conn->prepare("
        SELECT * FROM {$this->table} 
        WHERE member_id = :memberId 
        AND product_id = :productId");
        $stmt->bindParam(':memberId', $memberId, PDO::PARAM_INT);
        $stmt->bindParam(':productId', $productId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addItem($member_id, $product_id, $quantity)
    {
        try{
        $stmt = $this->conn->prepare("INSERT INTO $this->table (member_id, product_id, quantity) VALUES (:member_id, :product_id, :quantity)");
        $stmt->bindParam(':member_id', $member_id, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        return $stmt->execute();
        } catch (PDOException $e) {
           return $e->getMessage();
        }
    }

    public function updateItem($member_id, $product_id, $quantity)
    {
        $stmt = $this->conn->prepare("UPDATE $this->table SET quantity = :quantity WHERE member_id = :member_id AND product_id = :product_id");
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':member_id', $member_id, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function removeItem($member_id, $product_id)
    {
        $stmt = $this->conn->prepare("DELETE FROM $this->table WHERE member_id = :member_id AND product_id = :product_id");
        $stmt->bindParam(':member_id', $member_id, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
