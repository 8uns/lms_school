<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jayapura');

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

$appEnv = $_ENV['APP_ENV'] ?? 'production';
$isProduction = ($appEnv === 'production');

// Pastikan direktori log tersedia
$logDir = __DIR__ . '/../storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}
$logFile = $logDir . '/app.log';

error_reporting(E_ALL);
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');
ini_set('error_log', $logFile);

// Header keamanan & pencegahan cache halaman sensitif (komputer lab bersama)
header_remove('X-Powered-By');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header(
    "Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
    . "style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data:; "
    . "font-src 'self' data:; "
    . "connect-src 'self'; "
    . "frame-ancestors 'self'; "
    . "base-uri 'self'; "
    . "form-action 'self'"
);

$isHttpsRequest = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
);
if ($isProduction && $isHttpsRequest) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Penanganan exception global agar detail internal tidak bocor di produksi
set_exception_handler(static function (\Throwable $e) use ($isProduction, $logFile): void {
    $entry = sprintf(
        "[%s] Uncaught %s: %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    );
    @error_log($entry, 3, $logFile);

    if (!headers_sent()) {
        http_response_code(500);
    }

    if ($isProduction) {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>500 - Kesalahan Server</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:3rem;color:#334155;">'
            . '<h1>500 - Terjadi Kesalahan Server</h1>'
            . '<p>Mohon maaf, terjadi kendala pada sistem. Silakan coba beberapa saat lagi atau hubungi administrator.</p>'
            . '</body></html>';
    } else {
        echo '<pre>' . htmlspecialchars($entry . $e->getTraceAsString(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    }
    exit;
});

require_once __DIR__ . '/../routes/web.php';
