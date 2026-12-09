<?php
require_once __DIR__ . '/Model.php';

class MemberModel extends Model {

    /**
     * Create new member
     */
    public function create($data) {
        $sql = "INSERT INTO member (name, email, password, phone_number, date_of_birth, gender, profile_picture) 
                VALUES (:name, :email, :password, :phone_number, :date_of_birth, :gender, :profile_picture)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':name' => $data['name'],
            ':email' => $data['email'],
            ':password' => $data['password'] ? password_hash($data['password'], PASSWORD_DEFAULT) : null,
            ':phone_number' => $data['phone_number'],
            ':date_of_birth' => $data['date_of_birth'] ?? null,
            ':gender' => $data['gender'] ?? null,
            ':profile_picture' => $data['profile_picture'] ?? null
        ]);
        
        return $this->conn->lastInsertId();
    }

    /**
     * Find member by email
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM member WHERE email = :email AND trash = FALSE";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Find member by phone number
     */
    public function findByPhone($phoneNumber) {
        $sql = "SELECT * FROM member WHERE phone_number = :phone_number AND trash = FALSE";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':phone_number' => $phoneNumber]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Verify password
     */
    public function verifyPassword($password, $hashedPassword) {
        return password_verify($password, $hashedPassword);
    }

    /**
     * Update email verification status
     */
    public function verifyEmail($memberId) {
        try {
            $sql = "UPDATE member SET email_verified = TRUE WHERE member_id = :id";
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute([':id' => $memberId]);

            return $result;
        } catch (PDOException $e) {
            error_log("Error verifying email: " . $e->getMessage());
            throw new Exception("Failed to verify email");
        }
    }

    /**
     * Update member profile
     */
    public function updateProfile($memberId, $data) {
        $setParts = [];
        $params = [':id' => $memberId];
        
        foreach (['name', 'email', 'phone_number', 'date_of_birth', 'gender', 'profile_picture', 'email_verified'] as $field) {
            if (isset($data[$field])) {
                $setParts[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        $sql = "UPDATE member SET " . implode(', ', $setParts) . " WHERE member_id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Find member by ID
     */
    public function findById($memberId) {
        $sql = "SELECT * FROM member WHERE member_id = :id AND trash = FALSE";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $memberId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update password
     */
    public function updatePassword($memberId, $newPassword) {
        $sql = "UPDATE member SET password = :password WHERE member_id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id' => $memberId,
            ':password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    /**
     * Validate minimum age (18-100 years)
     */
    public function validateAge($dateOfBirth, $minAge = 18, $maxAge = 100) {
        if (empty($dateOfBirth)) {
            return true; // Allow null/empty dates
        }
    
        $dob = new DateTime($dateOfBirth);
        $today = new DateTime();
        
        // Reject future dates (date of birth cannot be in the future)
        if ($dob > $today) {
            return false;
        }
        
        $age = $today->diff($dob)->y;
        
        return $age >= $minAge && $age <= $maxAge;
    }

    /**
     * Build WHERE clause and params from filters
     */
    private function buildFilterQuery($filters = []) {
        $params = [];
        
        // Handle trash filter - by default only show active members
        if (!empty($filters['include_trash'])) {
            $where = "1=1"; // Show all (active and inactive)
        } else {
            $where = "trash = FALSE"; // Only show active
        }
        
        // Filter by account status (active/inactive)
        if (!empty($filters['account_status'])) {
            if ($filters['account_status'] === 'active') {
                $where .= " AND trash = FALSE";
            } elseif ($filters['account_status'] === 'deactivated') {
                $where .= " AND trash = TRUE";
            }
        }
        
        // Filter by email verification status
        if (!empty($filters['email_status'])) {
            if ($filters['email_status'] === 'verified') {
                $where .= " AND email_verified = TRUE";
            } elseif ($filters['email_status'] === 'pending') {
                $where .= " AND (email_verified = FALSE OR email_verified IS NULL)";
            }
        }

        if (!empty($filters['name'])) {
            $where .= " AND name LIKE :name";
            $params[':name'] = "%" . $filters['name'] . "%";
        }
        if (!empty($filters['email'])) {
            $where .= " AND email LIKE :email";
            $params[':email'] = "%" . $filters['email'] . "%";
        }
        if (!empty($filters['phone_number'])) {
            $where .= " AND phone_number LIKE :phone_number";
            $params[':phone_number'] = "%" . $filters['phone_number'] . "%";
        }
        if (!empty($filters['date_start'])) {
            $where .= " AND created_at >= :date_start";
            $params[':date_start'] = $filters['date_start'] . " 00:00:00";
        }
        if (!empty($filters['date_end'])) {
            $where .= " AND created_at <= :date_end";
            $params[':date_end'] = $filters['date_end'] . " 23:59:59";
        }

        return [$where, $params];
    }

    /**
     * Find all members with pagination
     */
    public function findAll($filters = [], $page = null, $perPage = 10) {
        [$where, $params] = $this->buildFilterQuery($filters);
        
        $sql = "SELECT * FROM member WHERE $where ORDER BY created_at DESC";
        
        if ($page !== null) {
            $offset = ($page - 1) * $perPage;
            $sql .= " LIMIT $perPage OFFSET $offset";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count total members matching filters
     */
    public function countAll($filters = []) {
        [$where, $params] = $this->buildFilterQuery($filters);
        
        $sql = "SELECT COUNT(*) FROM member WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Soft delete a member (set trash = TRUE)
     */
    public function softDelete($memberId) {
        $sql = "UPDATE member SET trash = TRUE WHERE member_id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $memberId]);
    }

    /**
     * Restore a member (set trash = FALSE)
     */
    public function restore($memberId) {
        $sql = "UPDATE member SET trash = FALSE WHERE member_id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $memberId]);
    }
}
?>
