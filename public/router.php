<?php
declare(strict_types=1);
// Router para el servidor integrado de PHP: sirve archivos estáticos y ocultos los archivos con punto.
$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#(^|/)\.#', $ruta)) { http_response_code(404); exit; }
return false;
