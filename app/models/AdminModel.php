<?php
require_once __DIR__ . '/Model.php'; 

class AdminModel extends Model
{
    protected $table = 'admin'; 

    public function __construct()
    {
        parent::__construct(); 

    }
    private function buildQuery($filters) {
        $where = "1=1"; 
        $params = [];
        if (!empty($filters['username'])) {
            $where .= " AND username LIKE :username";
            $params[':username'] = '%' . $filters['username'] . '%';
        }
        if (!empty($filters['name'])) {
            $where .= " AND name LIKE :name";
            $params[':name'] = '%' . $filters['name'] . '%';
        }
        if (!empty($filters['email'])) {
            $where .= " AND email LIKE :email";
            $params[':email'] = '%' . $filters['email'] . '%';
        }
        if (!empty($filters['role'])) {
            $where .= " AND role = :role";
            $params[':role'] = $filters['role'];
        }

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $where .= " AND trash = 0";
            } elseif ($filters['status'] === 'deactivated') {
                $where .= " AND trash = 1";
            }
        }

        return [$where, $params];
    }

    public function findAll($filters = [], $page = 1, $perPage = 10) {
        try {
            [$where, $params] = $this->buildQuery($filters);

            $sql = "SELECT admin_id, username, role, name, email, phone_number,trash, updated_at, created_at 
                    FROM {$this->table} 
                    WHERE $where 
                    ORDER BY trash ASC, created_at DESC 
                    LIMIT :limit OFFSET :offset";

            $offset = ($page - 1) * $perPage;

            $stmt = $this->conn->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', (int) $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_OBJ);

        } catch (PDOException $e) {
            error_log("AdminModel Error (findAll): " . $e->getMessage());
            return [];
        }
    }
    public function countAll($filters = []) {
        try {
            [$where, $params] = $this->buildQuery($filters);

            $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE $where";
            $stmt = $this->conn->prepare($sql);

            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            return (int) $stmt->fetchColumn();

        } catch (PDOException $e) {
            error_log("AdminModel Error (countAll): " . $e->getMessage());
            return 0;
        }
    }

    //done
    public function createAdmin(array $data)
    {
        try {
            $usernameExists = true;
            $usernameAttempt = $data['username'] ?? 'admin';
            $suffix = 0;
            
            while ($usernameExists) {
                $finalUsername = $usernameAttempt . ($suffix > 0 ? $suffix : '');
                
                $sql_check = "SELECT admin_id FROM {$this->table} WHERE username = :username LIMIT 1";
                $stmt_check = $this->conn->prepare($sql_check);
                $stmt_check->bindParam(':username', $finalUsername);
                $stmt_check->execute();
                
                if ($stmt_check->rowCount() == 0) {
                    $usernameExists = false;
                } else {
                    $suffix++;
                }
            }

            $sql = "INSERT INTO {$this->table} (
                name, email, password, role, gender, phone_number, username, is_default_password, created_at, updated_at
            ) VALUES (
                :name, :email, :password, :role, :gender, :phone, :username, :is_default_password, NOW(), NOW()
            )";
            $stmt = $this->conn->prepare($sql);
            
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':email', $data['email']);
            $stmt->bindValue(':password', $data['password']); 
            $stmt->bindValue(':role', $data['role']);
            $stmt->bindValue(':gender', $data['gender']);
            $stmt->bindValue(':phone', $data['phone_number']);
            $stmt->bindValue(':username', $finalUsername); 
            $stmt->bindValue(':is_default_password', $data['is_default_password'], PDO::PARAM_INT); // 绑定新字段
            
            return $stmt->execute();

        } catch (PDOException $e) {

            if ($e->getCode() == 23000) {
                 error_log("Admin creation failed: Duplicate Email or Username.");
            }
            error_log("AdminModel Error (createAdmin): " . $e->getMessage());
            return false;
        }
    }

    public function isEmailExists($email, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE email = :email";
        $params = [':email' => $email];

        if ($excludeId) {
            $sql .= " AND admin_id != :id"; 
            $params[':id'] = $excludeId;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
    public function isPhoneNumberExists($phone, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE phone_number = :phone";
        $params = [':phone' => $phone];

        if ($excludeId) {
            $sql .= " AND admin_id != :id";
            $params[':id'] = $excludeId;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
    
    public function updateAdminProfile($adminId, array $data)
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET name = :name, 
                        email = :email, 
                        role = :role,
                        gender = :gender, 
                        phone_number = :phone, 
                        updated_at = NOW()
                    WHERE admin_id = :id";
            
            $stmt = $this->conn->prepare($sql);
            
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':email', $data['email']);
            $stmt->bindValue(':role', $data['role']);
            $stmt->bindValue(':gender', $data['gender']);
            $stmt->bindValue(':phone', $data['phone_number']);
            $stmt->bindValue(':id', $adminId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {

            if ($e->getCode() == 23000) {
                error_log("Admin profile update failed: Duplicate email.");
            }
            error_log("AdminModel Error (updateAdminProfile): " . $e->getMessage());
            return false;
        }
    }

    public function updateAdminPassword($adminId, $hashedPassword, $updateFlags = [])
    {
        try {
            $sql = "UPDATE {$this->table} 
                    SET password = :password, updated_at = NOW()";
            
            if (isset($updateFlags['is_default_password'])) {
                $sql .= ", is_default_password = :is_default_password";
            }
            
            $sql .= " WHERE admin_id = :id";
            $stmt = $this->conn->prepare($sql);
            
            $stmt->bindValue(':password', $hashedPassword);
            $stmt->bindValue(':id', $adminId, PDO::PARAM_INT);
            
            if (isset($updateFlags['is_default_password'])) {
                $stmt->bindValue(':is_default_password', $updateFlags['is_default_password'], PDO::PARAM_INT);
            }
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("AdminModel Error (updateAdminPassword): " . $e->getMessage());
            return false;
        }
    }
    public function getAdminById($adminId)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE admin_id = :id LIMIT 1";
            
            $stmt = $this->conn->prepare(query: $sql);
            $stmt->bindParam(':id', $adminId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_OBJ); 
            
        } catch (PDOException $e) {
            error_log(message: "AdminModel Error (getAdminById): " . $e->getMessage());
            return null;
        }

    }
    public function getAdminByUsername($username)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE username = :username LIMIT 1";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':username', $username);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("AdminModel Error (getAdminByUsername): " . $e->getMessage());
            return false;
        }
    }

    public function updateStatus($adminId, $status) {
        try {
            $sql = "UPDATE {$this->table} SET trash = :status, updated_at = NOW() WHERE admin_id = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':status', $status, PDO::PARAM_INT);
            $stmt->bindValue(':id', $adminId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("AdminModel Error (updateStatus): " . $e->getMessage());
            return false;
        }
    }
}
