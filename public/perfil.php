<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
$handle = is_string($_GET['u'] ?? null) ? strtolower(trim($_GET['u'])) : (string)$yo['usuario'];
$tab = $_GET['tab'] ?? 'publicaciones';
if (!in_array($tab, ['publicaciones', 'respuestas', 'likes'], true)) $tab = 'publicaciones';

$perfil = null;
$filas = [];
$siguiente = null;
if (preg_match('/\A[a-z0-9_]{3,20}\z/', $handle)) {
    try {
        $pdo = conectarPDO();
        $perfil = obtenerPerfil($pdo, $handle, (int)$yo['id']);
        if ($perfil) {
            $modo = ['publicaciones' => 'usuario', 'respuestas' => 'respuestas', 'likes' => 'likes'][$tab];
            $r = consultarPublicaciones($pdo, (int)$yo['id'], ['modo' => $modo, 'uid' => (int)$perfil['id']]);
            $filas = $r['filas'];
            $siguiente = $r['siguiente'];
        }
    } catch (Throwable $e) {
        error_log('BolsaHub perfil: ' . get_class($e) . ' ' . $e->getMessage());
    }
}
if (!$perfil) http_response_code(404);
$esMio = $perfil && (int)$perfil['id'] === (int)$yo['id'];

abrirApp($yo, $perfil ? (string)$perfil['nombre'] : 'Perfil', 'perfil');
if (!$perfil): ?>
  <div class="vacio"><?= icono('user') ?><p>No encontramos ese perfil.</p><a class="btn btn-sec" href="/inicio.php">Volver al inicio</a></div>
<?php else:
    $al = (int)$perfil['alcistas'];
    $ba = (int)$perfil['bajistas'];
    $tot = $al + $ba;
    $pctAl = $tot > 0 ? (int)round($al / $tot * 100) : 50;
    $unidos = fechaCorta((string)$perfil['creado_en']);
    $base = '/perfil.php?u=' . rawurlencode((string)$perfil['usuario']);
?>
<section class="perfil-cab" style="--av:<?= escapar((string)$perfil['color_avatar']) ?>">
  <div class="perfil-banner" aria-hidden="true"></div>
  <div class="perfil-fila">
    <span class="avatar avatar-xl" style="--av:<?= escapar((string)$perfil['color_avatar']) ?>"><?= escapar(iniciales((string)$perfil['nombre'])) ?></span>
    <div class="perfil-accion">
<?php if ($esMio): ?>
      <a class="btn btn-sec" href="/configuracion.php?seccion=cuenta"><?= icono('sliders') ?> Editar perfil</a>
<?php else: ?>
      <button type="button" class="btn <?= esVerdadero($perfil['lo_sigo']) ? 'btn-sec' : 'btn-primario' ?> btn-seguir" data-seguir="<?= (int)$perfil['id'] ?>" aria-pressed="<?= esVerdadero($perfil['lo_sigo']) ? 'true' : 'false' ?>"><?= esVerdadero($perfil['lo_sigo']) ? 'Siguiendo' : 'Seguir' ?></button>
<?php endif; ?>
    </div>
  </div>
  <h1 class="perfil-nombre"><?= escapar((string)$perfil['nombre']) ?><?php if (esVerdadero($perfil['demo'])): ?> <span class="badge-demo">demo</span><?php endif; ?></h1>
  <p class="perfil-usuario">@<?= escapar((string)$perfil['usuario']) ?></p>
<?php if ($perfil['bio'] !== ''): ?><p class="perfil-bio"><?= escapar((string)$perfil['bio']) ?></p><?php endif; ?>
  <p class="perfil-meta">
<?php if ($perfil['ubicacion'] !== ''): ?><span><?= icono('globe') ?> <?= escapar((string)$perfil['ubicacion']) ?></span><?php endif; ?>
    <span><?= icono('check') ?> En BolsaHub desde <?= escapar($unidos) ?></span>
  </p>
  <dl class="perfil-stats">
    <div><dd><?= (int)$perfil['publicaciones'] ?></dd><dt>Publicaciones</dt></div>
    <div><dd data-seguidores><?= (int)$perfil['seguidores'] ?></dd><dt>Seguidores</dt></div>
    <div><dd><?= (int)$perfil['siguiendo'] ?></dd><dt>Siguiendo</dt></div>
  </dl>
<?php if ($tot > 0): ?>
  <div class="sentimiento-barra" title="Sentimiento de sus publicaciones">
    <div class="sb-etq"><span class="s-alcista"><?= icono('up') ?> Alcista <?= $pctAl ?> %</span><span class="s-bajista">Bajista <?= 100 - $pctAl ?> % <?= icono('down') ?></span></div>
    <div class="sb-pista"><span style="width:<?= $pctAl ?>%"></span></div>
  </div>
<?php endif; ?>
</section>

<div class="tabs tabs-borde" role="tablist">
  <a role="tab" class="tab<?= $tab === 'publicaciones' ? ' activo' : '' ?>" href="<?= escapar($base) ?>">Publicaciones</a>
  <a role="tab" class="tab<?= $tab === 'respuestas' ? ' activo' : '' ?>" href="<?= escapar($base) ?>&amp;tab=respuestas">Respuestas</a>
  <a role="tab" class="tab<?= $tab === 'likes' ? ' activo' : '' ?>" href="<?= escapar($base) ?>&amp;tab=likes">Me gusta</a>
</div>
<section class="feed" data-feed data-modo="<?= escapar($tab === 'publicaciones' ? 'usuario' : $tab) ?>" data-u="<?= escapar((string)$perfil['usuario']) ?>" data-siguiente="<?= $siguiente ?? '' ?>">
<?= listaPublicaciones($filas, $yo, $esMio ? 'Aún no hay nada aquí. ¡Publica tu primera opinión!' : 'Todavía no hay nada para mostrar.') ?>
</section>
<div class="cargar-mas" data-cargar-mas hidden><button class="btn btn-sec" type="button">Cargar más</button></div>
<?php endif;
cerrarApp($yo, 'perfil');
