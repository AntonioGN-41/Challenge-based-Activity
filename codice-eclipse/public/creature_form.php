<?php
/** Crear (sin ?id) o editar (?id=N) una criatura. Validación servidor + cliente, CSRF. */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$repo = new CreatureRepository(db());
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id = $id === false ? null : $id;
$editing = $id !== null;

$current = null;
if ($editing) {
    $current = $repo->find($id);
    if (!$current) {
        flash('warning', 'flash.not_found');
        redirect('index.php');
    }
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check($editing ? 'creature_form.php?id=' . $id : 'creature_form.php');
    [$clean, $errors] = Validator::creature($_POST, $repo, $id);
    if (!$errors) {
        try {
            if ($editing) {
                $repo->update($id, $clean);
                flash('success', 'flash.creature_updated');
                redirect('creature_view.php?id=' . $id);
            }
            $newId = $repo->create($clean);
            flash('success', 'flash.creature_created');
            redirect('creature_view.php?id=' . $newId);
        } catch (PDOException $ex) {
            error_log('[codice] save creature: ' . $ex->getMessage());
            // 23000 = violación de unicidad (condición de carrera sobre numero_bestiario)
            if ($ex->getCode() === '23000') {
                $errors['numero_bestiario'] = ['err.duplicate_number', []];
            } else {
                flash('danger', 'flash.db_error');
            }
        }
    }
    $data = $_POST; // reconstruye el formulario con lo enviado
} else {
    $data = $current ?? ['numero_bestiario' => $repo->nextNumber(), 'zona_castillo' => 'Castle Corridor',
                         'puntos_vida' => 0, 'experiencia' => 0, 'debilidad_elemental' => 'Ninguna',
                         'resistencia_elemental' => 'Ninguna', 'nombre_alma' => 'Ninguna', 'tipo_alma' => 'Ninguna', 'es_jefe' => 0];
}

/** Dibuja el bloque de error/ayuda de un campo. */
function fb(array $errors, string $f, string $hintKey, array $p = []): string
{
    $msg = field_error($errors, $f) ?? t($hintKey, $p);
    return '<div class="invalid-feedback">' . e($msg) . '</div>';
}
$inv = fn(string $f) => isset($errors[$f]) ? ' is-invalid' : '';
$elemList = ['Ninguna', 'Corte', 'Fuego', 'Agua', 'Rayo', 'Sagrado', 'Oscuridad', 'Piedra', 'Veneno', 'Maldición', 'Sagrado/Oscuridad'];

$pageTitle = $editing ? 'form.edit_title' : 'form.new_title';
$active = $editing ? '' : 'new';
require __DIR__ . '/partials/header.php';
?>
<h1 class="h3 page-title mb-3">
    <i class="bi bi-<?= $editing ? 'pencil-square' : 'plus-circle' ?> me-2"></i><?= e(t($pageTitle)) ?>
</h1>

<form method="post" class="card card-body needs-validation" novalidate
      action="creature_form.php<?= $editing ? '?id=' . (int) $id : '' ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <label for="numero_bestiario" class="form-label"><?= e(t('f.numero_bestiario')) ?> *</label>
            <input type="number" class="form-control<?= $inv('numero_bestiario') ?>" id="numero_bestiario" name="numero_bestiario"
                   min="1" max="9999" required value="<?= old($data, 'numero_bestiario') ?>">
            <?= fb($errors, 'numero_bestiario', 'hint.int_range', ['min' => 1, 'max' => 9999]) ?>
        </div>
        <div class="col-12 col-md-5">
            <label for="nombre" class="form-label"><?= e(t('f.nombre')) ?> *</label>
            <input type="text" class="form-control<?= $inv('nombre') ?>" id="nombre" name="nombre" maxlength="80" required
                   value="<?= old($data, 'nombre') ?>" placeholder="<?= e(t('ph.nombre')) ?>">
            <?= fb($errors, 'nombre', 'hint.max_len', ['max' => 80]) ?>
        </div>
        <div class="col-12 col-md-4">
            <label for="zona_castillo" class="form-label"><?= e(t('f.zona_castillo')) ?> *</label>
            <select class="form-select<?= $inv('zona_castillo') ?>" id="zona_castillo" name="zona_castillo" required>
                <?php foreach (castle_zones() as $z): ?>
                    <option value="<?= e($z) ?>" <?= ($data['zona_castillo'] ?? '') === $z ? 'selected' : '' ?>><?= e(t_enum('zone', $z)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fb($errors, 'zona_castillo', 'hint.choose') ?>
        </div>
        <div class="col-6 col-md-3">
            <label for="puntos_vida" class="form-label"><?= e(t('f.puntos_vida')) ?> *</label>
            <input type="number" class="form-control<?= $inv('puntos_vida') ?>" id="puntos_vida" name="puntos_vida" min="0" max="1000000" required value="<?= old($data, 'puntos_vida') ?>">
            <?= fb($errors, 'puntos_vida', 'hint.int_range', ['min' => 0, 'max' => 1000000]) ?>
        </div>
        <div class="col-6 col-md-3">
            <label for="experiencia" class="form-label"><?= e(t('f.experiencia')) ?> *</label>
            <input type="number" class="form-control<?= $inv('experiencia') ?>" id="experiencia" name="experiencia" min="0" max="1000000" required value="<?= old($data, 'experiencia') ?>">
            <?= fb($errors, 'experiencia', 'hint.int_range', ['min' => 0, 'max' => 1000000]) ?>
        </div>
        <div class="col-12 col-md-3">
            <label for="debilidad_elemental" class="form-label"><?= e(t('f.debilidad_elemental')) ?> *</label>
            <input type="text" class="form-control<?= $inv('debilidad_elemental') ?>" id="debilidad_elemental" name="debilidad_elemental" maxlength="50" required
                   list="elemList" value="<?= old($data, 'debilidad_elemental') ?>">
            <?= fb($errors, 'debilidad_elemental', 'hint.max_len', ['max' => 50]) ?>
        </div>
        <div class="col-12 col-md-3">
            <label for="resistencia_elemental" class="form-label"><?= e(t('f.resistencia_elemental')) ?> *</label>
            <input type="text" class="form-control<?= $inv('resistencia_elemental') ?>" id="resistencia_elemental" name="resistencia_elemental" maxlength="50" required
                   list="elemList" value="<?= old($data, 'resistencia_elemental') ?>">
            <?= fb($errors, 'resistencia_elemental', 'hint.max_len', ['max' => 50]) ?>
        </div>
        <datalist id="elemList">
            <?php foreach ($elemList as $el): ?><option value="<?= e($el) ?>" label="<?= e(t_elem($el)) ?>"></option><?php endforeach; ?>
        </datalist>
        <div class="col-12 col-md-4">
            <label for="nombre_alma" class="form-label"><?= e(t('f.nombre_alma')) ?> *</label>
            <input type="text" class="form-control<?= $inv('nombre_alma') ?>" id="nombre_alma" name="nombre_alma" maxlength="80" required value="<?= old($data, 'nombre_alma') ?>">
            <?= fb($errors, 'nombre_alma', 'hint.max_len', ['max' => 80]) ?>
        </div>
        <div class="col-6 col-md-4">
            <label for="tipo_alma" class="form-label"><?= e(t('f.tipo_alma')) ?> *</label>
            <select class="form-select<?= $inv('tipo_alma') ?>" id="tipo_alma" name="tipo_alma" required>
                <?php foreach (SOUL_TYPES as $s): ?>
                    <option value="<?= e($s) ?>" <?= ($data['tipo_alma'] ?? '') === $s ? 'selected' : '' ?>><?= e(t_enum('soul', $s)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fb($errors, 'tipo_alma', 'hint.choose') ?>
        </div>
        <div class="col-6 col-md-4">
            <label for="es_jefe" class="form-label"><?= e(t('f.es_jefe')) ?> *</label>
            <select class="form-select<?= $inv('es_jefe') ?>" id="es_jefe" name="es_jefe" required>
                <option value="0" <?= (string) ($data['es_jefe'] ?? '0') === '0' ? 'selected' : '' ?>><?= e(t('enemy.normal')) ?></option>
                <option value="1" <?= (string) ($data['es_jefe'] ?? '0') === '1' ? 'selected' : '' ?>><?= e(t('enemy.boss')) ?></option>
            </select>
            <?= fb($errors, 'es_jefe', 'hint.choose') ?>
        </div>
        <div class="col-12">
            <label for="descripcion" class="form-label"><?= e(t('f.descripcion')) ?> *</label>
            <textarea class="form-control<?= $inv('descripcion') ?>" id="descripcion" name="descripcion" rows="4" maxlength="2000" required
                      placeholder="<?= e(t('ph.descripcion')) ?>"><?= old($data, 'descripcion') ?></textarea>
            <?= fb($errors, 'descripcion', 'hint.max_len', ['max' => 2000]) ?>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-4">
        <small class="text-body-secondary">* <?= e(t('form.required_note')) ?></small>
        <div class="d-flex gap-2">
            <a href="<?= $editing ? 'creature_view.php?id=' . (int) $id : 'index.php' ?>" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i><?= e(t('common.cancel')) ?></a>
            <button type="submit" class="btn btn-crimson"><i class="bi bi-save me-1"></i><?= e(t('common.save')) ?></button>
        </div>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
