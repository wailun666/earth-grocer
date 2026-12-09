<?php
require_once __DIR__ . '/../config/db.php';

class Model {
    protected $db;
    protected $conn;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->conn = $this->db->getConnection();
    }

    public function getConnection() {
        return $this->conn;
    }
}
?>

