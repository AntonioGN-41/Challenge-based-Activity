<?php
/** Cabecera común. Variables esperadas: $pageTitle (clave de traducción), $active (index|new|loot). */
$active = $active ?? '';
$other  = lang() === 'es' ? 'en' : 'es';
$ret    = basename($_SERVER['SCRIPT_NAME']) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
?>
<!DOCTYPE html>
<html lang="<?= e(lang()) ?>" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t($pageTitle ?? 'app.name')) ?> · <?= e(t('app.name')) ?></title>
    <!-- Aplica el tema guardado antes de pintar (evita parpadeo). Por defecto: claro. -->
    <script>
        (function () {
            try { document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') === 'dark' ? 'dark' : 'light'); } catch (e) {}
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top navbar-codice">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="bi bi-moon-stars-fill me-2"></i><?= e(t('app.brand')) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="<?= e(t('nav.toggle')) ?>">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link <?= $active === 'index' ? 'active' : '' ?>" href="index.php"><i class="bi bi-book me-1"></i><?= e(t('nav.bestiary')) ?></a></li>
                <li class="nav-item"><a class="nav-link <?= $active === 'new' ? 'active' : '' ?>" href="creature_form.php"><i class="bi bi-plus-circle me-1"></i><?= e(t('nav.new')) ?></a></li>
                <li class="nav-item"><a class="nav-link <?= $active === 'loot' ? 'active' : '' ?>" href="loot.php"><i class="bi bi-gem me-1"></i><?= e(t('nav.loot')) ?></a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="<?= e(t('nav.language')) ?>">
                    <a class="btn btn-outline-light <?= lang() === 'es' ? 'active' : '' ?>" href="switch.php?lang=es&amp;return=<?= e(rawurlencode($ret)) ?>">ES</a>
                    <a class="btn btn-outline-light <?= lang() === 'en' ? 'active' : '' ?>" href="switch.php?lang=en&amp;return=<?= e(rawurlencode($ret)) ?>">EN</a>
                </div>
                <button type="button" class="btn btn-sm btn-outline-light" id="themeToggle" title="<?= e(t('nav.theme')) ?>" aria-label="<?= e(t('nav.theme')) ?>">
                    <i class="bi bi-moon-stars" id="themeIcon"></i>
                </button>
            </div>
        </div>
    </div>
</nav>
<main class="container main-content">
<?= flash_render() ?>
