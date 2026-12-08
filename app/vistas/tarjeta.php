<?php
declare(strict_types=1);

function avatarHtml(array $u, string $extra = ''): string
{
    return '<a class="avatar ' . escapar($extra) . '" href="/perfil.php?u=' . escapar((string)$u['usuario'])
        . '" style="--av:' . escapar((string)$u['color_avatar']) . '" aria-label="Perfil de ' . escapar((string)$u['nombre']) . '">'
        . escapar(iniciales((string)$u['nombre'])) . '</a>';
}

function pastillaSentimiento(string $s): string
{
    return match ($s) {
        'alcista' => '<span class="pill s-alcista">' . icono('up') . 'Alcista</span>',
        'bajista' => '<span class="pill s-bajista">' . icono('down') . 'Bajista</span>',
        default => '',
    };
}

/** HTML de una publicación. Se usa tanto en las páginas como en las respuestas de la API. */
function tarjetaPublicacion(array $p, array $yo, bool $detalle = false): string
{
    $mio = (int)$p['uid'] === (int)$yo['id'];
    $liked = esVerdadero($p['mi_like']);
    $id = (int)$p['id'];
    ob_start();
    ?>
<article class="post<?= $detalle ? ' post-detalle' : '' ?>" data-id="<?= $id ?>" data-url="/post.php?id=<?= $id ?>">
  <?= avatarHtml($p) ?>
  <div class="post-cuerpo">
    <header class="post-cab">
      <a class="post-nombre" href="/perfil.php?u=<?= escapar((string)$p['usuario']) ?>"><?= escapar((string)$p['nombre']) ?></a>
      <?php if (esVerdadero($p['demo'])): ?><span class="badge-demo" title="Cuenta de demostración">demo</span><?php endif; ?>
      <span class="post-usuario">@<?= escapar((string)$p['usuario']) ?></span>
      <span class="punto">·</span>
      <time datetime="<?= escapar((string)$p['creado_en']) ?>" title="<?= escapar(fechaLarga((string)$p['creado_en'])) ?>"><?= escapar(tiempoRelativo((string)$p['creado_en'])) ?></time>
      <?= pastillaSentimiento((string)$p['sentimiento']) ?>
    </header>
    <?php if (!empty($p['padre_usuario'])): ?>
      <div class="post-resp">En respuesta a <a href="/perfil.php?u=<?= escapar((string)$p['padre_usuario']) ?>">@<?= escapar((string)$p['padre_usuario']) ?></a></div>
    <?php endif; ?>
    <div class="post-texto"><?= enriquecerTexto((string)$p['contenido']) ?></div>
    <footer class="post-acciones">
      <a class="accion" href="/post.php?id=<?= $id ?>#responder" aria-label="Responder"><?= icono('comment') ?><span><?= (int)$p['respuestas'] ?></span></a>
      <button type="button" class="accion accion-like<?= $liked ? ' activo' : '' ?>" data-accion="like" aria-pressed="<?= $liked ? 'true' : 'false' ?>" aria-label="Me gusta"><?= icono('heart') ?><span data-n><?= (int)$p['likes'] ?></span></button>
      <button type="button" class="accion" data-accion="compartir" aria-label="Copiar enlace"><?= icono('link') ?></button>
      <?php if ($mio): ?>
        <button type="button" class="accion accion-borrar" data-accion="eliminar" aria-label="Eliminar publicación"><?= icono('trash') ?></button>
      <?php endif; ?>
    </footer>
  </div>
</article>
    <?php
    return (string)ob_get_clean();
}

/** Lista de tarjetas (o mensaje vacío). */
function listaPublicaciones(array $filas, array $yo, string $vacio): string
{
    if (!$filas) {
        return '<div class="vacio">' . icono('chart') . '<p>' . escapar($vacio) . '</p></div>';
    }
    $html = '';
    foreach ($filas as $f) $html .= tarjetaPublicacion($f, $yo);
    return $html;
}

/** Formulario para publicar o responder. */
function formularioComponer(array $yo, ?int $padreId = null, string $placeholder = '¿Qué opinas del mercado hoy?'): string
{
    $max = MAX_PUBLICACION;
    ob_start();
    ?>
<form class="componer" data-componer data-max="<?= $max ?>"<?= $padreId ? ' data-padre="' . $padreId . '"' : '' ?> id="<?= $padreId ? 'responder' : 'componer' ?>">
  <?= avatarHtml($yo) ?>
  <div class="componer-campos">
    <label class="sr-only" for="txt-<?= $padreId ?: 'nuevo' ?>">Escribe tu opinión</label>
    <textarea id="txt-<?= $padreId ?: 'nuevo' ?>" name="contenido" rows="2" maxlength="<?= $max ?>" placeholder="<?= escapar($placeholder) ?>" required></textarea>
    <div class="componer-barra">
      <div class="chips" aria-label="Insertar etiqueta">
        <button type="button" class="chip" data-insertar="$BTC">$BTC</button>
        <button type="button" class="chip" data-insertar="$ETH">$ETH</button>
        <button type="button" class="chip" data-insertar="$SPY">$SPY</button>
        <button type="button" class="chip" data-insertar="#opinion">#opinion</button>
      </div>
      <fieldset class="sentimiento">
        <legend class="sr-only">Sentimiento</legend>
        <label class="sent s-alcista"><input type="radio" name="sentimiento" value="alcista"><span><?= icono('up') ?>Alcista</span></label>
        <label class="sent s-neutral"><input type="radio" name="sentimiento" value="neutral" checked><span>Neutral</span></label>
        <label class="sent s-bajista"><input type="radio" name="sentimiento" value="bajista"><span><?= icono('down') ?>Bajista</span></label>
      </fieldset>
      <div class="componer-fin">
        <span class="contador" data-contador aria-live="polite"><?= $max ?></span>
        <button type="submit" class="btn btn-primario btn-sm" disabled><?= $padreId ? 'Responder' : 'Publicar' ?></button>
      </div>
    </div>
  </div>
</form>
    <?php
    return (string)ob_get_clean();
}
