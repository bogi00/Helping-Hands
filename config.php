<?php

if (session_status() === PHP_SESSION_NONE) {
    $isSecureRequest = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecureRequest,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = getenv('HH_DB_HOST') ?: 'localhost';
$username = getenv('HH_DB_USER') ?: 'root';
$password = getenv('HH_DB_PASS') ?: '';
$database = getenv('HH_DB_NAME') ?: 'team05';
$port = (int)(getenv('HH_DB_PORT') ?: 3306);

try {
    $conn = new mysqli($servername, $username, $password, $database, $port);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    exit('Sikertelen adatbazis-kapcsolat.');
}

const REPORT_AUTO_BLOCK_THRESHOLD = 3;

function app_redirect(string $location): void
{
    header('Location: ' . $location);
    exit();
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function current_user_id(): ?int
{
    if (!isset($_SESSION['id'])) {
        return null;
    }

    $userId = filter_var($_SESSION['id'], FILTER_VALIDATE_INT);

    return $userId !== false && $userId > 0 ? $userId : null;
}

function is_logged_in(): bool
{
    return current_user_id() !== null;
}

function require_login(): int
{
    $userId = current_user_id();

    if ($userId === null) {
        app_redirect('reg_log.php');
    }

    return $userId;
}

function is_admin_logged_in(): bool
{
    return isset($_SESSION['admin']) && filter_var($_SESSION['admin'], FILTER_VALIDATE_INT) !== false;
}

function require_admin_login(): int
{
    if (!is_admin_logged_in()) {
        app_redirect('adminLog.php');
    }

    return (int)$_SESSION['admin'];
}

function render_js_alert(string $message): void
{
    echo '<script>alert(' . json_encode($message, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ');</script>';
}
