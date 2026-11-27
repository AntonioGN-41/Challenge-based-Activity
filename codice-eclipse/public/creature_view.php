<?php
/** Ficha de una criatura + gestión de su entidad débil (botines). */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$creature = $id ? (new CreatureRepository(db()))->find($id) : null;
if (!$creature) {
    flash('warning', 'flash.not_found');
    redirect('index.php');
}
$loot = (new LootRepository(db()))->forCreature($id);
$canAdd = count($loot) < 2; // numero_botin: 1 = común, 2 = raro

$pageTitle = 'view.title';
$active = 'index';
require __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php"><?= e(t('nav.bestiary')) ?></a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= e($creature['nombre']) ?></li>
</ol></nav>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <div>
                <span class="text-body-secondary">#<?= str_pad((string) (int) $creature['numero_bestiario'], 3, '0', STR_PAD_LEFT) ?></span>
                <h1 class="h3 page-title mb-1"><?= e($creature['nombre']) ?></h1>
                <?= soul_badge($creature['tipo_alma']) ?> <?= boss_badge((bool) $creature['es_jefe']) ?>
            </div>
            <div class="d-flex gap-2 align-items-start">
                <a href="creature_form.php?id=<?= (int) $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil-square me-1"></i><?= e(t('act.edit')) ?></a>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteCreatureModal"><i class="bi bi-trash me-1"></i><?= e(t('act.delete')) ?></button>
            </div>
        </div>
        <dl class="row mb-3">
            <dt class="col-sm-3"><?= e(t('f.zona_castillo')) ?></dt><dd class="col-sm-9"><?= e(t_enum('zone', $creature['zona_castillo'])) ?></dd>
            <dt class="col-sm-3"><?= e(t('f.puntos_vida')) ?></dt><dd class="col-sm-9"><?= number_format((int) $creature['puntos_vida']) ?></dd>
            <dt class="col-sm-3"><?= e(t('f.experiencia')) ?></dt><dd class="col-sm-9"><?= number_format((int) $creature['experiencia']) ?></dd>
            <dt class="col-sm-3"><?= e(t('f.debilidad_elemental')) ?></dt><dd class="col-sm-9"><?= e(t_elem($creature['debilidad_elemental'])) ?></dd>
            <dt class="col-sm-3"><?= e(t('f.resistencia_elemental')) ?></dt><dd class="col-sm-9"><?= e(t_elem($creature['resistencia_elemental'])) ?></dd>
            <dt class="col-sm-3"><?= e(t('f.nombre_alma')) ?></dt><dd class="col-sm-9"><?= e($creature['nombre_alma']) ?></dd>
        </dl>
        <h2 class="h6 text-uppercase text-body-secondary"><?= e(t('f.descripcion')) ?></h2>
        <p class="mb-0"><?= nl2br(e($creature['descripcion'])) ?></p>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h4 page-title mb-0"><i class="bi bi-gem me-2"></i><?= e(t('nav.loot')) ?></h2>
    <?php if ($canAdd): ?>
        <a href="loot_form.php?id=<?= (int) $id ?>" class="btn btn-sm btn-crimson"><i class="bi bi-plus-circle me-1"></i><?= e(t('loot.add')) ?></a>
    <?php endif; ?>
</div>
<div class="table-responsive">
    <table class="table align-middle table-codice">
        <thead><tr>
            <th>#</th><th><?= e(t('f.nombre_objeto')) ?></th><th><?= e(t('f.tipo_objeto')) ?></th><th><?= e(t('col.rarity')) ?></th>
            <th><?= e(t('f.probabilidad_estrellas')) ?></th><th><?= e(t('f.descripcion_efecto')) ?></th><th class="text-end"><?= e(t('col.actions')) ?></th>
        </tr></thead>
        <tbody>
        <?php if (!$loot): ?>
            <tr><td colspan="7" class="text-center text-body-secondary py-4"><?= e(t('loot.empty')) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($loot as $b): ?>
            <tr>
                <td><?= (int) $b['numero_botin'] ?></td>
                <td class="fw-semibold"><?= e($b['nombre_objeto']) ?></td>
                <td><?= e(t_enum('itype', $b['tipo_objeto'])) ?></td>
                <td><?= rarity_badge($b['rareza']) ?></td>
                <td><?= stars((int) $b['probabilidad_estrellas']) ?></td>
                <td><?= e($b['descripcion_efecto']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="loot_form.php?id=<?= (int) $id ?>&amp;n=<?= (int) $b['numero_botin'] ?>" title="<?= e(t('act.edit')) ?>" aria-label="<?= e(t('act.edit')) ?>"><i class="bi bi-pencil-square"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteLootModal"
                            data-loot-n="<?= (int) $b['numero_botin'] ?>" data-loot-name="<?= e($b['nombre_objeto']) ?>"
                            title="<?= e(t('act.delete')) ?>" aria-label="<?= e(t('act.delete')) ?>"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal: borrar criatura -->
<div class="modal fade" id="deleteCreatureModal" tabindex="-1" aria-labelledby="dcLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="creature_delete.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <div class="modal-header">
                <h2 class="modal-title h5" id="dcLabel"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i><?= e(t('modal.delete_title')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('common.close')) ?>"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1"><?= e(t('modal.delete_body')) ?></p>
                <p class="fw-bold fs-5 mb-2"><?= e($creature['nombre']) ?></p>
                <p class="text-danger small mb-0"><i class="bi bi-info-circle me-1"></i><?= e(t('modal.delete_cascade')) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i><?= e(t('act.delete')) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: borrar botín -->
<div class="modal fade" id="deleteLootModal" tabindex="-1" aria-labelledby="dlLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="loot_delete.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="n" id="deleteLootN" value="">
            <div class="modal-header">
                <h2 class="modal-title h5" id="dlLabel"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i><?= e(t('modal.delete_loot_title')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('common.close')) ?>"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1"><?= e(t('modal.delete_loot_body')) ?></p>
                <p class="fw-bold fs-5 mb-0" id="deleteLootName"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i><?= e(t('act.delete')) ?></button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
