<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

[$yo, $d] = apiIniciar('POST');
if (!isset($d['id']) || !is_int($d['id']) || $d['id'] < 1) apiError(422, 'Publicación no válida.');
try {
    $r = alternarLike(conectarPDO(), (int)$yo['id'], $d['id']);
    apiResponder(200, ['ok' => true] + $r);
} catch (InvalidArgumentException $e) {
    apiError(404, $e->getMessage());
} catch (Throwable $e) {
    error_log('BolsaHub api/like: ' . get_class($e));
    apiError(500, 'No se pudo registrar tu me gusta.');
}
