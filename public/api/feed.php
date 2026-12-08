<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

[$yo] = apiIniciar('GET');
$modo = (string)($_GET['modo'] ?? 'global');
if (!in_array($modo, ['global', 'siguiendo', 'usuario', 'respuestas', 'likes', 'buscar'], true)) {
    apiError(400, 'Modo no válido.');
}
try {
    $pdo = conectarPDO();
    $f = ['modo' => $modo, 'antes' => (int)($_GET['antes'] ?? 0)];
    if (in_array($modo, ['usuario', 'respuestas', 'likes'], true)) {
        $handle = is_string($_GET['u'] ?? null) ? strtolower($_GET['u']) : '';
        if (!preg_match('/\A[a-z0-9_]{3,20}\z/', $handle)) apiError(400, 'Usuario no válido.');
        $perfil = obtenerPerfil($pdo, $handle, (int)$yo['id']);
        if (!$perfil) apiError(404, 'Usuario no encontrado.');
        $f['uid'] = (int)$perfil['id'];
    }
    if ($modo === 'buscar') {
        $f['q'] = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
    }
    $r = consultarPublicaciones($pdo, (int)$yo['id'], $f);
    $html = '';
    foreach ($r['filas'] as $fila) $html .= tarjetaPublicacion($fila, $yo);
    apiResponder(200, ['ok' => true, 'html' => $html, 'siguiente' => $r['siguiente']]);
} catch (Throwable $e) {
    error_log('BolsaHub api/feed: ' . get_class($e) . ' ' . $e->getMessage());
    apiError(500, 'No se pudieron cargar las publicaciones.');
}
