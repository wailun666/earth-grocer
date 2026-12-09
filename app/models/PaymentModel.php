<?php
require_once __DIR__ . '/Model.php';

class PaymentModel extends Model
{

    protected $table = 'payment';

    public function createTransaction($data)
    {
        $stmt = $this->conn->prepare("INSERT INTO $this->table (
                    order_id, 
                    payment_method, 
                    amount, 
                    stripe_payment_intent_id, 
                    status 
        ) VALUES (:order_id, 
                    :payment_method, 
                    :amount, 
                    :stripe_payment_intent_id, 
                    :status)");

        return $stmt->execute([
            ':order_id' => $data['order_id'],
            ':payment_method' => $data['payment_method'],
            ':amount' => $data['amount'],
            ':stripe_payment_intent_id' => $data['stripe_payment_intent_id'],
            ':status' => $data['status'],
        ]);
    }
}
