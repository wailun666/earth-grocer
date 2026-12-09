<?php
require_once __DIR__ . '/Model.php';

class MembershipModel extends Model {

    /**
     * Initialize membership for new member (Seed level)
     */
    public function initializeMembership($memberId) {
        $startDate = date('Y-m-d');
        $expiryDate = date('Y-m-d', strtotime('+1 year'));
        
        $sql = "INSERT INTO member_membership (member_id, current_level_id, total_spent_to_date, membership_start_date, membership_expiry_date, is_active) 
                VALUES (:member_id, 1, 0.00, :start_date, :expiry_date, TRUE)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':member_id' => $memberId,
            ':start_date' => $startDate,
            ':expiry_date' => $expiryDate
        ]);
    }
    /**
     * Get member's current membership details
     */
    public function getMembershipDetails($memberId) {
        // Check and update expired memberships first
        $this->checkAndUpdateExpiredMembership($memberId);
        
        $sql = "SELECT mm.*, ml.level_name, ml.benefits, ml.min_spend, ml.image_open, ml.image_closed,
                       (SELECT level_name FROM membership_levels WHERE level_id = ml.level_id + 1) as next_level_name,
                       (SELECT min_spend FROM membership_levels WHERE level_id = ml.level_id + 1) as next_level_spend,
                       DATEDIFF(mm.membership_expiry_date, CURDATE()) as days_until_expiry,
                       CASE WHEN mm.membership_expiry_date < CURDATE() THEN 'expired'
                            WHEN DATEDIFF(mm.membership_expiry_date, CURDATE()) <= 30 THEN 'expiring_soon'
                            ELSE 'active' END as membership_status
                FROM member_membership mm
                JOIN membership_levels ml ON mm.current_level_id = ml.level_id
                WHERE mm.member_id = :member_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all membership levels
     */
    public function getAllLevels() {
        $sql = "SELECT * FROM membership_levels ORDER BY level_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update total spent and check for level upgrade
     */
    public function updateSpending($memberId, $amount) {
        $sql = "UPDATE member_membership 
                SET total_spent_to_date = total_spent_to_date + :amount 
                WHERE member_id = :member_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId, ':amount' => $amount]);
        
        $this->checkAndUpgradeLevel($memberId);
    }

    /**
     * Check and upgrade membership level based on spending
     */
    private function checkAndUpgradeLevel($memberId) {
        $sql = "SELECT mm.total_spent_to_date, mm.current_level_id,
                       (SELECT level_id FROM membership_levels 
                        WHERE min_spend <= mm.total_spent_to_date 
                        ORDER BY min_spend DESC LIMIT 1) as eligible_level
                FROM member_membership mm
                WHERE mm.member_id = :member_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && $result['eligible_level'] > $result['current_level_id']) {
            $updateSql = "UPDATE member_membership 
                         SET current_level_id = :level_id 
                         WHERE member_id = :member_id";
            
            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->execute([
                ':level_id' => $result['eligible_level'],
                ':member_id' => $memberId
            ]);
        }
    }

    /**
     * Check and update expired membership status
     */
    private function checkAndUpdateExpiredMembership($memberId) {
        $sql = "UPDATE member_membership 
                SET is_active = FALSE 
                WHERE member_id = :member_id 
                AND membership_expiry_date < CURDATE() 
                AND is_active = TRUE";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
    }

    /**
     * Renew membership for another year
     */
    public function renewMembership($memberId) {
        $startDate = date('Y-m-d');
        $expiryDate = date('Y-m-d', strtotime('+1 year'));
        
        $sql = "UPDATE member_membership 
                SET membership_start_date = :start_date,
                    membership_expiry_date = :expiry_date,
                    is_active = TRUE,
                    last_updated = NOW()
                WHERE member_id = :member_id";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':member_id' => $memberId,
            ':start_date' => $startDate,
            ':expiry_date' => $expiryDate
        ]);
    }

    /**
     * Check if membership is expired
     */
    public function isMembershipExpired($memberId) {
        $sql = "SELECT membership_expiry_date < CURDATE() as is_expired 
                FROM member_membership 
                WHERE member_id = :member_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ? (bool)$result['is_expired'] : false;
    }

    /**
     * Get level by ID
     */
    public function getLevelById($levelId) {
        $sql = "SELECT * FROM membership_levels WHERE level_id = :level_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':level_id' => $levelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create new membership level
     */
    public function createLevel($data) {
        $sql = "INSERT INTO membership_levels (level_name, min_spend, benefits, image_open, image_closed) 
                VALUES (:level_name, :min_spend, :benefits, :image_open, :image_closed)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':level_name' => $data['level_name'],
            ':min_spend' => $data['min_spend'],
            ':benefits' => $data['benefits'],
            ':image_open' => $data['image_open'] ?? null,
            ':image_closed' => $data['image_closed'] ?? null
        ]);
    }

    /**
     * Update membership level
     */
    public function updateLevel($levelId, $data) {
        $sql = "UPDATE membership_levels 
                SET level_name = :level_name, 
                    min_spend = :min_spend, 
                    benefits = :benefits" . 
                    (isset($data['image_open']) ? ", image_open = :image_open" : "") .
                    (isset($data['image_closed']) ? ", image_closed = :image_closed" : "") .
                " WHERE level_id = :level_id";
        
        $params = [
            ':level_id' => $levelId,
            ':level_name' => $data['level_name'],
            ':min_spend' => $data['min_spend'],
            ':benefits' => $data['benefits']
        ];
        
        if (isset($data['image_open'])) {
            $params[':image_open'] = $data['image_open'];
        }
        
        if (isset($data['image_closed'])) {
            $params[':image_closed'] = $data['image_closed'];
        }
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete membership level
     */
    public function deleteLevel($levelId) {
        $sql = "DELETE FROM membership_levels WHERE level_id = :level_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':level_id' => $levelId]);
    }

    /**
     * Check if level is in use by any members
     */
    public function isLevelInUse($levelId) {
        $sql = "SELECT COUNT(*) as count FROM member_membership WHERE current_level_id = :level_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':level_id' => $levelId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    /**
     * Soft delete membership by member ID (deactivate membership)
     */
    public function softDeleteByMemberId($memberId) {
        $sql = "UPDATE member_membership SET is_active = FALSE WHERE member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':member_id' => $memberId]);
    }
}
?>
