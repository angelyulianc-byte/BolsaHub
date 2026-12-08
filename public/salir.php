<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

iniciarSesionSegura();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Cerrar sesión requiere POST.');
}
if (!csrfValido($_POST['csrf'] ?? null)) {
    http_response_code(419);
    exit('Solicitud no válida. Vuelve a la página anterior y repite la acción.');
}
cerrarSesionLocal();
header('Location: /?salida=1', true, 303);
exit;
