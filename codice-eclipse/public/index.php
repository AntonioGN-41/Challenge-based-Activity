<?php
/** Listado del bestiario: búsqueda, 3 filtros combinables y paginación en servidor. */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$repo = new CreatureRepository(db());

// Filtros saneados contra listas blancas
$filters = [
    'q'    => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'zona' => in_array($_GET['zona'] ?? '', castle_zones(), true) ? $_GET['zona'] : '',
    'alma' => in_array($_GET['alma'] ?? '', SOUL_TYPES, true) ? $_GET['alma'] : '',
    'jefe' => in_array($_GET['jefe'] ?? '', ['0', '1'], true) ? $_GET['jefe'] : '',
];
$result = $repo->paginate($filters, (int) ($_GET['page'] ?? 1), 15);
$rows   = $result['rows'];
$hasFilters = array_filter($filters, fn($v) => $v !== '') !== [];

$pageTitle = 'nav.bestiary';
$active = 'index';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 page-title mb-0"><i class="bi bi-book-half me-2"></i><?= e(t('index.title')) ?></h1>
    <a href="creature_form.php" class="btn btn-crimson"><i class="bi bi-plus-circle me-1"></i><?= e(t('nav.new')) ?></a>
</div>

<form method="get" action="index.php" class="card card-body filter-card mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4">
            <label for="q" class="form-label"><i class="bi bi-search me-1"></i><?= e(t('filter.search')) ?></label>
            <input type="search" class="form-control" id="q" name="q" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('filter.search_ph')) ?>">
        </div>
        <div class="col-6 col-lg-3">
            <label for="zona" class="form-label"><i class="bi bi-geo-alt me-1"></i><?= e(t('filter.zone')) ?></label>
            <select class="form-select" id="zona" name="zona">
                <option value=""><?= e(t('filter.all')) ?></option>
                <?php foreach (castle_zones() as $z): ?>
                    <option value="<?= e($z) ?>" <?= $filters['zona'] === $z ? 'selected' : '' ?>><?= e(t_enum('zone', $z)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label for="alma" class="form-label"><i class="bi bi-funnel me-1"></i><?= e(t('filter.soul')) ?></label>
            <select class="form-select" id="alma" name="alma">
                <option value=""><?= e(t('filter.all')) ?></option>
                <?php foreach (SOUL_TYPES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filters['alma'] === $s ? 'selected' : '' ?>><?= e(t_enum('soul', $s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-1">
            <label for="jefe" class="form-label"><?= e(t('filter.enemy')) ?></label>
            <select class="form-select" id="jefe" name="jefe">
                <option value=""><?= e(t('filter.all')) ?></option>
                <option value="0" <?= $filters['jefe'] === '0' ? 'selected' : '' ?>><?= e(t('enemy.normal')) ?></option>
                <option value="1" <?= $filters['jefe'] === '1' ? 'selected' : '' ?>><?= e(t('enemy.boss')) ?></option>
            </select>
        </div>
        <div class="col-6 col-lg-2 d-flex gap-1">
            <button class="btn btn-indigo flex-grow-1" type="submit"><i class="bi bi-funnel-fill me-1"></i><?= e(t('filter.apply')) ?></button>
            <?php if ($hasFilters): ?>
                <a href="index.php" class="btn btn-outline-secondary" title="<?= e(t('filter.clear')) ?>" aria-label="<?= e(t('filter.clear')) ?>"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<p class="text-body-secondary small"><?= e(t('index.count', ['n' => $result['total']])) ?></p>

<div class="table-responsive">
    <table class="table table-hover align-middle table-codice">
        <thead>
        <tr>
            <th>#</th><th><?= e(t('f.nombre')) ?></th><th><?= e(t('f.zona_castillo')) ?></th>
            <th class="text-end"><?= e(t('col.hp')) ?></th><th class="text-end"><?= e(t('col.exp')) ?></th>
            <th><?= e(t('col.soul')) ?></th><th><?= e(t('col.type')) ?></th><th class="text-end"><?= e(t('col.actions')) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="8" class="text-center text-body-secondary py-5"><i class="bi bi-emoji-frown me-1"></i><?= e(t('index.empty')) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="text-body-secondary"><?= str_pad((string) (int) $r['numero_bestiario'], 3, '0', STR_PAD_LEFT) ?></td>
                <td class="fw-semibold"><a class="link-creature" href="creature_view.php?id=<?= (int) $r['id_criatura'] ?>"><?= e($r['nombre']) ?></a></td>
                <td><?= e(t_enum('zone', $r['zona_castillo'])) ?></td>
                <td class="text-end"><?= number_format((int) $r['puntos_vida']) ?></td>
                <td class="text-end"><?= number_format((int) $r['experiencia']) ?></td>
                <td><?= soul_badge($r['tipo_alma']) ?><?php if ($r['tipo_alma'] !== 'Ninguna'): ?> <small class="text-body-secondary"><?= e($r['nombre_alma']) ?></small><?php endif; ?></td>
                <td><?= boss_badge((bool) $r['es_jefe']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="creature_view.php?id=<?= (int) $r['id_criatura'] ?>" title="<?= e(t('act.view')) ?>" aria-label="<?= e(t('act.view')) ?>"><i class="bi bi-eye"></i></a>
                    <a class="btn btn-sm btn-outline-primary" href="creature_form.php?id=<?= (int) $r['id_criatura'] ?>" title="<?= e(t('act.edit')) ?>" aria-label="<?= e(t('act.edit')) ?>"><i class="bi bi-pencil-square"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                            data-delete-id="<?= (int) $r['id_criatura'] ?>" data-delete-name="<?= e($r['nombre']) ?>"
                            title="<?= e(t('act.delete')) ?>" aria-label="<?= e(t('act.delete')) ?>"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="mt-3"><?= pagination_html($result['page'], $result['pages'], $filters, 'index.php') ?></div>

<!-- Modal de confirmación de borrado (no se usa window.confirm) -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="creature_delete.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="deleteId" value="">
            <input type="hidden" name="return_qs" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
            <div class="modal-header">
                <h2 class="modal-title h5" id="deleteModalLabel"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i><?= e(t('modal.delete_title')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('common.close')) ?>"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1"><?= e(t('modal.delete_body')) ?></p>
                <p class="fw-bold fs-5 mb-2" id="deleteName"></p>
                <p class="text-danger small mb-0"><i class="bi bi-info-circle me-1"></i><?= e(t('modal.delete_cascade')) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i><?= e(t('act.delete')) ?></button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
