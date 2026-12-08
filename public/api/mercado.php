<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

// Datos públicos (también los usa la página de inicio). No requiere sesión.
apiIniciar('GET', false);
try {
    $r = obtenerMercado(conectarPDO());
    $r['hace'] = $r['actualizado'] ? tiempoRelativo((string)$r['actualizado']) : null;
    apiResponder(200, ['ok' => true] + $r);
} catch (Throwable $e) {
    error_log('BolsaHub api/mercado: ' . get_class($e) . ' ' . $e->getMessage());
    apiError(503, 'Precios no disponibles por ahora.');
}
