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
    private const MAX_IP_ATTEMPTS = 25;
    private const LOCKOUT_SECONDS = 300; // 5 menit
    private const MAX_USERNAME_LENGTH = 50;
    private const MAX_PASSWORD_LENGTH = 128;
    // Hash bcrypt dummy untuk menjaga waktu verifikasi seragam saat username tidak ditemukan (cegah timing enumeration)
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private UserModel $userModel;
    private AccessLogModel $accessLogModel;
    private string $rateLimitDir;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->accessLogModel = new AccessLogModel();
        $this->rateLimitDir = dirname(__DIR__, 2) . '/storage/cache/login_attempts';
    }

    private function resolveClientIp(): string
    {
        $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $trustedProxies = ['127.0.0.1', '::1'];
        $envProxies = trim((string) ($_ENV['TRUSTED_PROXIES'] ?? ''));
        if ($envProxies !== '') {
            foreach (explode(',', $envProxies) as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $trustedProxies[] = $p;
                }
            }
        }

        if (in_array($remoteAddr, $trustedProxies, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $forwarded = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $candidate = trim($forwarded[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }

        return $remoteAddr;
    }

    private function rateLimitFile(string $username): string
    {
        $ip = $this->resolveClientIp();
        $key = hash('sha256', 'user|' . $ip . '|' . strtolower(trim($username)));
        return $this->rateLimitDir . '/' . $key . '.json';
    }

    private function ipRateLimitFile(): string
    {
        $ip = $this->resolveClientIp();
        $key = hash('sha256', 'ip|' . $ip);
        return $this->rateLimitDir . '/' . $key . '.json';
    }

    private function isFileLocked(string $file): bool
    {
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

        $firstAttempt = (int) ($data['first_attempt'] ?? 0);
        if ($now - $firstAttempt > self::LOCKOUT_SECONDS) {
            @unlink($file);
            return false;
        }

        return false;
    }

    private function incrementRateLimitFile(string $file, int $maxAttempts): void
    {
        if (!is_dir($this->rateLimitDir)) {
            @mkdir($this->rateLimitDir, 0750, true);
        }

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
        if ($data['count'] >= $maxAttempts) {
            $data['locked_until'] = $now + self::LOCKOUT_SECONDS;
        }

        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    public function isRateLimited(string $username): bool
    {
        return $this->isFileLocked($this->rateLimitFile($username))
            || $this->isFileLocked($this->ipRateLimitFile());
    }

    private function recordFailedAttempt(string $username): void
    {
        $this->incrementRateLimitFile($this->rateLimitFile($username), self::MAX_LOGIN_ATTEMPTS);
        $this->incrementRateLimitFile($this->ipRateLimitFile(), self::MAX_IP_ATTEMPTS);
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

        // Batasi panjang input untuk mencegah DoS pada proses hashing bcrypt
        if (mb_strlen($username, 'UTF-8') > self::MAX_USERNAME_LENGTH || strlen($password) > self::MAX_PASSWORD_LENGTH) {
            return ['success' => false, 'message' => 'Username atau Password salah!'];
        }

        if ($this->isRateLimited($username)) {
            return [
                'success' => false,
                'message' => 'Terlalu banyak percobaan login gagal. Silakan tunggu 5 menit sebelum mencoba lagi.',
            ];
        }

        $user = $this->userModel->findByUsername($username);
        $hashToVerify = ($user && !empty($user['password'])) ? (string) $user['password'] : self::DUMMY_BCRYPT_HASH;
        $passwordOk = password_verify($password, $hashToVerify);

        if ($user && $passwordOk) {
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

        if (strlen($password) > self::MAX_PASSWORD_LENGTH) {
            $errors[] = 'Password maksimal ' . self::MAX_PASSWORD_LENGTH . ' karakter';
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

    /**
     * Penggantian password mandiri oleh pengguna aktif dengan verifikasi password lama.
     *
     * @return array{success: bool, errors: string[]}
     */
    public function changeOwnPassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        if ($userId <= 0) {
            return ['success' => false, 'errors' => ['Sesi pengguna tidak valid.']];
        }
        if ($currentPassword === '' || strlen($currentPassword) > self::MAX_PASSWORD_LENGTH) {
            return ['success' => false, 'errors' => ['Password saat ini wajib diisi.']];
        }

        $storedHash = $this->userModel->getPasswordHashById($userId);
        if ($storedHash === null || !password_verify($currentPassword, $storedHash)) {
            $this->accessLogModel->record($userId, 'Gagal mengganti password profil (password lama salah)');
            return ['success' => false, 'errors' => ['Password saat ini tidak sesuai.']];
        }

        if ($currentPassword === $newPassword) {
            return ['success' => false, 'errors' => ['Password baru tidak boleh sama dengan password saat ini.']];
        }

        $errors = $this->validatePassword($newPassword, $confirmPassword);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $ok = $this->userModel->updatePass($userId, [
            'password' => $newPassword,
            'must_reset_password' => 0,
        ]);

        if ($ok) {
            Session::regenerate();
            $this->accessLogModel->record($userId, 'Mengganti password akun sendiri melalui Edit Profil');
            return ['success' => true, 'errors' => []];
        }

        return ['success' => false, 'errors' => ['Gagal memperbarui password. Silakan coba lagi.']];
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
