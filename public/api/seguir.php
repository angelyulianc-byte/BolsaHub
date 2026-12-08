<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

[$yo, $d] = apiIniciar('POST');
if (!isset($d['usuario_id']) || !is_int($d['usuario_id']) || $d['usuario_id'] < 1) apiError(422, 'Usuario no válido.');
try {
    $r = alternarSeguir(conectarPDO(), (int)$yo['id'], $d['usuario_id']);
    apiResponder(200, ['ok' => true] + $r);
} catch (InvalidArgumentException $e) {
    apiError(422, $e->getMessage());
} catch (Throwable $e) {
    error_log('BolsaHub api/seguir: ' . get_class($e));
    apiError(500, 'No se pudo completar la acción.');
}
