<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/** Conexión PDO reutilizable. Las credenciales viven en app/credenciales.local.php (no se sube a GitHub). */
function conectarPDO(): PDO
{
    static $conexion = null;
    if ($conexion instanceof PDO) {
        return $conexion;
    }
    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('Falta la extensión pdo_pgsql en PHP.');
    }
    $archivo = __DIR__ . '/credenciales.local.php';
    if (!is_file($archivo)) {
        throw new RuntimeException('Falta app/credenciales.local.php. Ejecuta instalar_windows.bat.');
    }
    $d = require $archivo;
    foreach (['host', 'puerto', 'bd', 'usuario', 'contrasena'] as $k) {
        if (!is_array($d) || !isset($d[$k]) || !is_string($d[$k]) || $d[$k] === '') {
            throw new RuntimeException('credenciales.local.php está incompleto.');
        }
    }
    $dsn = 'pgsql:host=' . $d['host'] . ';port=' . $d['puerto'] . ';dbname=' . $d['bd'];
    $conexion = new PDO($dsn, $d['usuario'], $d['contrasena'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $conexion;
}
