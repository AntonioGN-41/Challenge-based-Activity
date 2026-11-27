<?php
/** Elimina un botín (POST + CSRF). */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$n  = filter_var($_POST['n'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2]]);
$back = $id ? 'creature_view.php?id=' . $id : 'index.php';

require_post($back);
csrf_check($back);

if (!$id || !$n) {
    flash('danger', 'flash.invalid_id');
    redirect($back);
}
try {
    (new LootRepository(db()))->delete($id, $n) ? flash('success', 'flash.loot_deleted') : flash('warning', 'flash.not_found');
} catch (PDOException $ex) {
    error_log('[codice] delete loot: ' . $ex->getMessage());
    flash('danger', 'flash.db_error');
}
redirect($back);
