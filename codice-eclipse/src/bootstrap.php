<?php
/**
 * Arranque común: sesión segura, cabeceras, helpers, repositorios e idioma.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/src/helpers.php';
require_once APP_ROOT . '/src/Validator.php';
require_once APP_ROOT . '/src/CreatureRepository.php';
require_once APP_ROOT . '/src/LootRepository.php';

init_lang();
