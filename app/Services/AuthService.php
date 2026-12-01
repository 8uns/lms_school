<?php

namespace App\Services;

use App\Models\UserModel;
use App\Core\Session;

class AuthService
{
    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function login(string $username, string $password): bool
    {
        $user = $this->userModel->findByUsername($username);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            Session::set('user_id', $user['id']);
            Session::set('username', $user['username']);
            Session::set('role', $user['role']);
            Session::set('full_name', $user['full_name']);
            return true;
        }

        return false;
    }

    public function getUserById(int $id): ?array
    {
        return $this->userModel->getById($id);
    }

    /**
     * Validasi password sesuai aturan:
     * - Minimal 6 karakter
     * - Harus mengandung huruf besar (A-Z)
     * - Harus mengandung angka (0-9)
     * - Harus mengandung simbol
     */
    public function validatePassword(string $password, string $confirm): array
    {
        $errors = [];

        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password harus mengandung huruf besar (A-Z)';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password harus mengandung angka (0-9)';
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            $errors[] = 'Password harus mengandung simbol';
        }

        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }

        return $errors;
    }

    /**
     * Proses reset password.
     * Menggunakan method updatePass() dari UserModel.
     */
    public function resetPassword(int $userId, string $password, string $confirm): array
    {
        $errors = $this->validatePassword($password, $confirm);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Update password menggunakan method updatePass() dari UserModel
        // dan melakukan reset flag must_reset_password = 0
        $result = $this->userModel->updatePass($userId, [
            'password' => $password,
            'must_reset_password' => 0
        ]);

        if ($result) {
            return ['success' => true, 'errors' => []];
        }

        return ['success' => false, 'errors' => ['Gagal menyimpan password. Silakan coba lagi.']];
    }

    public function logout()
    {
        Session::destroy();
    }
}