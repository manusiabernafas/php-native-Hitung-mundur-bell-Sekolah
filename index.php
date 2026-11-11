<?php
require __DIR__ . '/includes/bootstrap.php';

$routes = [
    'login'       => 'pages/login.php',
    'logout'      => 'pages/logout.php',
    'konsol'      => 'pages/konsol.php',
    'api'         => 'pages/api.php',
    'jadwal'      => 'pages/jadwal.php',
    'profil'      => 'pages/profil_bel.php',
    'kalender'    => 'pages/kalender.php',
    'suara'       => 'pages/suara.php',
    'templat'     => 'pages/templat.php',
    'log'         => 'pages/log.php',
    'pengaturan'  => 'pages/pengaturan.php',
    'pengguna'    => 'pages/pengguna.php',
    'akun'        => 'pages/akun.php',
];

$page = $_GET['page'] ?? 'konsol';
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'konsol';
}
if ($page !== 'login') {
    if ($page === 'api' && !user()) {
        // Konsol yang sesinya habis: jawab JSON, bukan halaman login
        http_response_code(401);
        header('Content-Type: application/json');
        exit(json_encode(['error' => 'sesi']));
    }
    require_login();
}
verify_csrf();

require __DIR__ . '/' . $routes[$page];
