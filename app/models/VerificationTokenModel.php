<?php
require_once __DIR__ . '/Model.php';

class VerificationTokenModel extends Model {

    /**
     * Create verification token
     */
    public function create($memberId, $tokenType = 'email_verification', $expiryMinutes = 1440) {
        // Invalidate all previous unused tokens of the same type for this member
        $invalidateSql = "UPDATE verification_tokens 
                         SET is_used = TRUE 
                         WHERE member_id = :member_id 
                         AND token_type = :token_type 
                         AND is_used = FALSE";
        $invalidateStmt = $this->conn->prepare($invalidateSql);
        $invalidateStmt->execute([
            ':member_id' => $memberId,
            ':token_type' => $tokenType
        ]);
        
        $token = bin2hex(random_bytes(32));
        
        $sql = "INSERT INTO verification_tokens (member_id, token_type, token, expires_at, user_agent) 
                VALUES (:member_id, :token_type, :token, NOW() + INTERVAL :expiry MINUTE, :user_agent)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':member_id' => $memberId,
            ':token_type' => $tokenType,
            ':token' => $token,
            ':expiry' => $expiryMinutes,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
        
        return $token;
    }

    /**
     * Verify token
     */
    public function verify($token) {
        $sql = "SELECT * FROM verification_tokens 
                WHERE token = :token 
                AND is_used = FALSE 
                AND expires_at > NOW()
                LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':token' => $token]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Mark token as used
            $updateSql = "UPDATE verification_tokens SET is_used = TRUE WHERE token_id = :id";
            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->execute([':id' => $result['token_id']]);
            return $result['member_id'];
        }
        
        return false;
    }

    /**
     * Delete expired tokens
     */
    public function deleteExpired() {
        $sql = "DELETE FROM verification_tokens WHERE expires_at < NOW()";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute();
    }
}
?>
