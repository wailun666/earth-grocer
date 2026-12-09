<?php
class Database {
    // Connection settings are read from environment variables when deployed
    // (DB_HOST, DB_NAME, DB_USER, DB_PASS); the defaults below match the
    // local dev setup (XAMPP/WAMP: root with no password) so the app keeps
    // working out of the box locally.
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $ssl_ca;
    private static $instance = null;
    public $conn;

    // Private constructor to prevent direct instantiation
    private function __construct() {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->db_name = getenv('DB_NAME') ?: 'earthgrocer';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASS') ?: '';
        $this->ssl_ca = getenv('DB_SSL_CA') ?: '';
        $this->connect();
    }

    // Get singleton instance
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Prevent cloning
    private function __clone() {}

    // Prevent unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }

    public function connect() {
        if ($this->conn === null) {
            try {
                $options = [];
                // When DB_SSL_CA is set (e.g. TiDB Cloud, which requires
                // TLS), connect over SSL and verify the server certificate.
                if ($this->ssl_ca !== '') {
                    $options = [
                        PDO::MYSQL_ATTR_SSL_CA => $this->ssl_ca,
                        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
                    ];
                }
                $this->conn = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                    $this->username,
                    $this->password,
                    $options
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
                $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            } catch(PDOException $e) {
                error_log("Connection error: " . $e->getMessage());
                throw new Exception("Database connection failed");
            }
        }
        return $this->conn;
    }

    // Get connection directly
    public function getConnection() {
        return $this->conn;
    }
}
?>
