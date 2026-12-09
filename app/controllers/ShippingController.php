<?php
require_once __DIR__ . '/../models/ShippingAddressModel.php';

class ShippingController
{
    private $shippingModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->shippingModel = new ShippingAddressModel();
    }

    public function handleRequest()
    {
        if (!isset($_SESSION['member_id'])) {
            // header('Location: index.php?controller=auth&action=login');
            exit;
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? 'list';

        switch ($action) {
            case 'create':
                $this->create();
                break;
            case 'update':
                $this->update();
                break;
            case 'delete':
                $this->delete();
                break;
            case 'set-default':
                $this->setDefault();
                break;
            case 'get_checkout_addresses':
                $this->getCheckoutAddresses();
                break;
            default:
                $this->getAddresses();
        }
    }

    private function create()
    {
        try {
            $countryCode = $_POST['country_code'] ?? '+60';
            $phoneNumber = $countryCode . ($_POST['phone_number'] ?? '');

            $data = [
                'member_id' => $_SESSION['member_id'],
                'recipient_name' => $_POST['recipient_name'] ?? '',
                'phone_number' => $phoneNumber,
                'address_line_1' => $_POST['address_line_1'] ?? '',
                'address_line_2' => $_POST['address_line_2'] ?? '',
                'city' => $_POST['city'] ?? '',
                'state' => $_POST['state'] ?? '',
                'postal_code' => $_POST['postal_code'] ?? '',
                'country' => $_POST['country'] ?? 'Malaysia',
                'is_default' => isset($_POST['is_default']) ? 1 : 0
            ];

            if (
                empty($data['recipient_name']) || empty($data['phone_number']) ||
                empty($data['address_line_1']) || empty($data['city']) ||
                empty($data['state']) || empty($data['postal_code'])
            ) {
                throw new Exception('All required fields must be filled');
            }

            $this->shippingModel->create($data);
            $_SESSION['successMessage'] = 'Address added successfully!';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
            if (!empty($_POST['isCheckout'])) {
                echo json_encode([
                    'success' => false,
                    'message' => $_SESSION['errorMessage']
                ]);
                unset($_POST['isCheckout']);
                return;
            }
        }

        if (!empty($_POST['isCheckout'])) {
            echo json_encode([
                'success' => true,
                'message' => $_SESSION['successMessage']
            ]);
            unset($_POST['isCheckout']);
        } else {
            header('Location: index.php?controller=profile&action=view&tab=shipping');
            exit;
        }

        return;
    }

    private function update()
    {
        try {
            $addressId = $_POST['address_id'] ?? '';
            $countryCode = $_POST['country_code'] ?? '+60';
            $phoneNumber = $countryCode . ($_POST['phone_number'] ?? '');

            $data = [
                'recipient_name' => $_POST['recipient_name'] ?? '',
                'phone_number' => $phoneNumber,
                'address_line_1' => $_POST['address_line_1'] ?? '',
                'address_line_2' => $_POST['address_line_2'] ?? '',
                'city' => $_POST['city'] ?? '',
                'state' => $_POST['state'] ?? '',
                'postal_code' => $_POST['postal_code'] ?? '',
                'country' => $_POST['country'] ?? 'Malaysia',
                'is_default' => isset($_POST['is_default']) ? 1 : 0
            ];

            if (empty($addressId)) {
                throw new Exception('Address ID is required');
            }

            $this->shippingModel->update($addressId, $_SESSION['member_id'], $data);
            $_SESSION['successMessage'] = 'Address updated successfully!';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        header('Location: index.php?controller=profile&action=view&tab=shipping');
        exit;
    }

    private function delete()
    {
        try {
            $addressId = $_POST['address_id'] ?? $_GET['id'] ?? '';

            if (empty($addressId)) {
                throw new Exception('Address ID is required');
            }

            $this->shippingModel->delete($addressId, $_SESSION['member_id']);
            $_SESSION['successMessage'] = 'Address deleted successfully!';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        header('Location: index.php?controller=profile&action=view&tab=shipping');
        exit;
    }

    private function setDefault()
    {
        try {
            $addressId = $_POST['address_id'] ?? '';

            if (empty($addressId)) {
                throw new Exception('Address ID is required');
            }

            $this->shippingModel->setDefault($addressId, $_SESSION['member_id']);
            $_SESSION['successMessage'] = 'Default address updated!';
        } catch (Exception $e) {
            $_SESSION['errorMessage'] = $e->getMessage();
        }

        header('Location: index.php?controller=profile&action=view&tab=shipping');
        exit;
    }

    public function getAddresses()
    {
        $addresses = $this->shippingModel->getByMemberId($_SESSION['member_id']);
        return $addresses;
    }

    public function getCheckoutAddresses()
    {
        $addresses = $this->shippingModel->getByMemberId($_SESSION['member_id']);
        echo json_encode([
            'success' => true,
            'addresses' => $addresses
        ]);
        return;
    }
}
