<?php
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/PromotionModel.php';
require_once __DIR__ . '/../models/RatingModel.php';

class ProductController
{
    private $productModel;
    private PromotionModel $promotionModel;
    private $ratingModel;

    public function __construct()
    {
        // session_start();
        $this->productModel = new ProductModel();
        $this->promotionModel = new PromotionModel();
        $this->ratingModel = new RatingModel();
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

    public function getProducts()
    {
        return $this->productModel->getProducts(PDO::FETCH_ASSOC);
    }

    /**
     * Lightweight helper for home page: returns products with brand_name and image fallback.
     */
    public function getHomeProducts(): array
    {
        $products = $this->productModel->getProducts(PDO::FETCH_ASSOC);
        $brands = $this->productModel->getBrands(PDO::FETCH_ASSOC);

        // Build brand map
        $brandMap = [];
        foreach ($brands as $brand) {
            $brandMap[(string)$brand['brand_id']] = $brand['brand_name'];
        }

        foreach ($products as &$product) {
            $productId = (int)($product['product_id'] ?? 0);
            $brandId = (string)($product['product_brand_id'] ?? '');
            $product['brand_name'] = $brandMap[$brandId] ?? 'Brand';

            if (empty($product['image_url'])) {
                $images = $this->productModel->getImages($productId);
                if (!empty($images)) {
                    $product['image_url'] = $images[0];
                }
            }
        }
        unset($product);

        return $products;
    }

    /**
     * Main entry point - handles all actions
     */
    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'list';

        switch ($action) {
            case 'shop':
                $this->shop();
                break;
            case 'search_suggest':
                $this->searchSuggest();
                break;
            case 'view':
                $this->viewProduct();
                break;
            case 'list':
                $this->list();
                break;
            case 'new':
                $this->showForm();
                break;
            case 'edit':
                $this->showForm();
                break;
            case 'create':
                $this->create();
                break;
            case 'update':
                $this->update();
                break;
            case 'delete_image':
                $this->deleteImage();
                break;
            case 'product_update_status':
                $this->updateStatus();
                break;
            default:
                $this->list();
        }
    }

    /**
     * Public product detail page
     */
    public function viewProduct()
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        if (!$id) {
            header('Location: index.php?controller=product&action=shop');
            exit;
        }

        try {
            $currentMemberId = $_SESSION['member_id'] ?? null;
            $product = $this->productModel->getById($id, PDO::FETCH_ASSOC);
            if (!$product) {
                include __DIR__ . '/../views/404.php';
                return;
            }

            $images = $this->productModel->getImages($id);
            $brands = $this->productModel->getBrands(PDO::FETCH_ASSOC);
            $categories = $this->productModel->getCategories(PDO::FETCH_ASSOC);

            $brandMap = [];
            foreach ($brands as $brand) {
                $brandMap[(string)$brand['brand_id']] = $brand['brand_name'];
            }

            $categoryName = '';
            foreach ($categories as $cat) {
                if ((string)$cat['category_id'] === (string)$product['product_category_id']) {
                    $categoryName = $cat['category_name'];
                    break;
                }
            }

            $product['brand_name'] = $brandMap[(string)$product['product_brand_id']] ?? 'Brand';

            $related = $this->productModel->getFiltered(
                ['category' => $product['product_category_id']],
                PDO::FETCH_ASSOC
            );
            $related = array_values(array_filter($related, static fn($item) => (int)$item['product_id'] !== $id));
            $related = array_slice($related, 0, 8);

            foreach ($related as &$rel) {
                $rel['brand_name'] = $brandMap[(string)$rel['product_brand_id']] ?? 'Brand';
                $relImages = $this->productModel->getImages((int)$rel['product_id']);
                $rel['image_url'] = $relImages[0] ?? $rel['image_url'] ?? null;
            }
            unset($rel);

            // Apply auto promotions to main product + related products (for badge/price)
            $autoPromotions = $this->promotionModel->getActiveAutoPromotions();
            $product = $this->applyAutoPromotionsToProducts([$product], $autoPromotions)[0] ?? $product;
            $related = $this->applyAutoPromotionsToProducts($related, $autoPromotions);
            $reviews = $this->ratingModel->getReviewsByProductId($id, $currentMemberId);

            $totalReviews = count($reviews);
            $averageRating = 0;

            if ($totalReviews > 0) {
                $sum = array_reduce($reviews, fn($carry, $item) => $carry + (int)$item->rating_score, 0);
                $averageRating = round($sum / $totalReviews, 1);
            }

            require_once __DIR__ . '/../views/product_view.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error loading product: " . $e->getMessage();
            header('Location: index.php?controller=product&action=shop');
            exit;
        }
    }

    /**
     * List all products with optional search/filter and pagination
     */
    public function list()
    {
        try {
            // Get filter parameters from GET (for filtering/searching)
            $category = $_GET['category'] ?? $_POST['category'] ?? '';
            $stock = $_GET['stock'] ?? $_POST['stock'] ?? '';
            $productStatus = $_GET['product_status'] ?? $_POST['product_status'] ?? '';
            $searchName = $_GET['name'] ?? $_POST['name'] ?? '';
            $brand = $_GET['brand'] ?? $_POST['brand'] ?? '';

            // Get pagination parameters
            $page = isset($_GET['page']) ? (int)$_GET['page'] : (isset($_POST['page']) ? (int)$_POST['page'] : 1);
            $itemsPerPage = 10; // You can make this configurable
            
            // Ensure page is at least 1
            if ($page < 1) {
                $page = 1;
            }

            // Build filters array for SQL-level filtering (MORE EFFICIENT)
            $filters = [];
            if (!empty($searchName)) {
                $filters['name'] = $searchName;
            }
            if (!empty($category)) {
                $filters['category'] = $category;
            }
            if (!empty($stock)) {
                $filters['stock'] = $stock;
            }
            if (!empty($brand)) {
                $filters['brand'] = $brand;
            }
            if ($productStatus !== '') {
                $filters['product_status'] = $productStatus;
            }

            // Pagination meta
            $totalItems = $this->productModel->countFiltered($filters);
            $totalPages = max(1, (int)ceil($totalItems / $itemsPerPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }

            // Fetch only the current page
            $products = $this->productModel->getFilteredPaginated($filters, $page, $itemsPerPage, PDO::FETCH_ASSOC);

            // Get categories and brands for dropdowns and display
            $categories = $this->productModel->getCategories(PDO::FETCH_ASSOC);
            $brands = $this->productModel->getBrands(PDO::FETCH_ASSOC);

            // Build pagination base URL preserving filters
            $pageUrl = 'product.php?' . http_build_query([
                'action' => 'list',
                'name' => $searchName,
                'category' => $category,
                'stock' => $stock,
                'brand' => $brand,
                'product_status' => $productStatus,
                'page' => ''
            ]);

        // Pass data to view (filter values are available for form persistence)
        require_once __DIR__ . '/../views/cms/product_list.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error loading products: " . $e->getMessage();
            $this->redirect('list');
        }
    }

    /**
     * Public-facing product catalogue with filters/search
     */
    public function shop()
    {
        try {
            $search = trim($_GET['search'] ?? '');
            $category = $_GET['category'] ?? '';
            $brandParam = $_GET['brand'] ?? [];
            $selectedBrands = is_array($brandParam)
                ? array_filter($brandParam, static fn($b) => $b !== '')
                : ($brandParam !== '' ? [$brandParam] : []);
            $sort = $_GET['sort'] ?? 'newest';
            $newOnly = ($_GET['new'] ?? '') === '1';
            $columns = isset($_GET['columns']) ? (int)$_GET['columns'] : 4;
            $columns = max(2, min(6, $columns)); // clamp between 2 and 6 columns

            $products = $this->productModel->getProducts(PDO::FETCH_ASSOC);
            $categories = $this->productModel->getCategories(PDO::FETCH_ASSOC);
            $brands = $this->productModel->getBrands(PDO::FETCH_ASSOC);
            $brandCategoryMap = $this->productModel->getBrandCategoryMap();
            // Build category descendants map (include self) for parent/sub-category filtering
            $children = [];
            foreach ($categories as $cat) {
                $parentId = isset($cat['parent_id']) ? (string)$cat['parent_id'] : '';
                $catId = (string)($cat['category_id'] ?? '');
                if (!isset($children[$parentId])) {
                    $children[$parentId] = [];
                }
                $children[$parentId][] = $catId;
            }
            $categoryDescendants = [];
            $collect = function ($id) use (&$children, &$collect, &$categoryDescendants) {
                if (isset($categoryDescendants[$id])) {
                    return $categoryDescendants[$id];
                }
                $desc = [$id];
                foreach ($children[$id] ?? [] as $childId) {
                    $desc = array_merge($desc, $collect($childId));
                }
                // de-duplicate
                $categoryDescendants[$id] = array_values(array_unique($desc));
                return $categoryDescendants[$id];
            };
            foreach ($categories as $cat) {
                $catId = (string)($cat['category_id'] ?? '');
                if ($catId !== '') {
                    $collect($catId);
                }
            }

            // Build brand map for quick lookup
            $brandMap = [];
            foreach ($brands as $brand) {
                $brandMap[(string)$brand['brand_id']] = $brand['brand_name'];
            }

            // Category -> brands map from brand_category pivot table
            $brandsByCategory = [];
            foreach ($brandCategoryMap as $catId => $brandIds) {
                $brandsByCategory[(string)$catId] = array_values(array_unique(array_map('strval', $brandIds)));
            }

            // Determine "new arrival" marker and hydrate products
            $maxProductId = 0;
            foreach ($products as &$product) {
                $productId = (int)($product['product_id'] ?? 0);
                $maxProductId = max($maxProductId, $productId);

                $brandId = (string)($product['product_brand_id'] ?? '');
                $product['brand_name'] = $brandMap[$brandId] ?? 'Brand';

                // Fallback: pull first image via product_image table if subquery was empty
                    $images = $this->productModel->getImages($productId);
                if (!empty($images)) {
                    $product['image_url'] = $images[0];
                }
            }
            unset($product);

            foreach ($products as &$product) {
                $isNew = false;
                if (!empty($product['created_at'])) {
                    $isNew = strtotime($product['created_at']) >= strtotime('-30 days');
                }
                if (!$isNew && $maxProductId > 0) {
                    $isNew = ((int)($product['product_id'] ?? 0)) >= ($maxProductId - 12);
                }
                $product['is_new_arrival'] = $isNew;
            }
            unset($product);

            // Apply auto promotions to all products (used by server render + JS PRODUCTS array)
            $autoPromotions = $this->promotionModel->getActiveAutoPromotions();
            $products = $this->applyAutoPromotionsToProducts($products, $autoPromotions);

            $selected = [
                'search' => $search,
                'category' => $category,
                'brands' => $selectedBrands,
                'sort' => $sort,
                'new' => $newOnly,
                'columns' => $columns,
            ];

            require_once __DIR__ . '/../views/product.php';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error loading products: " . $e->getMessage();
            header('Location: index.php');
            exit;
        }
    }

    /**
     * JSON search suggestions for header autocomplete
     */
    public function searchSuggest()
    {
        header('Content-Type: application/json');
        try {
            $term = trim($_GET['q'] ?? '');
            if ($term === '') {
                echo json_encode(['items' => [], 'total' => 0]);
                return;
            }

            $limit = isset($_GET['limit']) ? max(1, min(10, (int)$_GET['limit'])) : 5;
            $suggestions = $this->productModel->getSearchSuggestions($term, $limit);

            // Normalize data for the frontend
            $items = array_map(function ($row) {
                $rawImg = $row['image_url'] ?? '';
                if (empty($rawImg)) {
                    $img = '/earth_grocer/public/images/logo.png';
                } elseif (preg_match('#^https?://#i', $rawImg)) {
                    $img = $rawImg;
                } else {
                    $clean = ltrim($rawImg, '/');
                    $clean = preg_replace('#^public/#', '', $clean);
                    $img = '/earth_grocer/public/' . $clean;
                }
                return [
                    'id' => (int)($row['product_id'] ?? 0),
                    'name' => $row['product_name'] ?? '',
                    'price' => (float)($row['product_price'] ?? 0),
                    'brand' => $row['brand_name'] ?? '',
                    'image_url' => $img,
                ];
            }, $suggestions['items'] ?? []);

            echo json_encode([
                'items' => $items,
                'total' => (int)($suggestions['total'] ?? 0),
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['items' => [], 'total' => 0, 'error' => 'Search failed']);
        }
    }

    /**
     * Show product form (new or edit)
     */
    public function showForm()
    {
        $id = $_GET['id'] ?? null;
        $product = null;
        $productImages = [];

        if ($id) {
            try {
                $product = $this->productModel->getById($id, PDO::FETCH_ASSOC);
                if (!$product) {
                    $_SESSION['errorMessage'] = "Product not found";
                    $this->redirect('list');
                    return;
                }
                $productImages = $this->productModel->getImageRecords($id);
            } catch (Exception $e) {
                $_SESSION['errorMessage'] = "Error loading product: " . $e->getMessage();
                $this->redirect('list');
                return;
            }
        }

        // Get categories/brands for dropdowns
        $categories = $this->productModel->getCategories(PDO::FETCH_ASSOC);
        $brands = $this->productModel->getBrands(PDO::FETCH_ASSOC);
        $brandCategoryMap = $this->productModel->getBrandCategoryMap();
        // Precompute category => brands for the form JS
        $brandsByCategory = [];
        foreach ($brandCategoryMap as $catId => $brandIds) {
            $brandsByCategory[(string)$catId] = array_values(array_unique(array_map('strval', (array)$brandIds)));
        }
        $brandListForJs = array_map(static function ($brand) {
            return [
                'value' => (string)($brand['brand_id'] ?? ''),
                'label' => (string)($brand['brand_name'] ?? ''),
            ];
        }, $brands);
        $categoryListForJs = array_map(static function ($cat) {
            return [
                'value' => (string)($cat['category_id'] ?? ''),
                'label' => (string)($cat['category_name'] ?? ''),
            ];
        }, $categories);
        $latestId = $this->productModel->getLatestId();

        $viewPath = __DIR__ . '/../views/cms/product_form.php';
        if (!file_exists($viewPath)) {
            $_SESSION['errorMessage'] = "Product form view not found";
            $this->redirect('list');
            return;
        }

        require_once $viewPath;
    }

    /**
     * Create a new product
     */
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('list');
            return;
        }

        try {
            // Sanitize and collect data
            $data = [
                'product_name' => trim($_POST['product_name'] ?? ''),
                'product_price' => $_POST['product_price'] ?? '',
                'product_description' => trim($_POST['product_description'] ?? '') ?: null,
                'product_quantity' => $_POST['product_quantity'] ?? '',
                'product_category_id' => $_POST['category_id'] ?? '',
                'product_brand_id' => $_POST['product_brand_id'] ?? '',
                'stock_status' => $this->computeStockStatus($_POST['product_quantity']),
            ];

            // Validation
            if ($data['product_name'] === '') {
                throw new Exception("Product name is required");
            }

            $price = filter_var($data['product_price'], FILTER_VALIDATE_FLOAT);
            if ($price === false || $price <= 0) {
                throw new Exception("Invalid product price");
            }
            $data['product_price'] = $price;

            $quantity = filter_var($data['product_quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($quantity === false) {
                throw new Exception("Product quantity must be an integer greater than 0");
            }
            $data['product_quantity'] = $quantity;

            $categoryId = filter_var($data['product_category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($categoryId === false) {
                throw new Exception("Category is required");
            }
            $data['product_category_id'] = $categoryId;

            $brandId = filter_var($data['product_brand_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($brandId === false) {
                throw new Exception("Brand is required");
            }
            $data['product_brand_id'] = $brandId;

            // Generate SKU using brand and product name
            $brand = $this->productModel->getBrandById($brandId);
            if (!$brand || empty($brand['brand_name'])) {
                throw new Exception("Unable to generate SKU: brand not found");
            }
            $data['product_sku'] = $this->generateSku($brand['brand_name'], $data['product_name']);

            // Handle image uploads (optional)
            $imageUrls = $this->handleUploads();

            $productId = $this->productModel->create($data);

            // Persist uploaded images if any
            if (!empty($imageUrls)) {
                $this->productModel->addImages($productId, $imageUrls);
            }

            $_SESSION['successMessage'] = "Product created successfully!";
            $this->redirect('list');
        } catch (Exception $e) {
            // Preserve the exact error message for the user
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('new');
        }
    }

    /**
     * Update an existing product
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('list');
            return;
        }

        $id = $_POST['product_id'] ?? null;
        if (!$id) {
            $_SESSION['errorMessage'] = "Product ID is required";
            $this->redirect('list');
            return;
        }

        try {
            // Fetch current quantity from DB to avoid trusting client input
            $currentProduct = $this->productModel->getById($id, PDO::FETCH_ASSOC);
            if (!$currentProduct) {
                throw new Exception("Product not found");
            }
            $currentQty = (int)($currentProduct['product_quantity'] ?? 0);

            $stockValueRaw = $_POST['stockValue'] ?? '';
            $stockValue = ($stockValueRaw === '' || $stockValueRaw === null) ? 0 : (int)$stockValueRaw;
            if ($stockValue < 0) {
                throw new Exception("Stock value must be zero or positive");
            }
            $stockType = $_POST['stockType'] ?? 'in';
            $quantity = $stockType === 'out'
                ? $currentQty - $stockValue
                : $currentQty + $stockValue;

            if ($quantity < 0) {
                throw new Exception("Insufficient stock to remove");
            }
      
            $data = [
                'product_name' => trim($_POST['product_name'] ?? ''),
                'product_price' => $_POST['product_price'] ?? '',
                'product_description' => trim($_POST['product_description'] ?? '') ?: null,
                'product_quantity' => $quantity,
                'product_category_id' => $_POST['category_id'] ?? '',
                'product_brand_id' => $_POST['product_brand_id'] ?? '',
                'stock_status' => $this->computeStockStatus($quantity),
            ];

            // Validation
            if ($data['product_name'] === '') {
                throw new Exception("Product name is required");
            }

            $price = filter_var($data['product_price'], FILTER_VALIDATE_FLOAT);
            if ($price === false || $price <= 0) {
                throw new Exception("Invalid product price");
            }
            $data['product_price'] = $price;

            $quantity = filter_var($data['product_quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($quantity === false) {
                throw new Exception("Product quantity must be an integer greater than 0");
            }
            $data['product_quantity'] = $quantity;

            $categoryId = filter_var($data['product_category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($categoryId === false) {
                throw new Exception("Category is required");
            }
            $data['product_category_id'] = $categoryId;

            $brandId = filter_var($data['product_brand_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($brandId === false) {
                throw new Exception("Brand is required");
            }
            $data['product_brand_id'] = $brandId;

            // Handle image uploads (optional)
            $imageUrls = $this->handleUploads();

            $this->productModel->update($id, $data);

            // Append new images if any
            if (!empty($imageUrls)) {
                $this->productModel->addImages($id, $imageUrls);
            }

            $_SESSION['successMessage'] = "Product updated successfully!";
            $this->redirect('list');
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            $this->redirect('edit', ['id' => $id]);
        }
    }

    /**
     * Delete a single product image (DB + file).
     */
    public function deleteImage()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('list');
            return;
        }

        $imageId = isset($_POST['image_id']) ? (int)$_POST['image_id'] : 0;
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

        if ($imageId <= 0 || $productId <= 0) {
            $_SESSION['errorMessage'] = "Invalid image request";
            $this->redirect('list');
            return;
        }

        try {
            $deleted = $this->productModel->deleteImage($imageId);
            $_SESSION['successMessage'] = $deleted
                ? "Image removed successfully."
                : "Image not found or already removed.";
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Failed to delete image: " . $e->getMessage();
        }

        $this->redirect('edit', ['id' => $productId]);
    }

    /**
     * Toggle product status (activate/deactivate) based on current trash value.
     */
    public function updateStatus(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            $_SESSION['errorMessage'] = "Product ID is required";
            $this->redirect('list');
            return;
        }

        try {
            $product = $this->productModel->getByIdWithTrashed($id, PDO::FETCH_ASSOC);
            if (!$product) {
                $_SESSION['errorMessage'] = "Product not found";
                $this->redirect('list');
                return;
            }

            $isTrashed = !empty($product['trash']);
            $newTrashed = !$isTrashed;
            $this->productModel->updateStatus($id, $newTrashed);

            $_SESSION['successMessage'] = $newTrashed
                ? "Product deactivated successfully!"
                : "Product activated successfully!";
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = "Error updating product: " . $e->getMessage();
        }

        $this->redirect('list');
    }

    /**
     * Redirect to a specific action
     */
    private function redirect($action, $params = [])
    {
        $queryString = http_build_query(array_merge(['controller' => 'product', 'action' => $action], $params));
        header("Location: index.php?" . $queryString);
        exit;
    }

     public function computeStockStatus($quantity){
         if($quantity>50){
             return 'in_stock';
         } elseif($quantity<=0){
             return 'out_of_stock';
         } else {
             return 'low_stock';
         }
     }

    /**
     * Handle multiple image uploads and return relative URLs.
     */
    private function handleUploads(): array
    {
        if (empty($_FILES['images']) || !isset($_FILES['images']['name'])) {
            return [];
        }

        // Get product name from POST data
        $productName = trim($_POST['product_name'] ?? '');
        if (empty($productName)) {
            // Fallback to generic name if product name is not available
            $productName = 'product';
        }

        // Sanitize product name for filename (remove special characters, convert spaces to underscores)
        $sanitizedProductName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $productName);
        $sanitizedProductName = preg_replace('/_+/', '_', $sanitizedProductName); // Replace multiple underscores with single
        $sanitizedProductName = trim($sanitizedProductName, '_'); // Remove leading/trailing underscores
        $sanitizedProductName = strtolower($sanitizedProductName);

        // Get current date in ddmmyyyy format
        $dateFormatted = date('dmY');

        $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'product' . DIRECTORY_SEPARATOR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp','heic'];
        $urls = [];
        $names = $_FILES['images']['name'];
        $tmpNames = $_FILES['images']['tmp_name'];
        $errors = $_FILES['images']['error'];

        $counter = 1;
        $totalUploads = count(array_filter($names));
        $timestamp = date('Ymd_His');

        foreach ($names as $idx => $originalName) {
            if (!isset($errors[$idx]) || $errors[$idx] !== UPLOAD_ERR_OK) {
                continue;
            }

            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }

            // Create unique filename: productname_yyyymmdd_hhmmss_random[_counter].ext
            try {
                $rand = bin2hex(random_bytes(3));
            } catch (Throwable $e) {
                $rand = bin2hex(random_bytes(2)) ?: bin2hex(random_bytes(1));
            }
            $fileName = $sanitizedProductName . '_' . $timestamp . '_' . $rand;
            if ($totalUploads > 1) {
                $fileName .= '_' . $counter;
            }
            $fileName .= '.' . $ext;

            $destPath = $uploadDir . $fileName;

            if (move_uploaded_file($tmpNames[$idx], $destPath)) {
                // Store as web-accessible relative path
                $urls[] = 'images/product/' . $fileName;
                $counter++;
            }
        }

        return $urls;
    }

    /**
     * Generate SKU from brand (first 3 letters), product (first 3 letters) and 3 random digits.
     * Example: "NES-MIL-014"
     */
    private function generateSku(string $brandName, string $productName): string
    {
        $brandPart = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $brandName), 0, 3));
        $productPart = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $productName), 0, 3));

        // Pad with X if shorter than 3 chars
        $brandPart = str_pad($brandPart, 3, 'X');
        $productPart = str_pad($productPart, 3, 'X');

        $randomDigits = str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);

        return $brandPart . '-' . $productPart . '-' . $randomDigits;
    }
}


