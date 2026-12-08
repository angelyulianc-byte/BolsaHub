<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
$cat = is_string($_GET['cat'] ?? null) && isset(CATEGORIAS_NOTICIAS[$_GET['cat']]) ? $_GET['cat'] : 'bolsa';

abrirApp($yo, 'Noticias', 'noticias');
?>
<div class="cab-pagina">
  <h1>Noticias</h1>
  <button type="button" class="icono-btn" data-recargar-noticias title="Actualizar" aria-label="Actualizar noticias"><?= icono('refresh') ?></button>
</div>
<div class="tabs tabs-scroll" role="tablist">
<?php foreach (CATEGORIAS_NOTICIAS as $clave => $c): ?>
  <a role="tab" class="tab<?= $cat === $clave ? ' activo' : '' ?>" href="/noticias.php?cat=<?= $clave ?>" data-cat="<?= $clave ?>" aria-selected="<?= $cat === $clave ? 'true' : 'false' ?>"><?= escapar($c['nombre']) ?></a>
<?php endforeach; ?>
</div>
<p class="suave estado-noticias" data-estado-noticias>Buscando las noticias más recientes…</p>
<section class="lista-noticias" data-noticias data-cat="<?= escapar($cat) ?>" aria-live="polite">
  <div class="esqueleto"></div><div class="esqueleto"></div><div class="esqueleto"></div>
</section>
<p class="aviso-legal">Titulares tomados de Google Noticias (RSS público). Cada enlace lleva al medio original. BolsaHub no es responsable de su contenido.</p>
<?php cerrarApp($yo, 'noticias');
