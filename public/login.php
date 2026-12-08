<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

iniciarSesionSegura();
exigirInvitado();

$error = '';
$ident = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $ident = is_string($_POST['identificador'] ?? null) ? trim($_POST['identificador']) : '';
    $clave = is_string($_POST['contrasena'] ?? null) ? $_POST['contrasena'] : '';
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $error = 'El formulario caducó. Inténtalo de nuevo.';
    } elseif ($ident === '' || $clave === '' || strlen($ident) > 150 || strlen($clave) > 72) {
        $error = 'Escribe tu correo o usuario y tu contraseña.';
    } else {
        try {
            $pdo = conectarPDO();
            $llave = mb_strtolower(ltrim($ident, '@'));
            if (loginBloqueado($pdo, $llave)) {
                http_response_code(429);
                $error = 'Demasiados intentos. Espera unos minutos y vuelve a intentarlo.';
            } else {
                $id = verificarCredenciales($pdo, $ident, $clave);
                if ($id === null) {
                    registrarIntentoFallido($pdo, $llave);
                    $error = 'Correo/usuario o contraseña incorrectos.';
                } else {
                    abrirSesion($id);
                    header('Location: /inicio.php', true, 303);
                    exit;
                }
            }
        } catch (Throwable $e) {
            error_log('BolsaHub login: ' . get_class($e) . ' ' . $e->getMessage());
            $error = 'No se pudo conectar con la base de datos. ¿Ejecutaste instalar_windows.bat y está encendido PostgreSQL?';
        }
    }
}

abrirPublico('Iniciar sesión', 'pagina-auth', ['auth.css'], ['grafico.js', 'auth.js']);
?>
<main class="auth" id="contenido">
  <section class="auth-panel" aria-hidden="true">
    <a class="marca" href="/"><?= logoMarca() ?><span>BolsaHub</span></a>
    <div class="auth-arte">
      <canvas data-grafico="linea" width="520" height="260"></canvas>
      <span class="flota f1"><?= icono('up') ?> $BTC +4,2 %</span>
      <span class="flota f2">🐂 Alcista 68 %</span>
      <span class="flota f3"><?= icono('chart') ?> $SPY</span>
    </div>
    <div>
      <h2>Bienvenido de vuelta</h2>
      <p>Tus noticias, tus opiniones y tu comunidad te están esperando.</p>
    </div>
  </section>

  <section class="auth-form">
    <a class="auth-volver" href="/"><?= icono('arrow') ?> Volver al inicio</a>
    <form method="post" action="/login.php" class="form" novalidate>
      <h1>Iniciar sesión</h1>
      <p class="suave">¿Aún no tienes cuenta? <a href="/registro.php">Créala gratis</a></p>
<?php if ($error !== ''): ?>
      <div class="alerta alerta-error" role="alert"><?= escapar($error) ?></div>
<?php endif; ?>
      <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
      <div class="campo">
        <label for="identificador">Correo o usuario</label>
        <input id="identificador" name="identificador" type="text" autocomplete="username" maxlength="150" required autofocus value="<?= escapar($ident) ?>" placeholder="tu@correo.com o @usuario">
      </div>
      <div class="campo">
        <label for="contrasena">Contraseña</label>
        <div class="campo-clave">
          <input id="contrasena" name="contrasena" type="password" autocomplete="current-password" maxlength="72" required placeholder="Tu contraseña">
          <button type="button" class="icono-btn" data-ver-clave aria-label="Mostrar contraseña"><?= icono('eye') ?></button>
        </div>
      </div>
      <button class="btn btn-primario btn-bloque btn-grande" type="submit">Entrar a BolsaHub</button>
    </form>
  </section>
</main>
<?php cerrarPublico();
