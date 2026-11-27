<?php
/** Crear o editar un botín de una criatura (entidad débil). ?id=<criatura>[&n=<1|2>] */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$pdo = db();
$creatureRepo = new CreatureRepository($pdo);
$lootRepo = new LootRepository($pdo);

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$creature = $id ? $creatureRepo->find($id) : null;
if (!$creature) {
    flash('warning', 'flash.not_found');
    redirect('index.php');
}
$back = 'creature_view.php?id=' . $id;

$n = filter_var($_GET['n'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2]]);
$editing = $n !== false && $n !== null;
$existing = $lootRepo->forCreature($id);
$taken = array_map('intval', array_column($existing, 'numero_botin'));

$current = null;
if ($editing) {
    $current = $lootRepo->find($id, $n);
    if (!$current) {
        flash('warning', 'flash.not_found');
        redirect($back);
    }
} else {
    $free = array_values(array_diff([1, 2], $taken));
    if (!$free) {
        flash('warning', 'flash.loot_full');
        redirect($back);
    }
}

$errors = [];
$self = 'loot_form.php?id=' . $id . ($editing ? '&n=' . $n : '');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check($self);
    [$clean, $errors] = Validator::loot($_POST, $editing ? $n : null);
    if (!$editing && !isset($errors['numero_botin']) && in_array($clean['numero_botin'], $taken, true)) {
        $errors['numero_botin'] = ['err.loot_slot_taken', []];
    }
    if (!$errors) {
        try {
            if ($editing) {
                $lootRepo->update($id, $clean);
                flash('success', 'flash.loot_updated');
            } else {
                $lootRepo->create($id, $clean);
                flash('success', 'flash.loot_created');
            }
            redirect($back);
        } catch (PDOException $ex) {
            error_log('[codice] save loot: ' . $ex->getMessage());
            flash('danger', 'flash.db_error');
        }
    }
    $data = $_POST;
} else {
    $data = $current ?? ['numero_botin' => $free[0], 'tipo_objeto' => 'Consumible', 'probabilidad_estrellas' => 3];
}

function fb(array $errors, string $f, string $hintKey, array $p = []): string
{
    return '<div class="invalid-feedback">' . e(field_error($errors, $f) ?? t($hintKey, $p)) . '</div>';
}
$inv = fn(string $f) => isset($errors[$f]) ? ' is-invalid' : '';

$pageTitle = $editing ? 'loot.edit_title' : 'loot.new_title';
$active = 'index';
require __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php"><?= e(t('nav.bestiary')) ?></a></li>
    <li class="breadcrumb-item"><a href="<?= e($back) ?>"><?= e($creature['nombre']) ?></a></li>
    <li class="breadcrumb-item active" aria-current="page"><?= e(t($pageTitle)) ?></li>
</ol></nav>
<h1 class="h3 page-title mb-3"><i class="bi bi-gem me-2"></i><?= e(t($pageTitle)) ?> — <?= e($creature['nombre']) ?></h1>

<form method="post" class="card card-body needs-validation" novalidate action="<?= e($self) ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <label for="numero_botin" class="form-label"><?= e(t('f.numero_botin')) ?> *</label>
            <?php if ($editing): ?>
                <input type="text" class="form-control" id="numero_botin" disabled value="<?= (int) $n ?> — <?= e(t_enum('rarity', $n === 2 ? 'Raro' : 'Común')) ?>">
            <?php else: ?>
                <select class="form-select<?= $inv('numero_botin') ?>" id="numero_botin" name="numero_botin" required>
                    <?php foreach ([1, 2] as $opt): if (in_array($opt, $taken, true)) { continue; } ?>
                        <option value="<?= $opt ?>" <?= (int) ($data['numero_botin'] ?? 0) === $opt ? 'selected' : '' ?>><?= $opt ?> — <?= e(t_enum('rarity', $opt === 2 ? 'Raro' : 'Común')) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fb($errors, 'numero_botin', 'hint.choose') ?>
            <?php endif; ?>
        </div>
        <div class="col-12 col-md-8">
            <label for="nombre_objeto" class="form-label"><?= e(t('f.nombre_objeto')) ?> *</label>
            <input type="text" class="form-control<?= $inv('nombre_objeto') ?>" id="nombre_objeto" name="nombre_objeto" maxlength="80" required value="<?= old($data, 'nombre_objeto') ?>">
            <?= fb($errors, 'nombre_objeto', 'hint.max_len', ['max' => 80]) ?>
        </div>
        <div class="col-6 col-md-4">
            <label for="tipo_objeto" class="form-label"><?= e(t('f.tipo_objeto')) ?> *</label>
            <select class="form-select<?= $inv('tipo_objeto') ?>" id="tipo_objeto" name="tipo_objeto" required>
                <?php foreach (['Arma', 'Armadura', 'Accesorio', 'Consumible'] as $ty): ?>
                    <option value="<?= e($ty) ?>" <?= ($data['tipo_objeto'] ?? '') === $ty ? 'selected' : '' ?>><?= e(t_enum('itype', $ty)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fb($errors, 'tipo_objeto', 'hint.choose') ?>
        </div>
        <div class="col-6 col-md-4">
            <label for="probabilidad_estrellas" class="form-label"><?= e(t('f.probabilidad_estrellas')) ?> *</label>
            <input type="number" class="form-control<?= $inv('probabilidad_estrellas') ?>" id="probabilidad_estrellas" name="probabilidad_estrellas" min="1" max="5" required value="<?= old($data, 'probabilidad_estrellas') ?>">
            <?= fb($errors, 'probabilidad_estrellas', 'hint.int_range', ['min' => 1, 'max' => 5]) ?>
        </div>
        <div class="col-12">
            <label for="descripcion_efecto" class="form-label"><?= e(t('f.descripcion_efecto')) ?> *</label>
            <input type="text" class="form-control<?= $inv('descripcion_efecto') ?>" id="descripcion_efecto" name="descripcion_efecto" maxlength="200" required value="<?= old($data, 'descripcion_efecto') ?>">
            <?= fb($errors, 'descripcion_efecto', 'hint.max_len', ['max' => 200]) ?>
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-4">
        <a href="<?= e($back) ?>" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i><?= e(t('common.cancel')) ?></a>
        <button type="submit" class="btn btn-crimson"><i class="bi bi-save me-1"></i><?= e(t('common.save')) ?></button>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
