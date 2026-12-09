<?php
require_once __DIR__ . '/Model.php';

class RememberSessionModel extends Model {

    /**
     * Create remember me session
     */
    public function create($memberId, $days = 30) {
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        
        $sql = "INSERT INTO remember_sessions (member_id, session_token, token_expiry, user_agent) 
                VALUES (:member_id, :token, :expiry, :user_agent)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':member_id' => $memberId,
            ':token' => hash('sha256', $token),
            ':expiry' => $expiry,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        
        return $token; // Return unhashed token for cookie
    }

    /**
     * Verify remember me token
     */
    public function verify($token) {
        $hashedToken = hash('sha256', $token);
        
        $sql = "SELECT * FROM remember_sessions 
                WHERE session_token = :token 
                AND is_used = FALSE 
                AND token_expiry > NOW()
                LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':token' => $hashedToken]);
        
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($session) {
            // Mark as used
            $updateSql = "UPDATE remember_sessions SET is_used = TRUE WHERE session_id = :id";
            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->execute([':id' => $session['session_id']]);
            
            return $session['member_id'];
        }
        
        return false;
    }

    /**
     * Delete all sessions for a member (logout from all devices)
     */
    public function deleteByMemberId($memberId) {
        $sql = "DELETE FROM remember_sessions WHERE member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':member_id' => $memberId]);
    }

    /**
     * Delete expired sessions
     */
    public function deleteExpired() {
        $sql = "DELETE FROM remember_sessions WHERE token_expiry < NOW()";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute();
    }

    /**
     * Delete specific session
     */
    public function delete($token) {
        $hashedToken = hash('sha256', $token);
        $sql = "DELETE FROM remember_sessions WHERE session_token = :token";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':token' => $hashedToken]);
    }
}
?>
