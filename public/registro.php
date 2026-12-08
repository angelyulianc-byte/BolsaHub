<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

iniciarSesionSegura();
exigirInvitado();

$errores = [];
$v = ['nombre' => '', 'usuario' => '', 'correo' => ''];
$aviso = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $aviso = 'El formulario caducó. Inténtalo de nuevo.';
    } else {
        $r = validarRegistro($_POST);
        $v = $r['valores'];
        $errores = $r['errores'];
        if (!$errores) {
            try {
                $pdo = conectarPDO();
                $res = registrarUsuario($pdo, $v);
                if (isset($res['errores'])) {
                    $errores = $res['errores'];
                } else {
                    abrirSesion($res['id']);
                    header('Location: /inicio.php?bienvenida=1', true, 303);
                    exit;
                }
            } catch (Throwable $e) {
                error_log('BolsaHub registro: ' . get_class($e) . ' ' . $e->getMessage());
                $aviso = 'No se pudo crear la cuenta. Revisa que PostgreSQL esté encendido y que ejecutaste instalar_windows.bat.';
            }
        }
    }
}
$v = array_intersect_key($v, ['nombre' => 1, 'usuario' => 1, 'correo' => 1]) + ['nombre' => '', 'usuario' => '', 'correo' => ''];

function errorCampo(array $errores, string $c): string
{
    return isset($errores[$c]) ? '<small class="error-campo" role="alert">' . escapar($errores[$c]) . '</small>' : '';
}

abrirPublico('Crear cuenta', 'pagina-auth', ['auth.css'], ['grafico.js', 'auth.js']);
?>
<main class="auth" id="contenido">
  <section class="auth-panel" aria-hidden="true">
    <a class="marca" href="/"><?= logoMarca() ?><span>BolsaHub</span></a>
    <div class="auth-arte">
      <canvas data-grafico="linea" width="520" height="260"></canvas>
      <span class="flota f1"><?= icono('news') ?> Noticias en vivo</span>
      <span class="flota f2">🐻 Bajista 32 %</span>
      <span class="flota f3"><?= icono('users') ?> Comunidad</span>
    </div>
    <div>
      <h2>Únete a la conversación</h2>
      <p>Comparte tu punto de vista, sigue a otros inversionistas y entérate antes que nadie.</p>
    </div>
  </section>

  <section class="auth-form">
    <a class="auth-volver" href="/"><?= icono('arrow') ?> Volver al inicio</a>
    <form method="post" action="/registro.php" class="form" novalidate data-registro>
      <h1>Crea tu cuenta</h1>
      <p class="suave">¿Ya tienes cuenta? <a href="/login.php">Inicia sesión</a></p>
<?php if ($aviso !== ''): ?>
      <div class="alerta alerta-error" role="alert"><?= escapar($aviso) ?></div>
<?php endif; ?>
      <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
      <div class="campo<?= isset($errores['nombre']) ? ' con-error' : '' ?>">
        <label for="nombre">Nombre completo</label>
        <input id="nombre" name="nombre" type="text" autocomplete="name" maxlength="60" required value="<?= escapar($v['nombre']) ?>" placeholder="Ej.: Ángel Rodríguez">
        <?= errorCampo($errores, 'nombre') ?>
      </div>
      <div class="campo<?= isset($errores['usuario']) ? ' con-error' : '' ?>">
        <label for="usuario">Nombre de usuario</label>
        <div class="campo-prefijo"><span>@</span><input id="usuario" name="usuario" type="text" autocomplete="username" maxlength="20" required pattern="[a-z0-9_]{3,20}" value="<?= escapar($v['usuario']) ?>" placeholder="tu_usuario" data-usuario></div>
        <small class="ayuda" data-ayuda-usuario>3 a 20 caracteres: letras minúsculas, números o _</small>
        <?= errorCampo($errores, 'usuario') ?>
      </div>
      <div class="campo<?= isset($errores['correo']) ? ' con-error' : '' ?>">
        <label for="correo">Correo electrónico</label>
        <input id="correo" name="correo" type="email" autocomplete="email" maxlength="150" required value="<?= escapar($v['correo']) ?>" placeholder="tu@correo.com">
        <?= errorCampo($errores, 'correo') ?>
      </div>
      <div class="campo<?= isset($errores['contrasena']) ? ' con-error' : '' ?>">
        <label for="contrasena">Contraseña</label>
        <div class="campo-clave">
          <input id="contrasena" name="contrasena" type="password" autocomplete="new-password" maxlength="72" required placeholder="Mínimo 8 caracteres, con letras y números" data-nueva-clave>
          <button type="button" class="icono-btn" data-ver-clave aria-label="Mostrar contraseña"><?= icono('eye') ?></button>
        </div>
        <div class="fuerza" data-fuerza aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        <small class="ayuda" data-ayuda-clave>Usa letras y números. Cuanto más larga, mejor.</small>
        <?= errorCampo($errores, 'contrasena') ?>
      </div>
      <div class="campo<?= isset($errores['confirmar']) ? ' con-error' : '' ?>">
        <label for="confirmar">Repite la contraseña</label>
        <input id="confirmar" name="confirmar" type="password" autocomplete="new-password" maxlength="72" required placeholder="Escríbela otra vez" data-confirmar>
        <?= errorCampo($errores, 'confirmar') ?>
      </div>
      <label class="check<?= isset($errores['acepto']) ? ' con-error' : '' ?>">
        <input type="checkbox" name="acepto" value="1" required>
        <span>Entiendo que BolsaHub es un foro de opiniones y <strong>no ofrece asesoría financiera</strong>.</span>
      </label>
      <?= errorCampo($errores, 'acepto') ?>
      <button class="btn btn-primario btn-bloque btn-grande" type="submit">Crear mi cuenta</button>
    </form>
  </section>
</main>
<?php cerrarPublico();
