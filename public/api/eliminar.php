<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

[$yo, $d] = apiIniciar('POST');
if (!isset($d['id']) || !is_int($d['id']) || $d['id'] < 1) apiError(422, 'Publicación no válida.');
try {
    if (!eliminarPublicacion(conectarPDO(), (int)$yo['id'], $d['id'])) {
        apiError(403, 'Solo puedes eliminar tus propias publicaciones.');
    }
    apiResponder(200, ['ok' => true]);
} catch (Throwable $e) {
    error_log('BolsaHub api/eliminar: ' . get_class($e));
    apiError(500, 'No se pudo eliminar.');
}
