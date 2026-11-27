<?php
/** Sección "Botines y Drops": INNER JOIN criaturas + botines con filtros y paginación. */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$repo = new LootRepository(db());
$filters = [
    'q'      => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'rareza' => in_array($_GET['rareza'] ?? '', ['Común', 'Raro'], true) ? $_GET['rareza'] : '',
    'zona'   => in_array($_GET['zona'] ?? '', castle_zones(), true) ? $_GET['zona'] : '',
    'alma'   => in_array($_GET['alma'] ?? '', SOUL_TYPES, true) ? $_GET['alma'] : '',
];
$result = $repo->joinPaginate($filters, (int) ($_GET['page'] ?? 1), 15);
$hasFilters = array_filter($filters, fn($v) => $v !== '') !== [];

$pageTitle = 'nav.loot';
$active = 'loot';
require __DIR__ . '/partials/header.php';
?>
<h1 class="h3 page-title mb-2"><i class="bi bi-gem me-2"></i><?= e(t('loot.title')) ?></h1>
<p class="text-body-secondary"><?= e(t('loot.intro')) ?></p>

<details class="mb-3">
    <summary class="small"><i class="bi bi-database me-1"></i><?= e(t('loot.show_sql')) ?></summary>
    <pre class="sql-box mt-2"><code><?= e(LootRepository::JOIN_SQL) ?></code></pre>
</details>

<form method="get" action="loot.php" class="card card-body filter-card mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4">
            <label for="q" class="form-label"><i class="bi bi-search me-1"></i><?= e(t('filter.search')) ?></label>
            <input type="search" class="form-control" id="q" name="q" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('loot.search_ph')) ?>">
        </div>
        <div class="col-6 col-lg-2">
            <label for="rareza" class="form-label"><?= e(t('col.rarity')) ?></label>
            <select class="form-select" id="rareza" name="rareza">
                <option value=""><?= e(t('filter.all')) ?></option>
                <?php foreach (['Común', 'Raro'] as $r): ?>
                    <option value="<?= e($r) ?>" <?= $filters['rareza'] === $r ? 'selected' : '' ?>><?= e(t_enum('rarity', $r)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-3">
            <label for="zona" class="form-label"><?= e(t('filter.zone')) ?></label>
            <select class="form-select" id="zona" name="zona">
                <option value=""><?= e(t('filter.all')) ?></option>
                <?php foreach (castle_zones() as $z): ?>
                    <option value="<?= e($z) ?>" <?= $filters['zona'] === $z ? 'selected' : '' ?>><?= e(t_enum('zone', $z)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="alma" class="form-label"><?= e(t('filter.soul')) ?></label>
            <select class="form-select" id="alma" name="alma">
                <option value=""><?= e(t('filter.all')) ?></option>
                <?php foreach (SOUL_TYPES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filters['alma'] === $s ? 'selected' : '' ?>><?= e(t_enum('soul', $s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-1 d-flex gap-1">
            <button class="btn btn-indigo flex-grow-1" type="submit" title="<?= e(t('filter.apply')) ?>" aria-label="<?= e(t('filter.apply')) ?>"><i class="bi bi-funnel-fill"></i></button>
            <?php if ($hasFilters): ?><a href="loot.php" class="btn btn-outline-secondary" title="<?= e(t('filter.clear')) ?>" aria-label="<?= e(t('filter.clear')) ?>"><i class="bi bi-x-lg"></i></a><?php endif; ?>
        </div>
    </div>
</form>

<p class="text-body-secondary small"><?= e(t('loot.count', ['n' => $result['total']])) ?></p>
<div class="table-responsive">
    <table class="table table-hover align-middle table-codice">
        <thead><tr>
            <th><?= e(t('f.nombre_objeto')) ?></th><th><?= e(t('f.tipo_objeto')) ?></th><th><?= e(t('col.rarity')) ?></th>
            <th><?= e(t('col.probability')) ?></th><th><?= e(t('col.dropped_by')) ?></th><th><?= e(t('f.zona_castillo')) ?></th>
            <th><?= e(t('col.soul')) ?></th><th><?= e(t('f.descripcion_efecto')) ?></th>
        </tr></thead>
        <tbody>
        <?php if (!$result['rows']): ?>
            <tr><td colspan="8" class="text-center text-body-secondary py-5"><?= e(t('index.empty')) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($result['rows'] as $r): ?>
            <tr>
                <td class="fw-semibold"><?= e($r['nombre_objeto']) ?></td>
                <td><?= e(t_enum('itype', $r['tipo_objeto'])) ?></td>
                <td><?= rarity_badge($r['rareza']) ?></td>
                <td><?= stars((int) $r['probabilidad_estrellas']) ?></td>
                <td><a class="link-creature" href="creature_view.php?id=<?= (int) $r['id_criatura'] ?>"><?= e($r['criatura']) ?></a></td>
                <td><?= e(t_enum('zone', $r['zona_castillo'])) ?></td>
                <td><?= soul_badge($r['tipo_alma']) ?></td>
                <td class="small"><?= e($r['descripcion_efecto']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="mt-3"><?= pagination_html($result['page'], $result['pages'], $filters, 'loot.php') ?></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
