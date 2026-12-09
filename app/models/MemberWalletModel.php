<?php
require_once __DIR__ . '/Model.php';

class MemberWalletModel extends Model {

    /**
     * Create wallet for a member
     */
    public function createWallet($memberId) {
        $sql = "INSERT INTO member_wallet (member_id, balance) VALUES (:member_id, 0.00)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':member_id' => $memberId]);
    }

    /**
     * Get wallet details by member ID
     */
    public function getWallet($memberId) {
        $sql = "SELECT * FROM member_wallet WHERE member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        $wallet = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$wallet) {
            // Auto-create wallet if it doesn't exist
            $this->createWallet($memberId);
            $stmt->execute([':member_id' => $memberId]);
            $wallet = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return $wallet;
    }

    /**
     * Update wallet balance
     * @param int $memberId
     * @param float $amount Positive for credit, negative for debit
     * @return bool
     */
    public function updateBalance($memberId, $amount) {
        $sql = "UPDATE member_wallet SET balance = balance + :amount WHERE member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':amount' => $amount,
            ':member_id' => $memberId
        ]);
    }
}
?>
