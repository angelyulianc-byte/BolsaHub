<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo línea de comandos.');
}
$raiz = dirname(__DIR__);
require_once $raiz . '/app/config.php';
require_once $raiz . '/app/funciones.php';
require_once $raiz . '/app/conexion.php';

function linea(bool $ok, string $t, string $ayuda = ''): void
{
    echo ($ok ? '  [OK]    ' : '  [FALLA] ') . $t . "\n";
    if (!$ok && $ayuda !== '') echo "          -> $ayuda\n";
}
echo "\n=== Comprobacion de BolsaHub ===\n\n";
linea(version_compare(PHP_VERSION, '8.2.0', '>='), 'PHP ' . PHP_VERSION, 'Se recomienda PHP 8.2 o superior.');
foreach (['pdo_pgsql' => 'Base de datos', 'mbstring' => 'Textos con tildes', 'openssl' => 'Conexiones https (noticias y precios)', 'simplexml' => 'Lectura de noticias (RSS)'] as $e => $para) {
    linea(extension_loaded($e), "Extension $e ($para)", "Quita el ; de extension=$e en php.ini");
}
linea(function_exists('curl_init') || (bool)ini_get('allow_url_fopen'), 'Salida a internet desde PHP', 'Activa extension=curl en php.ini');

$bdOk = false;
try {
    $pdo = conectarPDO();
    $n = (int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $p = (int)$pdo->query('SELECT COUNT(*) FROM publicaciones')->fetchColumn();
    linea(true, "Base de datos: $n usuarios, $p publicaciones");
    $bdOk = true;
} catch (Throwable $e) {
    linea(false, 'Base de datos: ' . $e->getMessage(), 'Ejecuta instalar_windows.bat y enciende PostgreSQL.');
}
$t = microtime(true);
$r = httpGet('https://api.coingecko.com/api/v3/ping', 5);
linea($r !== null, 'Internet / precios de cripto (CoinGecko)' . ($r !== null ? sprintf(' en %.1f s', microtime(true) - $t) : ''), 'Sin conexion, el sitio funciona, pero mostrara los ultimos datos guardados. En Windows puede faltar curl.cainfo u openssl.cafile en php.ini.');
$r = httpGet('https://news.google.com/rss/search?q=bolsa&hl=es-419&gl=CO&ceid=CO:es-419', 6);
linea($r !== null && count(parsearRssSeguro($r)) > 0, 'Noticias (Google Noticias RSS)');
echo "\n";

function parsearRssSeguro(string $xml): array
{
    require_once dirname(__DIR__) . '/app/noticias.php';
    return parsearRss($xml);
}
