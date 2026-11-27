<?php
/** Elimina una criatura (POST + CSRF). Sus botines se borran por ON DELETE CASCADE. */
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$qs = clean_return_qs((string) ($_POST['return_qs'] ?? ''));
$back = 'index.php' . ($qs !== '' ? '?' . $qs : '');

require_post($back);
csrf_check($back);

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('danger', 'flash.invalid_id');
    redirect($back);
}

try {
    $deleted = (new CreatureRepository(db()))->delete($id);
    $deleted ? flash('success', 'flash.creature_deleted') : flash('warning', 'flash.not_found');
} catch (PDOException $ex) {
    error_log('[codice] delete creature: ' . $ex->getMessage());
    flash('danger', 'flash.db_error');
}
redirect($back);
