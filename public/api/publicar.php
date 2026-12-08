<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

[$yo, $d] = apiIniciar('POST');
$v = validarPublicacion($d);
if ($v['error'] !== null) apiError(422, $v['error']);
$padre = null;
if (isset($d['padre_id'])) {
    if (!is_int($d['padre_id']) || $d['padre_id'] < 1) apiError(422, 'Publicación original no válida.');
    $padre = $d['padre_id'];
}
try {
    $pdo = conectarPDO();
    $id = crearPublicacion($pdo, (int)$yo['id'], $v['contenido'], $v['sentimiento'], $padre);
    $fila = obtenerPublicacion($pdo, $id, (int)$yo['id']);
    if (!$fila) apiError(500, 'No se pudo leer la publicación creada.');
    apiResponder(201, ['ok' => true, 'id' => $id, 'html' => tarjetaPublicacion($fila, $yo)]);
} catch (InvalidArgumentException $e) {
    apiError(422, $e->getMessage());
} catch (Throwable $e) {
    error_log('BolsaHub api/publicar: ' . get_class($e) . ' ' . $e->getMessage());
    apiError(500, 'No se pudo publicar. Inténtalo de nuevo.');
}
