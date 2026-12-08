<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

[$yo, $d] = apiIniciar('POST');
$p = validarPreferencias($d);
if ($p === null) apiError(422, 'Preferencias no válidas.');
try {
    guardarPreferencias(conectarPDO(), (int)$yo['id'], $p);
    apiResponder(200, ['ok' => true]);
} catch (Throwable $e) {
    error_log('BolsaHub api/preferencias: ' . get_class($e));
    apiError(500, 'No se pudieron guardar los cambios.');
}
