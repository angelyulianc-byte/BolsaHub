<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

apiIniciar('GET');
$cat = is_string($_GET['cat'] ?? null) ? $_GET['cat'] : 'bolsa';
if (!isset(CATEGORIAS_NOTICIAS[$cat])) apiError(400, 'Categoría no válida.');
try {
    $r = obtenerNoticias(conectarPDO(), $cat);
    apiResponder(200, ['ok' => true, 'items' => $r['items'], 'en_vivo' => $r['en_vivo'],
        'actualizado' => $r['actualizado'] ? tiempoRelativo($r['actualizado']) : null]);
} catch (Throwable $e) {
    error_log('BolsaHub api/noticias: ' . get_class($e) . ' ' . $e->getMessage());
    apiError(500, 'No se pudieron cargar las noticias.');
}
