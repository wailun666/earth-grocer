<?php
require_once __DIR__ . '/Model.php';

class ShippingAddressModel extends Model {

    /**
     * Create new shipping address
     */
    public function create($data) {
        // If this is set as default, unset all other defaults first
        if ($data['is_default']) {
            $this->unsetAllDefaults($data['member_id']);
        }
        
        $sql = "INSERT INTO shipping_address (member_id, recipient_name, phone, address_line1, address_line2, city, state, postal_code, country, is_default) 
                VALUES (:member_id, :recipient_name, :phone, :address_line1, :address_line2, :city, :state, :postal_code, :country, :is_default)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':member_id' => $data['member_id'],
            ':recipient_name' => $data['recipient_name'],
            ':phone' => $data['phone_number'],
            ':address_line1' => $data['address_line_1'],
            ':address_line2' => $data['address_line_2'] ?? null,
            ':city' => $data['city'],
            ':state' => $data['state'],
            ':postal_code' => $data['postal_code'],
            ':country' => $data['country'] ?? 'Malaysia',
            ':is_default' => $data['is_default'] ?? false
        ]);
        
        return $this->conn->lastInsertId();
    }

    /**
     * Get all addresses for a member
     */
    public function getByMemberId($memberId) {
        $sql = "SELECT * FROM shipping_address WHERE member_id = :member_id AND trash = FALSE ORDER BY is_default DESC, created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get default address for a member
     */
    public function getDefaultAddress($memberId) {
        $sql = "SELECT * FROM shipping_address WHERE member_id = :member_id AND is_default = TRUE AND trash = FALSE LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update address
     */
    public function update($addressId, $memberId, $data) {
        // If this is set as default, unset all other defaults first
        if ($data['is_default']) {
            $this->unsetAllDefaults($memberId);
        }
        
        $sql = "UPDATE shipping_address 
                SET recipient_name = :recipient_name, phone = :phone, address_line1 = :address_line1, 
                    address_line2 = :address_line2, city = :city, state = :state, 
                    postal_code = :postal_code, country = :country, is_default = :is_default
                WHERE address_id = :id AND member_id = :member_id";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id' => $addressId,
            ':member_id' => $memberId,
            ':recipient_name' => $data['recipient_name'],
            ':phone' => $data['phone_number'],
            ':address_line1' => $data['address_line_1'],
            ':address_line2' => $data['address_line_2'] ?? null,
            ':city' => $data['city'],
            ':state' => $data['state'],
            ':postal_code' => $data['postal_code'],
            ':country' => $data['country'],
            ':is_default' => $data['is_default']
        ]);
    }

    /**
     * Set address as default (and unset others)
     */
    public function setDefault($addressId, $memberId) {
        $this->conn->beginTransaction();
        try {
            // Unset all defaults for this member
            $sql1 = "UPDATE shipping_address SET is_default = FALSE WHERE member_id = :member_id";
            $stmt1 = $this->conn->prepare($sql1);
            $stmt1->execute([':member_id' => $memberId]);
            
            // Set this address as default
            $sql2 = "UPDATE shipping_address SET is_default = TRUE WHERE address_id = :id";
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->execute([':id' => $addressId]);
            
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Soft delete address
     */
    public function delete($addressId, $memberId) {
        $sql = "UPDATE shipping_address SET trash = TRUE WHERE address_id = :id AND member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $addressId, ':member_id' => $memberId]);
    }
    
    /**
     * Unset all default addresses for a member
     */
    private function unsetAllDefaults($memberId) {
        $sql = "UPDATE shipping_address SET is_default = FALSE WHERE member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':member_id' => $memberId]);
    }
}
?>
