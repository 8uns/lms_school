<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class UserModel
{
    private const SAFE_COLUMNS = 'id, username, full_name, role, must_reset_password, is_deleted, created_at';
    private const ALLOWED_ROLES = ['SuperAdmin', 'Admin', 'Guru', 'Siswa'];

    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // Hanya dipakai untuk autentikasi login (mengambil hash password)
    public function findByUsername(string $username): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, password, full_name, role, must_reset_password, is_deleted, created_at
             FROM users
             WHERE username = ? AND is_deleted = 0
             LIMIT 1'
        );
        $stmt->execute([trim($username)]);
        return $stmt->fetch();
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::SAFE_COLUMNS . ' FROM users WHERE id = ? AND is_deleted = 0 LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Hanya dipakai untuk memverifikasi password saat ini ketika pengguna mengganti password sendiri.
     */
    public function getPasswordHashById(int $id): ?string
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT password FROM users WHERE id = ? AND is_deleted = 0 LIMIT 1');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    public function updateOwnFullName(int $id, string $fullName): bool
    {
        $clean = trim($fullName);
        if ($id <= 0 || mb_strlen($clean, 'UTF-8') < 2 || mb_strlen($clean, 'UTF-8') > 100) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('UPDATE users SET full_name = ? WHERE id = ? AND is_deleted = 0');
            $stmt->execute([$clean, $id]);
            return $stmt->rowCount() >= 0;
        } catch (\PDOException $e) {
            error_log('UserModel::updateOwnFullName gagal: ' . $e->getCode());
            return false;
        }
    }

    public function getUserAdmin(): array
    {
        $stmt = $this->db->prepare(
            "SELECT " . self::SAFE_COLUMNS . " FROM users WHERE is_deleted = 0 AND role IN ('SuperAdmin', 'Admin') ORDER BY id DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getGuru(int $limit = 500, int $offset = 0): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT " . self::SAFE_COLUMNS . " FROM users WHERE is_deleted = 0 AND role = 'Guru' ORDER BY full_name ASC LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getSiswa(int $limit = 500, int $offset = 0): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT " . self::SAFE_COLUMNS . " FROM users WHERE is_deleted = 0 AND role = 'Siswa' ORDER BY full_name ASC LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Menghitung jumlah user aktif berdasarkan daftar role terizinkan + pencarian opsional.
     *
     * @param string[] $roles
     */
    public function countByRolesFiltered(array $roles, string $search = ''): int
    {
        $validRoles = array_values(array_intersect($roles, self::ALLOWED_ROLES));
        if (empty($validRoles)) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($validRoles), '?'));
        $sql = "SELECT COUNT(*) FROM users WHERE is_deleted = 0 AND role IN ({$placeholders})";
        $params = $validRoles;

        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (full_name LIKE ? OR username LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil user aktif terpaginasi berdasarkan daftar role + pencarian opsional.
     *
     * @param string[] $roles
     */
    public function getPaginatedByRoles(
        array $roles,
        int $limit = 15,
        int $offset = 0,
        string $search = '',
        string $order = 'name_asc'
    ): array {
        $validRoles = array_values(array_intersect($roles, self::ALLOWED_ROLES));
        if (empty($validRoles)) {
            return [];
        }
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $orderSql = $order === 'id_desc' ? 'id DESC' : 'full_name ASC, id ASC';

        $placeholders = implode(',', array_fill(0, count($validRoles), '?'));
        $sql = 'SELECT ' . self::SAFE_COLUMNS . " FROM users WHERE is_deleted = 0 AND role IN ({$placeholders})";
        $params = $validRoles;

        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (full_name LIKE ? OR username LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY {$orderSql} LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p, \PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $limit, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countUsersByRole(string $role): int
    {
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) AS total FROM users WHERE role = ? AND is_deleted = 0');
        $stmt->execute([$role]);
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function countDeletedUsers(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM users WHERE is_deleted = 1');
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    public function create(array $data): bool
    {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $role = (string) ($data['role'] ?? '');

        if ($username === '' || $password === '' || $fullName === '' || !in_array($role, self::ALLOWED_ROLES, true)) {
            return false;
        }
        if (mb_strlen($username) > 50 || mb_strlen($fullName) > 100) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (username, password, full_name, role, must_reset_password) VALUES (?, ?, ?, ?, 1)'
            );
            return $stmt->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $fullName,
                $role,
            ]);
        } catch (\PDOException $e) {
            error_log('UserModel::create gagal: ' . $e->getCode());
            return false;
        }
    }

    public function createGuru(array $data): bool
    {
        $data['role'] = 'Guru';
        return $this->create($data);
    }

    public function createSiswa(array $data): bool
    {
        $data['role'] = 'Siswa';
        return $this->create($data);
    }

    public function createSiswaFromImport(array $data): bool
    {
        $data['role'] = 'Siswa';
        return $this->create($data);
    }

    /**
     * Memperbarui data akun dengan pembatasan role target (cegah IDOR lintas role).
     */
    public function updateByRole(int $id, array $data, array $allowedTargetRoles): bool
    {
        $username = trim((string) ($data['username'] ?? ''));
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $newRole = (string) ($data['role'] ?? '');

        if ($id <= 0 || $username === '' || $fullName === '' || !in_array($newRole, $allowedTargetRoles, true)) {
            return false;
        }
        if (mb_strlen($username) > 50 || mb_strlen($fullName) > 100) {
            return false;
        }

        $placeholders = implode(',', array_fill(0, count($allowedTargetRoles), '?'));
        try {
            $sql = "UPDATE users SET username = ?, full_name = ?, role = ?
                    WHERE id = ? AND is_deleted = 0 AND role IN ({$placeholders})";
            $stmt = $this->db->prepare($sql);
            $params = array_merge([$username, $fullName, $newRole, $id], array_values($allowedTargetRoles));
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('UserModel::updateByRole gagal: ' . $e->getCode());
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateByRole($id, $data, ['SuperAdmin', 'Admin']);
    }

    public function updateGuru(int $id, array $data): bool
    {
        $data['role'] = 'Guru';
        return $this->updateByRole($id, $data, ['Guru']);
    }

    public function updateSiswa(int $id, array $data): bool
    {
        $data['role'] = 'Siswa';
        return $this->updateByRole($id, $data, ['Siswa']);
    }

    public function updatePass(int $id, array $data, ?array $allowedTargetRoles = null): bool
    {
        $password = (string) ($data['password'] ?? '');
        if ($id <= 0 || $password === '') {
            return false;
        }

        try {
            $sql = 'UPDATE users SET password = ?';
            $params = [password_hash($password, PASSWORD_DEFAULT)];

            if (array_key_exists('must_reset_password', $data)) {
                $sql .= ', must_reset_password = ?';
                $params[] = (int) $data['must_reset_password'] ? 1 : 0;
            }

            $sql .= ' WHERE id = ? AND is_deleted = 0';
            $params[] = $id;

            if ($allowedTargetRoles !== null && count($allowedTargetRoles) > 0) {
                $placeholders = implode(',', array_fill(0, count($allowedTargetRoles), '?'));
                $sql .= " AND role IN ({$placeholders})";
                $params = array_merge($params, array_values($allowedTargetRoles));
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('UserModel::updatePass gagal: ' . $e->getCode());
            return false;
        }
    }

    public function resetPasswordToDefault(int $id, array $allowedTargetRoles = ['Guru', 'Siswa']): bool
    {
        if ($id <= 0 || empty($allowedTargetRoles)) {
            return false;
        }

        try {
            $user = $this->getById($id);
            if (!$user || !in_array($user['role'], $allowedTargetRoles, true)) {
                return false;
            }

            $placeholders = implode(',', array_fill(0, count($allowedTargetRoles), '?'));
            $stmt = $this->db->prepare(
                "UPDATE users SET password = ?, must_reset_password = 1
                 WHERE id = ? AND is_deleted = 0 AND role IN ({$placeholders})"
            );
            $params = array_merge(
                [password_hash((string) $user['username'], PASSWORD_DEFAULT), $id],
                array_values($allowedTargetRoles)
            );
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('UserModel::resetPasswordToDefault gagal: ' . $e->getCode());
            return false;
        }
    }

    public function deleteByRole(int $id, array $allowedTargetRoles): bool
    {
        if ($id <= 0 || empty($allowedTargetRoles)) {
            return false;
        }

        $placeholders = implode(',', array_fill(0, count($allowedTargetRoles), '?'));
        try {
            $stmt = $this->db->prepare(
                "UPDATE users SET is_deleted = 1
                 WHERE id = ? AND is_deleted = 0 AND role IN ({$placeholders})"
            );
            $params = array_merge([$id], array_values($allowedTargetRoles));
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            error_log('UserModel::deleteByRole gagal: ' . $e->getCode());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        return $this->deleteByRole($id, ['SuperAdmin', 'Admin']);
    }
}
