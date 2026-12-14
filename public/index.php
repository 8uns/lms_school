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

// Header keamanan dasar
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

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
