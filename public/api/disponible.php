<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/api.php';

// Solo comprueba nombres de usuario (que son públicos). Nunca correos.
apiIniciar('GET', false);
$u = is_string($_GET['usuario'] ?? null) ? strtolower(ltrim(trim($_GET['usuario']), '@')) : '';
if (!preg_match('/\A[a-z0-9_]{3,20}\z/', $u)) apiResponder(200, ['ok' => true, 'valido' => false, 'disponible' => false]);
try {
    apiResponder(200, ['ok' => true, 'valido' => true, 'disponible' => usuarioDisponible(conectarPDO(), $u)]);
} catch (Throwable $e) {
    apiError(503, 'No se pudo comprobar.');
}
