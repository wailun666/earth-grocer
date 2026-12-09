<?php

/**
 * Stripe Helper Class
 * 
 * Wrapper for Stripe API operations
 * Makes it easy to create payments, handle errors, etc.
 */

require_once __DIR__ . '/../../vendor/autoload.php';

class StripeHelper
{
    private $stripe;
    private $config;

    public function __construct()
    {
        // Load Stripe configuration
        $this->config = require __DIR__ . '/../config/stripe.php';

        // Get the appropriate keys based on mode (test or live)
        $mode = $this->config['mode'];
        $apiKey = $this->config[$mode]['secret_key'];

        // Initialize Stripe with secret key
        \Stripe\Stripe::setApiKey($apiKey);
    }

    /**
     * Get publishable key for frontend
     * 
     * @return string Publishable key
     */
    public function getPublishableKey()
    {
        $mode = $this->config['mode'];
        return $this->config[$mode]['publishable_key'];
    }

    /**
     * Create a Payment Intent
     * 
     * @param float $amount Amount in MYR (e.g., 50.00)
     * @param int $userId User ID for metadata
     * @param string $description Payment description
     * @return array Payment Intent data or error
     */
    public function createPaymentIntent($amount, $userId, $description = 'Wallet Top-Up')
    {
        try {
            // Convert amount to cents (Stripe requires smallest currency unit)
            $amountInCents = $this->convertToCents($amount);

            // Validate amount
            if ($amountInCents < $this->config['min_amount']) {
                return [
                    'success' => false,
                    'error' => 'Amount is below minimum (RM ' . ($this->config['min_amount'] / 100) . ')'
                ];
            }

            if ($amountInCents > $this->config['max_amount']) {
                return [
                    'success' => false,
                    'error' => 'Amount exceeds maximum (RM ' . ($this->config['max_amount'] / 100) . ')'
                ];
            }

            // Create Payment Intent
            $paymentIntent = \Stripe\PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => $this->config['currency'],
                'description' => $description,
                'metadata' => [
                    'user_id' => $userId,
                    'type' => 'wallet_topup'
                ],
                // Enable automatic payment methods
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            return [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'amount' => $amount
            ];
        } catch (\Stripe\Exception\CardException $e) {
            // Card was declined
            return [
                'success' => false,
                'error' => $e->getError()->message
            ];
        } catch (\Stripe\Exception\RateLimitException $e) {
            // Too many requests
            return [
                'success' => false,
                'error' => 'Too many requests. Please try again later.'
            ];
        } catch (\Stripe\Exception\InvalidRequestException $e) {
            // Invalid parameters
            return [
                'success' => false,
                'error' => 'Invalid request: ' . $e->getError()->message
            ];
        } catch (\Stripe\Exception\AuthenticationException $e) {
            // Authentication failed (wrong API key)
            return [
                'success' => false,
                'error' => 'Authentication failed. Please check API keys.'
            ];
        } catch (\Stripe\Exception\ApiConnectionException $e) {
            // Network problem
            return [
                'success' => false,
                'error' => 'Network error. Please check your connection.'
            ];
        } catch (\Stripe\Exception\ApiErrorException $e) {
            // Generic Stripe error
            return [
                'success' => false,
                'error' => 'Payment error: ' . $e->getError()->message
            ];
        } catch (Exception $e) {
            // Something else happened
            return [
                'success' => false,
                'error' => 'An unexpected error occurred: ' . $e->getMessage()
            ];
        }
    }

    public function createOrderPaymentIntent($orderId, $userId, $amount, $description = 'Order Payment')
    {
        try {
            $amountInCents = $this->convertToCents($amount);

            if ($amountInCents <= 0) {
                return [
                    'success' => false,
                    'error' => 'Invalid order amount.'
                ];
            }

            // Create Payment Intent
            $paymentIntent = \Stripe\PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => $this->config['currency'],
                'description' => $description,
                'metadata' => [
                    'user_id' => $userId,
                    'order_id' => $orderId,
                    'type' => 'order_payment'
                ],
                'automatic_payment_methods' => ['enabled' => true],
            ]);

            return [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'amount' => $amount
            ];
        } catch (\Stripe\Exception\CardException $e) {
            // Card was declined
            return [
                'success' => false,
                'error' => $e->getError()->message
            ];
        } catch (\Stripe\Exception\RateLimitException $e) {
            // Too many requests
            return [
                'success' => false,
                'error' => 'Too many requests. Please try again later.'
            ];
        } catch (\Stripe\Exception\InvalidRequestException $e) {
            // Invalid parameters
            return [
                'success' => false,
                'error' => 'Invalid request: ' . $e->getError()->message
            ];
        } catch (\Stripe\Exception\AuthenticationException $e) {
            // Authentication failed (wrong API key)
            return [
                'success' => false,
                'error' => 'Authentication failed. Please check API keys.'
            ];
        } catch (\Stripe\Exception\ApiConnectionException $e) {
            // Network problem
            return [
                'success' => false,
                'error' => 'Network error. Please check your connection.'
            ];
        } catch (\Stripe\Exception\ApiErrorException $e) {
            // Generic Stripe error
            return [
                'success' => false,
                'error' => 'Payment error: ' . $e->getError()->message
            ];
        } catch (Exception $e) {
            // Something else happened
            return [
                'success' => false,
                'error' => 'An unexpected error occurred: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Retrieve a Payment Intent
     * 
     * @param string $paymentIntentId Payment Intent ID
     * @return array Payment Intent data or error
     */
    public function retrievePaymentIntent($paymentIntentId)
    {
        try {
            $paymentIntent = \Stripe\PaymentIntent::retrieve($paymentIntentId);

            return [
                'success' => true,
                'status' => $paymentIntent->status,
                'amount' => $paymentIntent->amount / 100, // Convert back to MYR
                'metadata' => $paymentIntent->metadata
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check if payment was successful
     * 
     * @param string $paymentIntentId Payment Intent ID
     * @return bool True if payment succeeded
     */
    public function isPaymentSuccessful($paymentIntentId)
    {
        $result = $this->retrievePaymentIntent($paymentIntentId);

        if (!$result['success']) {
            return false;
        }

        return $result['status'] === 'succeeded';
    }

    /**
     * Convert MYR amount to cents
     * 
     * @param float $amount Amount in MYR
     * @return int Amount in cents
     */
    private function convertToCents($amount)
    {
        return (int) round($amount * 100);
    }

    /**
     * Get currency symbol
     * 
     * @return string Currency symbol
     */
    public function getCurrencySymbol()
    {
        $symbols = [
            'myr' => 'RM',
            'usd' => '$',
            'eur' => '€',
            'gbp' => '£',
        ];

        return $symbols[$this->config['currency']] ?? $this->config['currency'];
    }

    /**
     * Get minimum top-up amount
     * 
     * @return float Minimum amount in MYR
     */
    public function getMinAmount()
    {
        return $this->config['min_amount'] / 100;
    }

    /**
     * Get maximum top-up amount
     * 
     * @return float Maximum amount in MYR
     */
    public function getMaxAmount()
    {
        return $this->config['max_amount'] / 100;
    }
}
