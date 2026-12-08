<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function apiResponder(int $codigo, array $datos): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiError(int $codigo, string $mensaje): never
{
    apiResponder($codigo, ['ok' => false, 'mensaje' => $mensaje]);
}

/**
 * Prepara un endpoint: método, sesión y (en POST) token CSRF.
 * Devuelve el usuario y los datos JSON recibidos.
 *
 * @return array{0:?array,1:array}
 */
function apiIniciar(string $metodo, bool $requiereSesion = true): array
{
    iniciarSesionSegura();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $metodo) {
        header('Allow: ' . $metodo);
        apiError(405, 'Método no permitido.');
    }
    $usuario = usuarioActual();
    if ($requiereSesion && $usuario === null) {
        apiError(401, 'Debes iniciar sesión.');
    }
    $datos = [];
    if ($metodo === 'POST') {
        if (!csrfValido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            apiError(419, 'Sesión de seguridad vencida. Recarga la página.');
        }
        $cuerpo = file_get_contents('php://input', false, null, 0, 20001);
        if ($cuerpo !== false && $cuerpo !== '') {
            if (strlen($cuerpo) > 20000) apiError(413, 'Solicitud demasiado grande.');
            $json = json_decode($cuerpo, true);
            if (!is_array($json)) apiError(400, 'JSON inválido.');
            $datos = $json;
        }
    }
    return [$usuario, $datos];
}
