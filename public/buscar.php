<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (mb_strlen($q) > 60) $q = mb_substr($q, 0, 60);
$filas = [];
$personas = [];
$siguiente = null;
$aviso = '';
if ($q !== '') {
    try {
        $pdo = conectarPDO();
        $r = consultarPublicaciones($pdo, (int)$yo['id'], ['modo' => 'buscar', 'q' => $q]);
        $filas = $r['filas'];
        $siguiente = $r['siguiente'];
        if ($q[0] !== '$' && $q[0] !== '#') {
            $personas = buscarUsuarios($pdo, $q, (int)$yo['id']);
        }
    } catch (Throwable $e) {
        error_log('BolsaHub buscar: ' . get_class($e) . ' ' . $e->getMessage());
        $aviso = 'No se pudo realizar la búsqueda.';
    }
}
$temas = ['$BTC', '$ETH', '$SPY', '$AAPL', '#etf', '#dividendos', '#cripto', '#macro'];

abrirApp($yo, $q !== '' ? 'Buscar: ' . $q : 'Explorar', 'buscar');
?>
<div class="cab-pagina"><h1>Explorar</h1></div>
<form class="buscador buscador-grande" action="/buscar.php" method="get" role="search">
  <?= icono('search') ?>
  <input type="search" name="q" value="<?= escapar($q) ?>" placeholder="Busca $BTC, #etf, palabras o personas" maxlength="60" aria-label="Buscar" autofocus>
  <button class="btn btn-primario btn-sm" type="submit">Buscar</button>
</form>
<div class="chips chips-tema" aria-label="Temas populares">
<?php foreach ($temas as $t): ?>
  <a class="chip" href="/buscar.php?q=<?= rawurlencode($t) ?>"><?= escapar($t) ?></a>
<?php endforeach; ?>
</div>
<?php if ($aviso !== ''): ?><div class="alerta alerta-error"><?= escapar($aviso) ?></div><?php endif; ?>
<?php if ($q === ''): ?>
  <div class="vacio"><?= icono('search') ?><p>Escribe algo para buscar publicaciones y personas.<br>Prueba con un símbolo como <b>$BTC</b> o una etiqueta como <b>#etf</b>.</p></div>
<?php else: ?>
  <?php if ($personas): ?>
  <h2 class="subtitulo">Personas</h2>
  <?php foreach ($personas as $p): ?>
    <div class="sugerencia sugerencia-linea">
      <?= avatarHtml($p) ?>
      <div class="usuario-datos"><strong><?= escapar((string)$p['nombre']) ?></strong><small>@<?= escapar((string)$p['usuario']) ?></small></div>
      <?php if ((int)$p['id'] !== (int)$yo['id']): ?>
      <button type="button" class="btn btn-sm btn-seguir" data-seguir="<?= (int)$p['id'] ?>" aria-pressed="<?= esVerdadero($p['lo_sigo']) ? 'true' : 'false' ?>"><?= esVerdadero($p['lo_sigo']) ? 'Siguiendo' : 'Seguir' ?></button>
      <?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
  <h2 class="subtitulo">Publicaciones</h2>
  <section class="feed" data-feed data-modo="buscar" data-q="<?= escapar($q) ?>" data-siguiente="<?= $siguiente ?? '' ?>">
    <?= listaPublicaciones($filas, $yo, 'No encontramos publicaciones con “' . $q . '”.') ?>
  </section>
  <div class="cargar-mas" data-cargar-mas hidden><button class="btn btn-sec" type="button">Cargar más</button></div>
<?php endif; ?>
<?php cerrarApp($yo, 'buscar');
