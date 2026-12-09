<?php
require_once __DIR__ . '/../models/MemberWalletModel.php';
require_once __DIR__ . '/../models/WalletTransactionModel.php';
require_once __DIR__ . '/../helpers/StripeHelper.php';

class WalletController
{
    private $walletModel;
    private $transactionModel;
    private $stripeHelper;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->walletModel = new MemberWalletModel();
        $this->transactionModel = new WalletTransactionModel();
        $this->stripeHelper = new StripeHelper();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? '';

        switch ($action) {
            case 'topup':
                $this->processTopUp();
                break;
            case 'create_payment_intent':
                $this->createPaymentIntent();
                break;
            case 'confirm_payment':
                $this->confirmPayment();
                break;
            case 'get_publishable_key':
                $this->getPublishableKey();
                break;
            case 'withdraw':
                $this->processWithdrawal();
                break;
            case 'get_wallet':
                $this->getWallet();
                break;
            case 'pay_with_wallet':
                $this->payWithWallet();
                break;
            default:
                header('Location: index.php?controller=profile&action=view');
                exit();
        }
    }

    public function getWalletData($memberId)
    {
        $wallet = $this->walletModel->getWallet($memberId);
        $transactions = $this->transactionModel->getTransactions($memberId);

        return [
            'wallet' => $wallet,
            'transactions' => $transactions
        ];
    }

    private function processTopUp()
    {
        try {
            if (!isset($_SESSION['member_id'])) {
                throw new Exception("Please login first");
            }

            $amount = floatval($_POST['amount'] ?? 0);
            if ($amount <= 0) {
                throw new Exception("Invalid amount");
            }

            $memberId = $_SESSION['member_id'];

            // Get current balance
            $wallet = $this->walletModel->getWallet($memberId);
            $balanceBefore = $wallet['balance'];

            // Update balance
            if ($this->walletModel->updateBalance($memberId, $amount)) {
                $balanceAfter = $balanceBefore - $amount;

                // Create transaction record
                $this->transactionModel->createTransaction([
                    'member_id' => $memberId,
                    'transaction_type' => 'topup',
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'payment_method' => 'Credit Card', // Simulated
                    'description' => 'Wallet Top Up'
                ]);

                $_SESSION['successMessage'] = "Top up successful! New balance: RM " . number_format($balanceAfter, 2);
            } else {
                throw new Exception("Top up failed");
            }
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        header('Location: index.php?controller=profile&action=view');
        exit();
    }

    /**
     * Get Stripe publishable key for frontend
     */
    private function getPublishableKey()
    {
        header('Content-Type: application/json');
        echo json_encode([
            'publishable_key' => $this->stripeHelper->getPublishableKey()
        ]);
        exit();
    }

    /**
     * Create Stripe Payment Intent
     */
    private function createPaymentIntent()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                throw new Exception("Please login first");
            }

            $amount = floatval($_POST['amount'] ?? 0);
            if ($amount <= 0) {
                throw new Exception("Invalid amount");
            }

            $memberId = $_SESSION['member_id'];

            // Create payment intent via Stripe
            $result = $this->stripeHelper->createPaymentIntent(
                $amount,
                $memberId,
                'Earth Grocer Wallet Top-Up'
            );

            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'client_secret' => $result['client_secret'],
                    'payment_intent_id' => $result['payment_intent_id'],
                    'amount' => $result['amount']
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => $result['error']
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        exit();
    }

    /**
     * Confirm payment and update wallet balance
     */
    private function confirmPayment()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                throw new Exception("Please login first");
            }

            $paymentIntentId = $_POST['payment_intent_id'] ?? '';
            if (empty($paymentIntentId)) {
                throw new Exception("Payment intent ID is required");
            }

            // Verify payment with Stripe
            if (!$this->stripeHelper->isPaymentSuccessful($paymentIntentId)) {
                throw new Exception("Payment verification failed");
            }

            // Get payment details
            $paymentDetails = $this->stripeHelper->retrievePaymentIntent($paymentIntentId);
            $amount = $paymentDetails['amount'];
            $memberId = $_SESSION['member_id'];

            // Get current balance
            $wallet = $this->walletModel->getWallet($memberId);
            $balanceBefore = $wallet['balance'];

            // Update balance
            if ($this->walletModel->updateBalance($memberId, $amount)) {
                $balanceAfter = $balanceBefore + $amount;

                // Create transaction record
                $this->transactionModel->createTransaction([
                    'member_id' => $memberId,
                    'transaction_type' => 'topup',
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'payment_method' => 'Stripe',
                    'payment_reference' => $paymentIntentId,
                    'description' => 'Wallet Top Up via Stripe'
                ]);

                // Set session message for flash_alert after redirect
                $_SESSION['successMessage'] = "Top up successful! New balance: RM " . number_format($balanceAfter, 2);

                echo json_encode([
                    'success' => true,
                    'message' => 'Top up successful!',
                    'new_balance' => $balanceAfter
                ]);
            } else {
                throw new Exception("Failed to update wallet balance");
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        exit();
    }

    /**
     * Process wallet withdrawal
     */
    private function processWithdrawal()
    {
        try {
            if (!isset($_SESSION['member_id'])) {
                throw new Exception("Please login first");
            }

            $amount = floatval($_POST['amount'] ?? 0);
            $bankName = $_POST['bank_name'] ?? '';
            $accountNumber = $_POST['account_number'] ?? '';

            if ($amount < 10) {
                throw new Exception("Minimum withdrawal amount is RM 10");
            }

            if ($amount > 1000) {
                throw new Exception("Maximum withdrawal amount is RM 1000 per transaction");
            }

            if (empty($bankName) || empty($accountNumber)) {
                throw new Exception("Please provide bank details");
            }

            $memberId = $_SESSION['member_id'];

            // Get current balance
            $wallet = $this->walletModel->getWallet($memberId);
            $balanceBefore = $wallet['balance'];

            // Check if user has enough balance
            if ($balanceBefore < $amount) {
                throw new Exception("Insufficient balance. Current balance: RM " . number_format($balanceBefore, 2));
            }

            // Update balance (negative amount for withdrawal)
            if ($this->walletModel->updateBalance($memberId, -$amount)) {
                $balanceAfter = $balanceBefore - $amount;

                // Create transaction record
                $this->transactionModel->createTransaction([
                    'member_id' => $memberId,
                    'transaction_type' => 'withdrawal',
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'payment_method' => $bankName,
                    'payment_reference' => $accountNumber,
                    'description' => "Withdrawal to {$bankName} - {$accountNumber}"
                ]);

                $_SESSION['successMessage'] = "Withdrawal successful! RM " . number_format($amount, 2) . " will be transferred to your {$bankName} account.";
            } else {
                throw new Exception("Withdrawal failed");
            }
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        // Redirect back to wallet tab
        header('Location: index.php?controller=profile&action=view&tab=wallet');
        exit();
    }

    private function getWallet()
    {
        $memberId = $_SESSION['member_id'];

        $wallet = $this->walletModel->getWallet($memberId);

        header('Content-Type: application/json');
        echo json_encode($wallet);
        exit;
    }

    private function payWithWallet()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                throw new Exception("Please login first");
            }

            // Get payment details
            $amount = $_POST['amount'];
            $memberId = $_SESSION['member_id'];

            // Get current balance
            $wallet = $this->walletModel->getWallet($memberId);
            $balanceBefore = $wallet['balance'];
            if($amount > $balanceBefore){
                throw new Exception('Not enough balance. ');
            }
            $amount = 0 - $amount;

            // Update balance
            if ($this->walletModel->updateBalance($memberId, $amount)) {
                $balanceAfter = $balanceBefore - $amount;

                // Create transaction record
                $this->transactionModel->createTransaction([
                    'member_id' => $memberId,
                    'transaction_type' => 'purchase',
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'payment_method' => 'Wallet',
                    'payment_reference' => null,
                    'description' => 'Make Order Payment via Wallet'
                ]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Payment successful!',
                    'new_balance' => $balanceAfter
                ]);
            } else {
                throw new Exception("Failed to make payment. ");
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        exit();
    }
}
