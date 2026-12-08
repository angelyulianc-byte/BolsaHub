<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
$seccion = in_array($_GET['seccion'] ?? '', ['apariencia', 'cuenta', 'seguridad'], true) ? $_GET['seccion'] : 'apariencia';
$mensaje = '';
$errores = [];
$tipoMensaje = 'ok';
$valores = ['nombre' => (string)$yo['nombre'], 'bio' => (string)$yo['bio'], 'ubicacion' => (string)$yo['ubicacion'], 'color_avatar' => (string)$yo['color_avatar']];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $accion = $_POST['accion'] ?? '';
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $mensaje = 'El formulario caducó. Inténtalo de nuevo.';
        $tipoMensaje = 'error';
    } elseif ($accion === 'perfil') {
        $seccion = 'cuenta';
        $r = validarPerfil($_POST);
        $valores = $r['valores'];
        $errores = $r['errores'];
        if (!$errores) {
            try {
                actualizarPerfil(conectarPDO(), (int)$yo['id'], $valores);
                header('Location: /configuracion.php?seccion=cuenta&ok=1', true, 303);
                exit;
            } catch (Throwable $e) {
                error_log('BolsaHub perfil: ' . get_class($e));
                $mensaje = 'No se pudo guardar el perfil.';
                $tipoMensaje = 'error';
            }
        }
    } elseif ($accion === 'clave') {
        $seccion = 'seguridad';
        $actual = is_string($_POST['actual'] ?? null) ? $_POST['actual'] : '';
        $nueva = is_string($_POST['nueva'] ?? null) ? $_POST['nueva'] : '';
        $conf = is_string($_POST['confirmar'] ?? null) ? $_POST['confirmar'] : '';
        if ($nueva !== $conf) {
            $errores['confirmar'] = 'Las contraseñas no coinciden.';
        } else {
            try {
                $e = cambiarContrasena(conectarPDO(), (int)$yo['id'], $actual, $nueva);
                if ($e !== null) {
                    $errores['nueva'] = $e;
                } else {
                    session_regenerate_id(true);
                    header('Location: /configuracion.php?seccion=seguridad&ok=1', true, 303);
                    exit;
                }
            } catch (Throwable $e) {
                error_log('BolsaHub clave: ' . get_class($e));
                $mensaje = 'No se pudo cambiar la contraseña.';
                $tipoMensaje = 'error';
            }
        }
    }
} elseif (isset($_GET['ok'])) {
    $mensaje = $seccion === 'seguridad' ? 'Contraseña actualizada.' : 'Cambios guardados.';
}

$p = prefsDe($yo);
function errCampo(array $e, string $c): string
{
    return isset($e[$c]) ? '<small class="error-campo" role="alert">' . escapar($e[$c]) . '</small>' : '';
}

abrirApp($yo, 'Configuración', 'configuracion');
?>
<div class="cab-pagina"><h1>Configuración</h1></div>
<div class="tabs" role="tablist">
  <a role="tab" class="tab<?= $seccion === 'apariencia' ? ' activo' : '' ?>" href="/configuracion.php">Apariencia</a>
  <a role="tab" class="tab<?= $seccion === 'cuenta' ? ' activo' : '' ?>" href="/configuracion.php?seccion=cuenta">Perfil</a>
  <a role="tab" class="tab<?= $seccion === 'seguridad' ? ' activo' : '' ?>" href="/configuracion.php?seccion=seguridad">Seguridad</a>
</div>
<?php if ($mensaje !== ''): ?><div class="alerta <?= $tipoMensaje === 'ok' ? 'alerta-ok' : 'alerta-error' ?>" role="status"><?= escapar($mensaje) ?></div><?php endif; ?>

<?php if ($seccion === 'apariencia'): ?>
<section class="ajustes" data-ajustes>
  <div class="ajuste">
    <h2>Tema</h2>
    <div class="segmentos" role="radiogroup" aria-label="Tema">
      <label><input type="radio" name="tema" value="claro"<?= $p['tema'] === 'claro' ? ' checked' : '' ?>><span><?= icono('sun') ?> Claro</span></label>
      <label><input type="radio" name="tema" value="oscuro"<?= $p['tema'] === 'oscuro' ? ' checked' : '' ?>><span><?= icono('moon') ?> Oscuro</span></label>
      <label><input type="radio" name="tema" value="sistema"<?= $p['tema'] === 'sistema' ? ' checked' : '' ?>><span><?= icono('phone') ?> Automático</span></label>
    </div>
  </div>
  <div class="ajuste">
    <h2>Color principal</h2>
    <div class="colores" role="radiogroup" aria-label="Color principal">
<?php foreach (COLORES_ACENTO as $hex => $nombre): ?>
      <label class="color" title="<?= escapar($nombre) ?>"><input type="radio" name="acento" value="<?= $hex ?>"<?= $p['acento'] === $hex ? ' checked' : '' ?>><span style="--c:<?= $hex ?>"><?= icono('check') ?></span><em class="sr-only"><?= escapar($nombre) ?></em></label>
<?php endforeach; ?>
      <label class="color color-libre" title="Elegir otro color"><input type="color" name="acento-libre" value="<?= escapar($p['acento']) ?>" aria-label="Elegir un color personalizado"><span>+</span></label>
    </div>
  </div>
  <div class="ajuste">
    <h2>Tamaño de letra <output data-salida-tamano><?= (int)$p['tamano'] ?> px</output></h2>
    <div class="deslizador">
      <small aria-hidden="true">A</small>
      <input type="range" name="tamano" min="13" max="22" step="1" value="<?= (int)$p['tamano'] ?>" aria-label="Tamaño de letra">
      <big aria-hidden="true">A</big>
    </div>
  </div>
  <div class="ajuste">
    <h2>Tipo de letra</h2>
    <div class="segmentos" role="radiogroup" aria-label="Tipo de letra">
      <label><input type="radio" name="fuente" value="moderna"<?= $p['fuente'] === 'moderna' ? ' checked' : '' ?>><span class="f-moderna">Moderna</span></label>
      <label><input type="radio" name="fuente" value="clasica"<?= $p['fuente'] === 'clasica' ? ' checked' : '' ?>><span class="f-clasica">Clásica</span></label>
      <label><input type="radio" name="fuente" value="mono"<?= $p['fuente'] === 'mono' ? ' checked' : '' ?>><span class="f-mono">Mono</span></label>
    </div>
  </div>
  <div class="ajuste ajuste-fila">
    <div><h2>Animaciones</h2><p class="suave">Desactívalas si prefieres una interfaz más estática.</p></div>
    <label class="interruptor"><input type="checkbox" name="animaciones"<?= $p['animaciones'] ? ' checked' : '' ?>><span></span><em class="sr-only">Animaciones</em></label>
  </div>
  <div class="ajuste ajuste-fila">
    <div><h2>Vista compacta</h2><p class="suave">Muestra más publicaciones en pantalla.</p></div>
    <label class="interruptor"><input type="checkbox" name="compacto"<?= $p['compacto'] ? ' checked' : '' ?>><span></span><em class="sr-only">Vista compacta</em></label>
  </div>
  <div class="ajuste">
    <h2>Vista previa</h2>
    <div class="vista-previa">
      <article class="post">
        <span class="avatar" style="--av:<?= escapar((string)$yo['color_avatar']) ?>"><?= escapar(iniciales((string)$yo['nombre'])) ?></span>
        <div class="post-cuerpo">
          <header class="post-cab"><span class="post-nombre"><?= escapar((string)$yo['nombre']) ?></span><span class="post-usuario">@<?= escapar((string)$yo['usuario']) ?></span><span class="punto">·</span><time>ahora</time><?= pastillaSentimiento('alcista') ?></header>
          <div class="post-texto">Así se verán tus publicaciones. Los cambios se guardan solos. <a class="cashtag" href="#" tabindex="-1">$BTC</a> <a class="hashtag" href="#" tabindex="-1">#inversion</a></div>
        </div>
      </article>
    </div>
  </div>
  <p class="suave" data-estado-ajustes aria-live="polite">Los cambios se guardan automáticamente.</p>
</section>

<?php elseif ($seccion === 'cuenta'): ?>
<form class="form form-config" method="post" action="/configuracion.php?seccion=cuenta" novalidate>
  <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
  <input type="hidden" name="accion" value="perfil">
  <div class="campo<?= isset($errores['nombre']) ? ' con-error' : '' ?>">
    <label for="nombre">Nombre</label>
    <input id="nombre" name="nombre" maxlength="60" required value="<?= escapar($valores['nombre']) ?>">
    <?= errCampo($errores, 'nombre') ?>
  </div>
  <div class="campo">
    <label for="usuario-ro">Usuario</label>
    <input id="usuario-ro" value="@<?= escapar((string)$yo['usuario']) ?>" disabled>
    <small class="ayuda">El usuario y el correo (<?= escapar((string)$yo['correo']) ?>) no se pueden cambiar.</small>
  </div>
  <div class="campo<?= isset($errores['bio']) ? ' con-error' : '' ?>">
    <label for="bio">Biografía</label>
    <textarea id="bio" name="bio" rows="3" maxlength="160" placeholder="Cuéntanos qué inviertes o qué te interesa"><?= escapar($valores['bio']) ?></textarea>
    <?= errCampo($errores, 'bio') ?>
  </div>
  <div class="campo<?= isset($errores['ubicacion']) ? ' con-error' : '' ?>">
    <label for="ubicacion">Ubicación</label>
    <input id="ubicacion" name="ubicacion" maxlength="40" value="<?= escapar($valores['ubicacion']) ?>" placeholder="Ej.: Cúcuta, Colombia">
    <?= errCampo($errores, 'ubicacion') ?>
  </div>
  <div class="campo">
    <label>Color de tu avatar</label>
    <div class="colores" role="radiogroup" aria-label="Color del avatar">
<?php foreach (COLORES_ACENTO as $hex => $nombre): ?>
      <label class="color" title="<?= escapar($nombre) ?>"><input type="radio" name="color_avatar" value="<?= $hex ?>"<?= strtolower($valores['color_avatar']) === $hex ? ' checked' : '' ?>><span style="--c:<?= $hex ?>"><?= icono('check') ?></span><em class="sr-only"><?= escapar($nombre) ?></em></label>
<?php endforeach; ?>
    </div>
    <?= errCampo($errores, 'color_avatar') ?>
  </div>
  <button class="btn btn-primario" type="submit">Guardar cambios</button>
</form>

<?php else: ?>
<form class="form form-config" method="post" action="/configuracion.php?seccion=seguridad" novalidate>
  <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
  <input type="hidden" name="accion" value="clave">
  <div class="campo">
    <label for="actual">Contraseña actual</label>
    <input id="actual" name="actual" type="password" autocomplete="current-password" maxlength="72" required>
  </div>
  <div class="campo<?= isset($errores['nueva']) ? ' con-error' : '' ?>">
    <label for="nueva">Contraseña nueva</label>
    <input id="nueva" name="nueva" type="password" autocomplete="new-password" maxlength="72" required>
    <small class="ayuda">Mínimo 8 caracteres, con letras y números.</small>
    <?= errCampo($errores, 'nueva') ?>
  </div>
  <div class="campo<?= isset($errores['confirmar']) ? ' con-error' : '' ?>">
    <label for="confirmar">Repite la contraseña nueva</label>
    <input id="confirmar" name="confirmar" type="password" autocomplete="new-password" maxlength="72" required>
    <?= errCampo($errores, 'confirmar') ?>
  </div>
  <button class="btn btn-primario" type="submit">Cambiar contraseña</button>
</form>
<?php endif; ?>
<?php cerrarApp($yo, 'configuracion', false);
