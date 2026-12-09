<?php
require_once __DIR__ . '/Model.php';

class AttemptsModel extends Model {

    /**
     * Log login attempt
     */
    public function log($memberId, $isSuccessful) {
        $sql = "INSERT INTO attempts (member_id, ip_address, is_successful, user_agent) 
                VALUES (:member_id, :ip, :success, :user_agent)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':member_id' => $memberId,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':success' => $isSuccessful ? 1 : 0,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        
        return $this->conn->lastInsertId();
    }

    /**
     * Get recent failed attempts for a member
     */
    public function getRecentFailedAttempts($memberId, $minutes = 15) {
        $sql = "SELECT COUNT(*) as count FROM attempts 
                WHERE member_id = :member_id 
                AND is_successful = FALSE 
                AND attempt_time > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':member_id' => $memberId,
            ':minutes' => $minutes
        ]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }

    /**
     * Get all attempts for a member
     */
    public function getByMemberId($memberId, $limit = 10) {
        $sql = "SELECT * FROM attempts 
                WHERE member_id = :member_id 
                ORDER BY attempt_time DESC 
                LIMIT :limit";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if account is locked due to too many failed attempts
     */
    public function isAccountLocked($memberId, $maxAttempts = 5, $lockoutMinutes = 15) {
        $failedAttempts = $this->getRecentFailedAttempts($memberId, $lockoutMinutes);
        return $failedAttempts >= $maxAttempts;
    }

    /**
     * Get verification attempts count
     */
    public function getVerificationAttempts($memberId) {
        $sql = "SELECT COUNT(*) as count FROM attempts 
                WHERE member_id = :member_id 
                AND is_successful = FALSE 
                AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }
}
?>
