<?php
/** Cambia el idioma (guardado en $_SESSION) y vuelve a la página de origen. */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$lang = $_GET['lang'] ?? '';
if (in_array($lang, SUPPORTED_LANGS, true)) {
    $_SESSION['lang'] = $lang;
}

// Sólo se aceptan retornos relativos a una página de esta app (evita open-redirect).
$return = (string) ($_GET['return'] ?? 'index.php');
if (!preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-+]*)?$/', $return)) {
    $return = 'index.php';
}
redirect($return);
