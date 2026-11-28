<?php

require_once __DIR__ . '/config.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

foreach (['userID', 'userEmail', 'userVeznev', 'userKernev', 'userFelhnev'] as $legacyCookie) {
    setcookie($legacyCookie, '', time() - 3600, '/');
}

app_redirect('index.php');
