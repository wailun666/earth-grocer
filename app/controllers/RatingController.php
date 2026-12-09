<?php
require_once __DIR__ . '/../models/RatingModel.php';

class RatingController
{
    private $ratingModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->ratingModel = new RatingModel();
    }

    public function handleRequest()
    {
        $action = $_REQUEST['action'] ?? 'rating_list';

        switch ($action) {
            // Back End Rating Management
            case 'rating_list':
                $this->listRatings(); 
                break;
            case 'rating_update': 
              $this->manageRating();
              break;

            // Front End Rating 
            case 'submit_rating':
                $this->submitRating();
                break;
            case 'get_user_rating': 
                $this->getUserRatingJson(); 
                break;
                
            default:
                $this->listRatings();
                break;
        }
    }

    //back end portal
    private function listRatings()
    {
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        require_once __DIR__ . '/../helpers/HtmlHelper.php';

        $filters = [
            'product_name' => $_GET['product_name'] ?? '',
            'rating_score' => $_GET['rating_score'] ?? '',
            'review_text'  => $_GET['review_text'] ?? '',
            'reply_status' => $_GET['reply_status'] ?? '' 
        ];
        [$ratings, $currentPage, $totalPages] = paginate($this->ratingModel, $filters);
        $ratings = json_decode(json_encode($ratings), true);
        require __DIR__ . '/../views/cms/rating_list.php';
    }

    private function manageRating() {
        
        if (!isset($_SESSION['admin'])) {
            header('Location: index.php?controller=auth&action=cms_login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['rating_id'];
            $adminReply = trim($_POST['admin_reply']);
            $data = [
                'admin_reply' => $adminReply
            ];
        
            if ($this->ratingModel->updateRatingDetails($id, $data)) {
                $_SESSION['successMessage'] = "Reply saved successfully.";
                header("Location: index.php?controller=rating&action=rating_list");
            } else {
                $_SESSION['errorMessage'] = "Failed to update rating.";
                header("Location: index.php?controller=rating&action=rating_update&id=$id");
            }

            header("Location: index.php?controller=rating&action=rating_list");
            exit;
        }

        $id = $_GET['id'] ?? null;
        if (!$id) {
            $_SESSION['errorMessage'] = "Invalid ID.";
            header("Location: index.php?controller=rating&action=rating_list");
            exit;
        }

        $rating = $this->ratingModel->getRatingById($id);
        require __DIR__ . '/../views/cms/rating_update.php';
    }
    
    private function submitRating()
    {
        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $orderItemId = $_POST['order_item_id'] ?? null;
                $ratingScore = isset($_POST['rating_score']) ? (int)$_POST['rating_score'] : 0;

                if (!$orderItemId) throw new Exception("Invalid order item.");
                if ($ratingScore < 1 || $ratingScore > 5) throw new Exception("Please select a valid star rating.");

                $existing = $this->ratingModel->getRatingByOrderItem($orderItemId);

                if ($existing && (int)$existing->is_modified === 1) {
                    throw new Exception("This review has already been modified and is now locked.");
                }

                $data = [
                    'order_item_id' => $orderItemId,
                    'order_id'      => $_POST['order_id'],
                    'product_id'    => $_POST['product_id'],
                    'rating_score'  => $ratingScore,
                    'review_text'   => trim($_POST['review_text'] ?? ''),
                    'is_anonymous'  => isset($_POST['is_anonymous']) ? 1 : 0,
                    'is_modified'   => $existing ? 1 : 0 
                ];

                if ($existing) {
                    $result = $this->ratingModel->updateCustomerRating($data);
                    $msg = "Review updated successfully! It is now locked.";
                } else {
                    $result = $this->ratingModel->addRating($data);
                    $msg = "Review submitted successfully!";
                }

                if ($result) {
                    $_SESSION['successMessage'] = $msg;
                    echo json_encode(['success' => true]);
                } else {
                    throw new Exception("We couldn't save your rating. Please try again.");
                }

            } catch (Exception $e) {
                $_SESSION['errorMessage'] = $e->getMessage();
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }
    }

    public function getUserRatingJson() {

        if (!isset($_SESSION['member_id'])) {
            header('Location: index.php?controller=auth&action=login');
            return;
        }
        
        $itemId = $_GET['order_item_id'] ?? null;

        if ($itemId) {
            $rating = $this->ratingModel->getRatingByOrderItem($itemId);
            if ($rating) {
                echo json_encode([
                'success' => true, 
                'data' => [
                    'rating_id' => $rating->rating_id,
                    'stars'     => $rating->rating_score,
                    'comment'   => $rating->review_text,
                    'is_anonymous' => $rating->is_anonymous,
                    'anon'    => (int)$rating->is_anonymous
                ]
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Not found']);
            }
        }
        exit;
    }

}