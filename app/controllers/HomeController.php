<?php require_once __DIR__ . '/../models/PromotionModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

class HomeController
{
    private PromotionModel $promotionModel;
    private ProductModel $productModel;
    private OrderModel $orderModel;

    public function __construct()
    {
        $this->promotionModel = new PromotionModel();
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? 'home';

        switch ($action) {
            case 'about_us':
                $this->aboutUs();
                break;
            default:
                $this->home();
                return;
        }
    }

    public function home()
    {
        try {
            $promotion = $this->promotionModel->getActivePromotions();
            // Reuse ProductController hydration (brand name + image fallback)
            require_once __DIR__ . '/ProductController.php';
            $productController = new ProductController();
            $product = $productController->getHomeProducts();
            
            // Top selling products (current month) from order_item quantity grouped by product_id
            $topSellingRows = $this->orderModel->getTopSellingProductIdsCurrentMonth(5);
            // Build the actual $topSelling list later (after promo fields are attached onto $product)
            $topSelling = [];

            // Discount items (auto promotions: no code; supports Percentage + Fixed)
            $autoPromotions = $this->promotionModel->getActiveAutoPromotions();

            $discountProducts = [];
            foreach ($product as $prod) {
                $original = (float)($prod['product_price'] ?? 0);
                if ($original <= 0) {
                    continue;
                }

                // Product table uses product_category_id (some other queries alias it as category_id)
                $prodCatId = $prod['product_category_id'] ?? ($prod['category_id'] ?? null);

                $bestPromo = null;
                $bestDiscountAmount = 0.0;
               

                foreach ($autoPromotions as $promo) {
                
                    $promoTypeRaw = (string)($promo['type'] ?? '');
                    // CMS uses "Fixed" for fixed-amount discounts; normalize to "Value"
                    $promoType = ($promoTypeRaw === 'Fixed') ? 'Value' : $promoTypeRaw;
                    $promoValue = (float)($promo['value'] ?? 0);
                    $promoCatId = $promo['category_id'] ?? null;
                 

                    // category match: null/0 = global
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
                

                // badge label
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
                $discountProducts[] = $prod;
            }

            // Also attach promo fields onto the main product list so other sections can render promos.
            $promoById = [];
            foreach ($discountProducts as $dp) {
                $pid = (string)($dp['product_id'] ?? '');
                if ($pid !== '') {
                    $promoById[$pid] = $dp;
                }
            }
            foreach ($product as &$p) {
                $pid = (string)($p['product_id'] ?? '');
                if ($pid !== '' && isset($promoById[$pid])) {
                    $p['promo_type'] = $promoById[$pid]['promo_type'] ?? null;
                    $p['promo_value'] = $promoById[$pid]['promo_value'] ?? null;
                    $p['promo_badge'] = $promoById[$pid]['promo_badge'] ?? '';
                    $p['promo_discount_amount'] = $promoById[$pid]['promo_discount_amount'] ?? null;
                    $p['discounted_price'] = $promoById[$pid]['discounted_price'] ?? null;
                }
            }
            unset($p);

            // New arrivals: pick newest products by created_at (fallback to product_id if created_at missing)
            $newArrivals = $product;
            usort($newArrivals, static function ($a, $b) {
                $aCreated = $a['created_at'] ?? null;
                $bCreated = $b['created_at'] ?? null;
                $aTime = $aCreated ? (strtotime((string)$aCreated) ?: 0) : 0;
                $bTime = $bCreated ? (strtotime((string)$bCreated) ?: 0) : 0;

                if ($aTime === $bTime) {
                    return ((int)($b['product_id'] ?? 0)) <=> ((int)($a['product_id'] ?? 0));
                }
                return $bTime <=> $aTime;
            });
            $newArrivals = array_slice($newArrivals, 0, 10);

            // Now build top-selling products using the (promo-enriched) hydrated $product list
            $productById = [];
            foreach ($product as $p) {
                $pid = (string)($p['product_id'] ?? '');
                if ($pid !== '') {
                    $productById[$pid] = $p;
                }
            }
            foreach ($topSellingRows as $row) {
                $pid = (string)($row['product_id'] ?? '');
                if ($pid === '' || !isset($productById[$pid])) {
                    continue;
                }
                $prod = $productById[$pid];
                $prod['total_sold'] = (int)($row['total_sold'] ?? 0);
                $topSelling[] = $prod;
            }

            usort($discountProducts, function ($a, $b) {
                $da = (float)($a['promo_discount_amount'] ?? 0);
                $db = (float)($b['promo_discount_amount'] ?? 0);
                if ($da === $db) {
                    return ((int)($b['product_id'] ?? 0)) <=> ((int)($a['product_id'] ?? 0));
                }
                return $db <=> $da;
            });

            // keep UI light
            $discountProducts = array_slice($discountProducts, 0, 12);
            require __DIR__ . '/../views/home.php';
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }

    public function aboutUs()
    {
        require __DIR__ . '/../views/about_us.php';
    }
}
