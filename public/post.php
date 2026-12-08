<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$post = null;
$respuestas = [];
if ($id !== false && $id !== null) {
    try {
        $pdo = conectarPDO();
        $post = obtenerPublicacion($pdo, (int)$id, (int)$yo['id']);
        if ($post && $post['padre_id'] === null) {
            $respuestas = consultarPublicaciones($pdo, (int)$yo['id'], ['modo' => 'hilo', 'padre' => (int)$id])['filas'];
        }
    } catch (Throwable $e) {
        error_log('BolsaHub post: ' . get_class($e));
    }
}
if (!$post) http_response_code(404);

abrirApp($yo, 'Publicación', 'inicio');
?>
<div class="cab-pagina">
  <a class="icono-btn" href="/inicio.php" data-volver aria-label="Volver"><?= icono('arrow', 'ic-atras') ?></a>
  <h1>Publicación</h1>
</div>
<?php if (!$post): ?>
  <div class="vacio"><?= icono('x') ?><p>Esta publicación no existe o fue eliminada.</p><a class="btn btn-sec" href="/inicio.php">Volver al inicio</a></div>
<?php else: ?>
  <?= tarjetaPublicacion($post, $yo, true) ?>
  <?php if ($post['padre_id'] !== null): ?>
    <div class="nota-hilo"><a href="/post.php?id=<?= (int)$post['padre_id'] ?>">Ver la conversación completa →</a></div>
  <?php endif; ?>
  <?= formularioComponer($yo, (int)$post['id'], 'Escribe tu respuesta…') ?>
  <section class="feed" data-feed data-modo="hilo" aria-label="Respuestas">
    <?= $respuestas ? listaPublicaciones($respuestas, $yo, '') : '<div class="vacio vacio-pequeno"><p>Aún no hay respuestas. ¡Sé el primero!</p></div>' ?>
  </section>
<?php endif; ?>
<?php cerrarApp($yo, 'inicio');
