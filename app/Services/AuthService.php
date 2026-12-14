<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Models\AccessLogModel;
use App\Models\UserModel;
use Config\Auth as AuthConfig;

class AuthService
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300; // 5 menit

    private UserModel $userModel;
    private AccessLogModel $accessLogModel;
    private string $rateLimitDir;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->accessLogModel = new AccessLogModel();
        $this->rateLimitDir = dirname(__DIR__, 2) . '/storage/cache/login_attempts';
    }

    private function rateLimitFile(string $username): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $key = hash('sha256', $ip . '|' . strtolower(trim($username)));
        return $this->rateLimitDir . '/' . $key . '.json';
    }

    public function isRateLimited(string $username): bool
    {
        $file = $this->rateLimitFile($username);
        if (!is_file($file)) {
            return false;
        }

        $data = json_decode((string) @file_get_contents($file), true);
        if (!is_array($data)) {
            return false;
        }

        $now = time();
        $lockedUntil = (int) ($data['locked_until'] ?? 0);
        if ($lockedUntil > $now) {
            return true;
        }

        // Bersihkan jika sudah melewati jendela lockout
        $firstAttempt = (int) ($data['first_attempt'] ?? 0);
        if ($now - $firstAttempt > self::LOCKOUT_SECONDS) {
            @unlink($file);
            return false;
        }

        return false;
    }

    private function recordFailedAttempt(string $username): void
    {
        if (!is_dir($this->rateLimitDir)) {
            @mkdir($this->rateLimitDir, 0750, true);
        }

        $file = $this->rateLimitFile($username);
        $now = time();
        $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;

        if (!is_array($data) || ($now - (int) ($data['first_attempt'] ?? 0)) > self::LOCKOUT_SECONDS) {
            $data = [
                'count' => 0,
                'first_attempt' => $now,
                'locked_until' => 0,
            ];
        }

        $data['count'] = (int) $data['count'] + 1;
        if ($data['count'] >= self::MAX_LOGIN_ATTEMPTS) {
            $data['locked_until'] = $now + self::LOCKOUT_SECONDS;
        }

        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    private function clearFailedAttempts(string $username): void
    {
        $file = $this->rateLimitFile($username);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function login(string $username, string $password): array
    {
        $username = trim($username);

        if ($username === '' || $password === '') {
            return ['success' => false, 'message' => 'Username dan password wajib diisi.'];
        }

        if ($this->isRateLimited($username)) {
            return [
                'success' => false,
                'message' => 'Terlalu banyak percobaan login gagal. Silakan tunggu 5 menit sebelum mencoba lagi.',
            ];
        }

        $user = $this->userModel->findByUsername($username);

        if ($user && password_verify($password, (string) $user['password'])) {
            $this->clearFailedAttempts($username);

            // Mulai sesi terlebih dahulu lalu regenerasi ID sesi untuk mencegah Session Fixation
            Session::regenerate();
            Session::set('user_id', (int) $user['id']);
            Session::set('username', (string) $user['username']);
            Session::set('role', (string) $user['role']);
            Session::set('full_name', (string) $user['full_name']);
            Session::set('must_reset_password', (int) $user['must_reset_password']);

            $this->accessLogModel->record((int) $user['id'], 'Login berhasil');

            return ['success' => true, 'message' => ''];
        }

        $this->recordFailedAttempt($username);
        $this->accessLogModel->record(
            $user ? (int) $user['id'] : null,
            'Percobaan login gagal untuk username: ' . $username
        );

        return ['success' => false, 'message' => 'Username atau Password salah!'];
    }

    public function getUserById(int $id): ?array
    {
        $user = $this->userModel->getById($id);
        return is_array($user) ? $user : null;
    }

    /**
     * Validasi password:
     * - Minimal panjang sesuai Config\Auth (default 6 karakter)
     * - Huruf besar (A-Z), angka (0-9), dan simbol
     */
    public function validatePassword(string $password, string $confirm): array
    {
        $minLength = (int) (AuthConfig::get()['password_min_length'] ?? 6);
        $errors = [];

        if (strlen($password) < $minLength) {
            $errors[] = "Password minimal {$minLength} karakter";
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

    public function resetPassword(int $userId, string $password, string $confirm): array
    {
        $errors = $this->validatePassword($password, $confirm);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $result = $this->userModel->updatePass($userId, [
            'password' => $password,
            'must_reset_password' => 0,
        ]);

        if ($result) {
            Session::set('must_reset_password', 0);
            $this->accessLogModel->record($userId, 'Mengganti password (wajib reset)');
            return ['success' => true, 'errors' => []];
        }

        return ['success' => false, 'errors' => ['Gagal menyimpan password. Silakan coba lagi.']];
    }

    public function logout(): void
    {
        $userId = Session::get('user_id');
        if ($userId) {
            $this->accessLogModel->record((int) $userId, 'Logout');
        }
        Session::destroy();
    }
}
