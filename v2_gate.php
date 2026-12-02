<?php

// The new estimate system is the default. Choose the previous screens
// from the v2 banner, which opens this site with ?classic=1.

if (isset($_GET['classic']) && (string) $_GET['classic'] === '1') {
    setcookie('estimate_classic', '1', [
        'expires' => 0,
        'path' => '/estimate',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['estimate_classic'] = '1';

    return;
}

if (isset($_COOKIE['estimate_classic']) && $_COOKIE['estimate_classic'] === '1') {
    return;
}

header('Location: https://one8event.com/estimate/v2/', true, 302);
exit;
