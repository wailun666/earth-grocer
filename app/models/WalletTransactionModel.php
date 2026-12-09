<?php
require_once __DIR__ . '/Model.php';

class WalletTransactionModel extends Model {

    /**
     * Create a new transaction record
     */
    public function createTransaction($data) {
        $sql = "INSERT INTO wallet_transactions (
                    member_id, 
                    transaction_type, 
                    amount, 
                    balance_before, 
                    balance_after, 
                    related_order_id, 
                    payment_method,
                    payment_reference, 
                    description
                ) VALUES (
                    :member_id, 
                    :transaction_type, 
                    :amount, 
                    :balance_before, 
                    :balance_after, 
                    :related_order_id, 
                    :payment_method,
                    :payment_reference, 
                    :description
                )";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':member_id' => $data['member_id'],
            ':transaction_type' => $data['transaction_type'],
            ':amount' => $data['amount'],
            ':balance_before' => $data['balance_before'],
            ':balance_after' => $data['balance_after'],
            ':related_order_id' => $data['related_order_id'] ?? null,
            ':payment_method' => $data['payment_method'] ?? null,
            ':payment_reference' => $data['payment_reference'] ?? null,
            ':description' => $data['description'] ?? null
        ]);
    }

    /**
     * Get transactions for a member
     */
    public function getTransactions($memberId, $limit = 20, $offset = 0) {
        $sql = "SELECT * FROM wallet_transactions 
                WHERE member_id = :member_id 
                ORDER BY created_at DESC 
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':member_id', $memberId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get total transaction count for pagination
     */
    public function getTransactionCount($memberId) {
        $sql = "SELECT COUNT(*) FROM wallet_transactions WHERE member_id = :member_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        return $stmt->fetchColumn();
    }
}
?>
