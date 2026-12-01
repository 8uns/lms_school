<?php


namespace App\Models;

use App\Core\Database;
use Exception;

class UserModel
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // get data
    public function findByUsername(string $username)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? AND is_deleted = FALSE");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ? AND is_deleted = FALSE");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function getUserAdmin()
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE is_deleted = FALSE AND role IN('SuperAdmin', 'Admin')");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function getGuru()
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE is_deleted = FALSE AND role = 'Guru' ORDER BY full_name");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function getSiswa()
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE is_deleted = FALSE AND role = 'Siswa'");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // get count data user by role
    public function countUsersByRole(string $role): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM users WHERE role = ? AND is_deleted = FALSE");
        $stmt->execute([$role]);
        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    // create data
    public function create(array $data)
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
            return $stmt->execute([
                $data['username'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['full_name'],
                $data['role']
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    public function createGuru(array $data)
    {
        $data['role'] = 'Guru';
        return $this->create($data);
    }

    public function createSiswa(array $data)
    {
        $data['role'] = 'Siswa';
        return $this->create($data);
    }

    public function createSiswaFromImport(array $data): bool
    {
        try {
            // Tambahkan is_deleted false secara eksplisit jika perlu, 
            // tapi default DB sudah FALSE
            $sql = "INSERT INTO users (username, password, full_name, role) 
                VALUES (:username, :password, :full_name, :role)";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':username'  => $data['username'],
                ':password'  => password_hash($data['password'], PASSWORD_DEFAULT),
                ':full_name' => $data['full_name'],
                ':role'      => $data['role']
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    // update data
    public function update(int $id, array $data)
    {
        try {
            $stmt = $this->db->prepare("UPDATE users SET username = ?, full_name = ?, role = ? WHERE id = ?");
            return $stmt->execute([
                $data['username'],
                $data['full_name'],
                $data['role'],
                $id
            ]);
        } catch (Exception $e) {
            return false;
        }
    }
    public function updateGuru(int $id, array $data)
    {
        $data['role'] = 'Guru';
        return $this->update($id, $data);
    }
    public function updateSiswa(int $id, array $data)
    {
        $data['role'] = 'Siswa';
        return $this->update($id, $data);
    }

    public function updatePass(int $id, array $data)
    {
        try {
            $sql = "UPDATE users SET password = ?";
            $params = [
                password_hash($data['password'], PASSWORD_DEFAULT),
            ];

            // Opsional: reset flag must_reset_password
            if (array_key_exists('must_reset_password', $data)) {
                $sql .= ", must_reset_password = ?";
                $params[] = $data['must_reset_password'];
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (Exception $e) {
            return false;
        }
    }

    public function resetPasswordToDefault(int $id)
    {
        try {
            $user = $this->getById($id);
            if (!$user) return false;
            $stmt = $this->db->prepare("UPDATE users SET password = ?, must_reset_password = TRUE WHERE id = ?");
            return $stmt->execute([
                password_hash($user['username'], PASSWORD_DEFAULT),
                $id
            ]);
        } catch (Exception $e) {
            return false;
        }
    }


    // delete data
    public function delete(int $id)
    {
        try {
            $stmt = $this->db->prepare("UPDATE users SET is_deleted = TRUE WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            return false;
        }
    }
}
