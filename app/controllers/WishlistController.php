<?php
require_once __DIR__ . '/../models/WishlistModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/PromotionModel.php';

class WishlistController
{
    private $wishlistModel;
    private $productModel;
    private PromotionModel $promotionModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->wishlistModel = new WishlistModel();
        $this->productModel = new ProductModel();
        $this->promotionModel = new PromotionModel();
    }

    /**
     * Attach promotion fields to products (promo_badge, discounted_price, promo_discount_amount).
     * Only applies active auto promotions (no code): Percentage / Fixed.
     *
     * @param array<int, array<string, mixed>> $products
     * @param array<int, array<string, mixed>> $autoPromotions
     * @return array<int, array<string, mixed>>
     */
    private function applyAutoPromotionsToProducts(array $products, array $autoPromotions): array
    {
        if (empty($autoPromotions) || empty($products)) {
            return $products;
        }

        foreach ($products as &$prod) {
            $original = (float)($prod['product_price'] ?? 0);
            if ($original <= 0) {
                continue;
            }

            $prodCatId = $prod['product_category_id'] ?? ($prod['category_id'] ?? null);
            $bestPromo = null;
            $bestDiscountAmount = 0.0;

            foreach ($autoPromotions as $promo) {
                $promoTypeRaw = (string)($promo['type'] ?? '');
                $promoType = ($promoTypeRaw === 'Fixed') ? 'Value' : $promoTypeRaw;
                $promoValue = (float)($promo['value'] ?? 0);
                $promoCatId = $promo['category_id'] ?? null;

                $isGlobal = ($promoCatId === null || $promoCatId === '' || (int)$promoCatId === 0);
                $isSameCategory = (!$isGlobal && (string)$promoCatId === (string)$prodCatId);
                if (!$isGlobal && !$isSameCategory) {
                    continue;
                }

                $discountAmount = 0.0;
                if ($promoType === 'Percentage') {
                    $pct = max(0.0, min(100.0, $promoValue));
                    $discountAmount = $original * $pct / 100.0;
                } elseif ($promoType === 'Value') {
                    $discountAmount = max(0.0, $promoValue);
                } else {
                    continue;
                }

                $discountAmount = min($original, $discountAmount);
                if ($discountAmount > $bestDiscountAmount) {
                    $bestDiscountAmount = $discountAmount;
                    $bestPromo = $promo;
                }
            }

            if (!$bestPromo || $bestDiscountAmount <= 0) {
                continue;
            }

            $discounted = max(0.0, $original - $bestDiscountAmount);
            if ($discounted >= $original) {
                continue;
            }

            $promoTypeRaw = (string)($bestPromo['type'] ?? '');
            $promoType = ($promoTypeRaw === 'Fixed') ? 'Value' : $promoTypeRaw;
            $promoValue = (float)($bestPromo['value'] ?? 0);

            $promoBadge = '';
            if ($promoType === 'Percentage') {
                $promoBadge = (string)((int)round($promoValue)) . '% OFF';
            } elseif ($promoType === 'Value') {
                $isInt = abs($promoValue - round($promoValue)) < 0.01;
                $rm = $isInt ? (string)((int)round($promoValue)) : number_format($promoValue, 2);
                $promoBadge = 'RM ' . $rm . ' OFF';
            }

            $prod['promo_type'] = $promoType;
            $prod['promo_value'] = $promoValue;
            $prod['promo_badge'] = $promoBadge;
            $prod['promo_discount_amount'] = $bestDiscountAmount;
            $prod['discounted_price'] = $discounted;
        }
        unset($prod);

        return $products;
    }

    /**
     * Main entry point - handles all actions
     */
    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'view';

        switch ($action) {
            case 'add':
                $this->add();
                break;
            case 'remove':
                $this->remove();
                break;
            case 'toggle':
                $this->toggle();
                break;
            case 'check':
                $this->check();
                break;
            case 'ids':
                $this->ids();
                break;
            case 'counts':
                $this->counts();
                break;
            case 'view':
            default:
                $this->view();
        }
    }

    /**
     * Add product to wishlist
     */
    public function add()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Please login to add items to wishlist']);
                return;
            }

            $memberId = $_SESSION['member_id'];
            $productId = $_POST['product_id'] ?? $_GET['product_id'] ?? null;

            if (!$productId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                return;
            }

            // Get current product price
            $product = $this->productModel->getById($productId, PDO::FETCH_ASSOC);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                return;
            }

            $priceWhenAdded = $product['product_price'];
            $wishlistId = $this->wishlistModel->addToWishlist($memberId, $productId, $priceWhenAdded);

            echo json_encode([
                'success' => true,
                'message' => 'Product added to wishlist',
                'wishlist_id' => $wishlistId,
                'count' => $this->wishlistModel->countByMember($memberId)
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Get all wishlist product IDs for the current member (for UI pre-fill)
     */
    public function ids()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                echo json_encode(['logged_in' => false, 'product_ids' => []]);
                return;
            }

            $memberId = $_SESSION['member_id'];
            $productIds = $this->wishlistModel->getWishlistProductIds($memberId);

            echo json_encode([
                'logged_in' => true,
                'product_ids' => array_map('intval', $productIds),
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Get wishlist counts grouped by product_id (for UI display).
     * Accepts product_ids via JSON body ({product_ids: [...]}) or form/query params.
     */
    public function counts()
    {
        header('Content-Type: application/json');

        try {
            $productIds = [];

            // JSON body support
            $raw = file_get_contents('php://input');
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && isset($decoded['product_ids'])) {
                    $productIds = $decoded['product_ids'];
                }
            }

            // Form / query support
            if (empty($productIds)) {
                $productIds = $_POST['product_ids'] ?? $_GET['product_ids'] ?? [];
            }

            if (is_string($productIds)) {
                // allow "1,2,3"
                $productIds = preg_split('/\s*,\s*/', trim($productIds), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
            if (!is_array($productIds)) {
                $productIds = [];
            }

            $counts = $this->wishlistModel->countByProductIds($productIds);

            echo json_encode([
                'success' => true,
                'counts' => $counts,
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Remove product from wishlist
     */
    public function remove()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Please login first']);
                return;
            }

            $memberId = $_SESSION['member_id'];
            $productId = $_POST['product_id'] ?? $_GET['product_id'] ?? null;
            $wishlistId = $_POST['wishlist_id'] ?? $_GET['wishlist_id'] ?? null;

            if ($wishlistId) {
                $result = $this->wishlistModel->removeById($wishlistId, $memberId);
            } elseif ($productId) {
                $result = $this->wishlistModel->removeFromWishlist($memberId, $productId);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Product ID or Wishlist ID is required']);
                return;
            }

            echo json_encode([
                'success' => true,
                'message' => 'Product removed from wishlist',
                'count' => $this->wishlistModel->countByMember($memberId)
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Toggle product in wishlist (add if not exists, remove if exists)
     */
    public function toggle()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Please login to manage wishlist']);
                return;
            }

            $memberId = $_SESSION['member_id'];
            $productId = $_POST['product_id'] ?? $_GET['product_id'] ?? null;

            if (!$productId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                return;
            }

            $isInWishlist = $this->wishlistModel->isInWishlist($memberId, $productId);

            if ($isInWishlist) {
                $this->wishlistModel->removeFromWishlist($memberId, $productId);
                echo json_encode([
                    'success' => true,
                    'message' => 'Product removed from wishlist',
                    'in_wishlist' => false,
                    'count' => $this->wishlistModel->countByMember($memberId)
                ]);
            } else {
                // Get current product price
                $product = $this->productModel->getById($productId, PDO::FETCH_ASSOC);
                if (!$product) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Product not found']);
                    return;
                }

                $priceWhenAdded = $product['product_price'];
                $wishlistId = $this->wishlistModel->addToWishlist($memberId, $productId, $priceWhenAdded);

                echo json_encode([
                    'success' => true,
                    'message' => 'Product added to wishlist',
                    'in_wishlist' => true,
                    'wishlist_id' => $wishlistId,
                    'count' => $this->wishlistModel->countByMember($memberId)
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Check if product is in wishlist
     */
    public function check()
    {
        header('Content-Type: application/json');

        try {
            if (!isset($_SESSION['member_id'])) {
                echo json_encode(['in_wishlist' => false, 'logged_in' => false]);
                return;
            }

            $memberId = $_SESSION['member_id'];
            $productId = $_GET['product_id'] ?? null;

            if (!$productId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                return;
            }

            $isInWishlist = $this->wishlistModel->isInWishlist($memberId, $productId);

            echo json_encode([
                'in_wishlist' => $isInWishlist,
                'logged_in' => true,
                'count' => $this->wishlistModel->countByMember($memberId)
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * View wishlist (returns data for profile page)
     */
    public function view()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            exit;
        }

        $memberId = $_SESSION['member_id'];
        return $this->getWishlistData($memberId);
    }

    /**
     * Get wishlist data for a member (used by ProfileController)
     */
    public function getWishlistData($memberId)
    {
        try {
            $wishlistItems = $this->wishlistModel->getWishlistByMember($memberId);

            // Apply active auto promotions to wishlist items (for consistent UI pricing/badges)
            $autoPromotions = $this->promotionModel->getActiveAutoPromotions();
            $wishlistItems = $this->applyAutoPromotionsToProducts($wishlistItems, $autoPromotions);

            // Calculate price change percentage for each item
            foreach ($wishlistItems as &$item) {
                $priceWhenAdded = (float)$item['price_when_added'];
                $currentPrice = (float)$item['product_price'];

                if ($priceWhenAdded > 0) {
                    $priceDiff = $currentPrice - $priceWhenAdded;
                    $percentageChange = ($priceDiff / $priceWhenAdded) * 100;
                    $item['price_change'] = $priceDiff;
                    $item['percentage_change'] = round($percentageChange, 1);
                } else {
                    $item['price_change'] = 0;
                    $item['percentage_change'] = 0;
                }
            }
            unset($item);

            return [
                'items' => $wishlistItems,
                'count' => count($wishlistItems)
            ];
        } catch (Exception $e) {
            error_log("Error fetching wishlist data: " . $e->getMessage());
            return [
                'items' => [],
                'count' => 0
            ];
        }
    }

    /**
     * Get wishlist product IDs for a member (for quick check in views)
     */
    public function getWishlistProductIds($memberId)
    {
        try {
            return $this->wishlistModel->getWishlistProductIds($memberId);
        } catch (Exception $e) {
            error_log("Error fetching wishlist product IDs: " . $e->getMessage());
            return [];
        }
    }
}
