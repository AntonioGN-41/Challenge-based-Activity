<?php
/**
 * Funciones auxiliares: escape XSS, idioma, CSRF, mensajes flash, paginación y UI.
 */
declare(strict_types=1);

const SUPPORTED_LANGS = ['es', 'en'];
const SOUL_TYPES      = ['Bullet', 'Guardian', 'Enchant', 'Ninguna'];

/* ------------------------------------------------------------------ XSS */

/** Escapa cualquier salida dinámica en HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* ----------------------------------------------------------------- i18n */

/** Carga el diccionario del idioma guardado en sesión. */
function init_lang(): void
{
    $lang = $_SESSION['lang'] ?? 'es';
    if (!in_array($lang, SUPPORTED_LANGS, true)) {
        $lang = 'es';
    }
    $_SESSION['lang']        = $lang;
    $GLOBALS['LANG_CODE']    = $lang;
    $GLOBALS['LANG_DICT']    = require APP_ROOT . "/lang/{$lang}.php";
}

function lang(): string
{
    return $GLOBALS['LANG_CODE'] ?? 'es';
}

/** Traduce una clave; sustituye {marcadores}. Devuelve la clave si no existe. */
function t(string $key, array $params = []): string
{
    $text = $GLOBALS['LANG_DICT'][$key] ?? $key;
    foreach ($params as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }
    return $text;
}

/** Traduce un valor de la BD (zona, rareza, tipo...) con prefijo; si no hay traducción devuelve el valor. */
function t_enum(string $prefix, string $value): string
{
    return $GLOBALS['LANG_DICT'][$prefix . '.' . $value] ?? $value;
}

/** Traduce una lista de elementos separados por "/" (ej. "Sagrado/Oscuridad"). */
function t_elem(string $csv): string
{
    $parts = array_map(fn($p) => t_enum('elem', trim($p)), explode('/', $csv));
    return implode(' / ', $parts);
}

/* ----------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Valida el token en operaciones POST; si falla, aborta con mensaje flash. */
function csrf_check(string $redirectTo = 'index.php'): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        flash('danger', 'flash.csrf');
        redirect($redirectTo);
    }
}

/** Obliga a que la petición sea POST. */
function require_post(string $redirectTo = 'index.php'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        redirect($redirectTo);
    }
}

/* ---------------------------------------------------------------- Flash */

/** Guarda una clave de traducción (no el texto) para traducirla al mostrarla. */
function flash(string $type, string $key, array $params = []): void
{
    $_SESSION['flash'][] = ['type' => $type, 'key' => $key, 'params' => $params];
}

function flash_render(): string
{
    $html = '';
    $icons = ['success' => 'check-circle-fill', 'danger' => 'exclamation-octagon-fill', 'warning' => 'exclamation-triangle-fill'];
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $type = in_array($f['type'], ['success', 'danger', 'warning'], true) ? $f['type'] : 'warning';
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
              .  '<i class="bi bi-' . $icons[$type] . ' me-2"></i>' . e(t($f['key'], $f['params']))
              .  '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="' . e(t('common.close')) . '"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ------------------------------------------------------------ Navegación */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Filtra una query string conservando sólo claves permitidas (evita inyecciones en redirecciones). */
function clean_return_qs(string $qs, array $allowed = ['q', 'zona', 'alma', 'jefe', 'rareza', 'page']): string
{
    parse_str($qs, $parsed);
    $clean = [];
    foreach ($allowed as $k) {
        if (isset($parsed[$k]) && is_string($parsed[$k]) && $parsed[$k] !== '') {
            $clean[$k] = mb_substr($parsed[$k], 0, 100);
        }
    }
    return http_build_query($clean);
}

/** Valor previo de un campo de formulario. */
function old(array $data, string $key, mixed $default = ''): string
{
    return e($data[$key] ?? $default);
}

/* ------------------------------------------------------------- Dominio */

function castle_zones(): array
{
    return ['Castle Corridor', 'Chapel', 'Study', 'Dance Hall', 'Inner Quarters', 'Floating Garden',
            'Clock Tower', 'Underground Reservoir', 'Underground Cemetery', 'Forbidden Area',
            'Top Floor', 'The Arena', 'Chaotic Realm'];
}

/** Insignia de color según tipo de alma: Rojo=Bullet, Azul=Guardian, Amarillo=Enchant. */
function soul_badge(string $type): string
{
    $map = [
        'Bullet'   => ['bg-danger', 'bullseye'],
        'Guardian' => ['bg-primary', 'shield-fill'],
        'Enchant'  => ['bg-warning text-dark', 'stars'],
        'Ninguna'  => ['bg-secondary', 'slash-circle'],
    ];
    [$cls, $icon] = $map[$type] ?? $map['Ninguna'];
    return '<span class="badge ' . $cls . '"><i class="bi bi-' . $icon . ' me-1"></i>' . e(t_enum('soul', $type)) . '</span>';
}

function boss_badge(bool $isBoss): string
{
    return $isBoss
        ? '<span class="badge badge-boss"><i class="bi bi-gem me-1"></i>' . e(t('enemy.boss')) . '</span>'
        : '<span class="badge text-bg-light border"><i class="bi bi-person me-1"></i>' . e(t('enemy.normal')) . '</span>';
}

function rarity_badge(string $rarity): string
{
    $cls = $rarity === 'Raro' ? 'badge-rare' : 'text-bg-secondary';
    return '<span class="badge ' . $cls . '">' . e(t_enum('rarity', $rarity)) . '</span>';
}

/** Estrellas 1-5 de probabilidad (como en el juego). */
function stars(int $n): string
{
    $n = max(0, min(5, $n));
    return '<span class="stars" title="' . $n . '/5" aria-label="' . $n . '/5">'
         . str_repeat('<i class="bi bi-star-fill"></i>', $n)
         . str_repeat('<i class="bi bi-star"></i>', 5 - $n) . '</span>';
}

/** Mensaje de error de un campo (ya traducido, sin escapar). */
function field_error(array $errors, string $field): ?string
{
    return isset($errors[$field]) ? t($errors[$field][0], $errors[$field][1]) : null;
}

/* ----------------------------------------------------------- Paginación */

/** Pagina conservando búsqueda y filtros activos en los enlaces. */
function pagination_html(int $page, int $pages, array $params, string $base): string
{
    if ($pages <= 1) {
        return '';
    }
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    $link = function (int $p) use ($params, $base): string {
        $params['page'] = $p;
        return e($base . '?' . http_build_query($params));
    };
    $item = fn(string $label, int $p, bool $disabled = false, bool $active = false, string $aria = '') =>
        '<li class="page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '') . '">'
        . '<a class="page-link" href="' . ($disabled ? '#' : $link($p)) . '"'
        . ($aria !== '' ? ' aria-label="' . e($aria) . '"' : '') . '>' . $label . '</a></li>';

    $html = '<nav aria-label="' . e(t('pager.label')) . '"><ul class="pagination justify-content-center flex-wrap mb-0">';
    $html .= $item('<i class="bi bi-chevron-double-left"></i>', 1, $page === 1, false, t('pager.first'));
    $html .= $item('<i class="bi bi-chevron-left"></i>', $page - 1, $page === 1, false, t('pager.prev'));
    $from = max(1, $page - 2);
    $to   = min($pages, $page + 2);
    for ($i = $from; $i <= $to; $i++) {
        $html .= $item((string) $i, $i, false, $i === $page);
    }
    $html .= $item('<i class="bi bi-chevron-right"></i>', $page + 1, $page === $pages, false, t('pager.next'));
    $html .= $item('<i class="bi bi-chevron-double-right"></i>', $pages, $page === $pages, false, t('pager.last'));
    return $html . '</ul></nav>';
}
