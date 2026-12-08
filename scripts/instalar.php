<?php
declare(strict_types=1);

/**
 * Instalador de BolsaHub (solo línea de comandos).
 * Crea el usuario y la base de datos, las tablas, los permisos y el archivo credenciales.local.php.
 * Se puede ejecutar varias veces: no borra datos.
 *
 * Uso: php scripts/instalar.php [--demo=s|n] [--host=..] [--puerto=..] [--admin=..] [--clave=..]
 * (sin argumentos, pregunta todo paso a paso)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo línea de comandos.');
}
$raiz = dirname(__DIR__);
require_once $raiz . '/app/config.php';
require_once $raiz . '/app/funciones.php';
require_once $raiz . '/app/demo.php';

$args = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $a, $m)) $args[$m[1]] = $m[2];
}
function pedir(string $texto, string $defecto = '', ?string $arg = null): string
{
    global $args;
    if ($arg !== null && isset($args[$arg])) return $args[$arg];
    echo $texto . ($defecto !== '' ? " [$defecto]" : '') . ': ';
    $l = fgets(STDIN);
    $l = $l === false ? '' : trim($l);
    return $l !== '' ? $l : $defecto;
}
function paso(string $t): void { echo "  [OK] $t\n"; }
function falla(string $t): never { fwrite(STDERR, "\n  [ERROR] $t\n\n"); exit(1); }

echo "\n==============================================\n  BolsaHub - Instalacion de la base de datos\n==============================================\n\n";
if (!extension_loaded('pdo_pgsql')) {
    falla("PHP no tiene la extension pdo_pgsql.\n  Abre C:\\php85\\php.ini y quita el ; de la linea:  extension=pdo_pgsql");
}

$host = pedir('Servidor de PostgreSQL', '127.0.0.1', 'host');
$puerto = pedir('Puerto', '5432', 'puerto');
$admin = pedir('Usuario administrador de PostgreSQL', 'postgres', 'admin');
$clave = pedir('Contrasena de ese usuario (se vera al escribirla)', '', 'clave');
$bd = 'bolsahub';
$rol = 'bolsahub_app';
if (!preg_match('/^[0-9]{2,5}$/', $puerto) || !preg_match('/^[A-Za-z0-9_.\-]+$/', $host) || !preg_match('/^[A-Za-z0-9_]+$/', $admin)) {
    falla('Servidor, puerto o usuario con caracteres no validos.');
}

$opciones = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
try {
    $pg = new PDO("pgsql:host=$host;port=$puerto;dbname=postgres", $admin, $clave, $opciones);
} catch (PDOException $e) {
    falla("No se pudo conectar a PostgreSQL ($host:$puerto).\n  Revisa que el servicio este encendido y que la contrasena sea correcta.\n  Detalle: " . $e->getMessage());
}
paso('Conexion con PostgreSQL');

// Contrasena del usuario de la web: se reutiliza si ya existe el archivo, si no se genera una nueva.
$archivoCred = $raiz . '/app/credenciales.local.php';
$passApp = null;
if (is_file($archivoCred)) {
    $prev = require $archivoCred;
    if (is_array($prev) && isset($prev['contrasena']) && is_string($prev['contrasena']) && preg_match('/^[a-f0-9]{32}$/', $prev['contrasena'])) {
        $passApp = $prev['contrasena'];
    }
}
$passApp ??= bin2hex(random_bytes(16));

$existe = $pg->prepare('SELECT 1 FROM pg_roles WHERE rolname = :r');
$existe->execute([':r' => $rol]);
$q = $pg->quote($passApp);
if ($existe->fetchColumn()) {
    $pg->exec("ALTER ROLE $rol LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD $q");
    paso("Usuario $rol actualizado");
} else {
    $pg->exec("CREATE ROLE $rol LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD $q");
    paso("Usuario $rol creado");
}

$existe = $pg->prepare('SELECT 1 FROM pg_database WHERE datname = :d');
$existe->execute([':d' => $bd]);
if (!$existe->fetchColumn()) {
    try {
        $pg->exec("CREATE DATABASE $bd ENCODING 'UTF8' TEMPLATE template0");
    } catch (PDOException $e) {
        $pg->exec("CREATE DATABASE $bd"); // si el locale de Windows no admite template0
    }
    paso("Base de datos $bd creada");
} else {
    paso("Base de datos $bd ya existia (no se borra nada)");
}

$db = new PDO("pgsql:host=$host;port=$puerto;dbname=$bd", $admin, $clave, $opciones);
foreach (['01_tablas.sql' => 'Tablas creadas', '02_permisos.sql' => 'Permisos aplicados'] as $archivo => $msg) {
    $sql = file_get_contents($raiz . '/database/' . $archivo);
    if ($sql === false) falla("No se pudo leer database/$archivo");
    $db->exec($sql);
    paso($msg);
}

$demo = strtolower(pedir('Cargar publicaciones de demostracion? (s/n)', 's', 'demo'));
if ($demo === 's' || $demo === 'si') {
    echo cargarDemo($db) ? "  [OK] Datos de demostracion cargados (6 cuentas ficticias)\n" : "  [OK] Los datos de demostracion ya estaban cargados\n";
}

$contenido = "<?php\ndeclare(strict_types=1);\n\n// Generado por instalar_windows.bat. NO se sube a GitHub ni se comparte.\nreturn "
    . var_export(['host' => $host, 'puerto' => $puerto, 'bd' => $bd, 'usuario' => $rol, 'contrasena' => $passApp], true) . ";\n";
if (file_put_contents($archivoCred, $contenido, LOCK_EX) === false) {
    falla('No se pudo escribir app/credenciales.local.php (revisa permisos de la carpeta).');
}
paso('Archivo app/credenciales.local.php creado');

try {
    $app = new PDO("pgsql:host=$host;port=$puerto;dbname=$bd", $rol, $passApp, $opciones);
    $n = (int)$app->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    paso("Prueba como $rol: conexion correcta ($n usuarios registrados)");
} catch (PDOException $e) {
    falla('La prueba con el usuario de la web fallo: ' . $e->getMessage());
}

echo "\n  Listo. Ahora abre  iniciar_windows.bat  y entra a http://localhost:8000\n\n";
