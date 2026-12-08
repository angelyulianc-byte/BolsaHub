<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
$tab = ($_GET['tab'] ?? 'parati') === 'siguiendo' ? 'siguiendo' : 'parati';
$modo = $tab === 'siguiendo' ? 'siguiendo' : 'global';
$filas = [];
$siguiente = null;
$aviso = '';
try {
    $r = consultarPublicaciones(conectarPDO(), (int)$yo['id'], ['modo' => $modo]);
    $filas = $r['filas'];
    $siguiente = $r['siguiente'];
} catch (Throwable $e) {
    error_log('BolsaHub inicio: ' . get_class($e) . ' ' . $e->getMessage());
    $aviso = 'No se pudieron cargar las publicaciones. Revisa PostgreSQL.';
}

abrirApp($yo, 'Inicio', 'inicio');
?>
<div class="cab-pagina">
  <h1>Inicio</h1>
  <div class="tabs" role="tablist">
    <a role="tab" class="tab<?= $tab === 'parati' ? ' activo' : '' ?>" href="/inicio.php" aria-selected="<?= $tab === 'parati' ? 'true' : 'false' ?>">Para ti</a>
    <a role="tab" class="tab<?= $tab === 'siguiendo' ? ' activo' : '' ?>" href="/inicio.php?tab=siguiendo" aria-selected="<?= $tab === 'siguiendo' ? 'true' : 'false' ?>">Siguiendo</a>
  </div>
</div>
<?php if (isset($_GET['bienvenida'])): ?>
<div class="bienvenida">
  <h2>¡Bienvenido a BolsaHub, <?= escapar(explode(' ', (string)$yo['nombre'])[0]) ?>! 🎉</h2>
  <p>Tu cuenta está lista. Escribe tu primera opinión, sigue a otras personas y personaliza todo en <a href="/configuracion.php">Configuración</a>.</p>
</div>
<?php endif; ?>
<?= formularioComponer($yo) ?>
<?php if ($aviso !== ''): ?><div class="alerta alerta-error"><?= escapar($aviso) ?></div><?php endif; ?>
<section class="feed" data-feed data-modo="<?= escapar($modo) ?>" data-siguiente="<?= $siguiente ?? '' ?>" aria-label="Publicaciones">
<?= listaPublicaciones($filas, $yo, $tab === 'siguiendo' ? 'Aún no sigues a nadie con publicaciones. Descubre personas en “A quién seguir”.' : 'Todavía no hay publicaciones. ¡Escribe la primera!') ?>
</section>
<div class="cargar-mas" data-cargar-mas hidden><button class="btn btn-sec" type="button">Cargar más</button></div>
<?php cerrarApp($yo, 'inicio');
