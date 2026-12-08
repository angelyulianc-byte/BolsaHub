<?php
declare(strict_types=1);

function logoMarca(string $clase = ''): string
{
    return '<span class="logo-marca ' . escapar($clase) . '" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 17 9 11 13 15 21 6"/>'
        . '<polyline points="15 6 21 6 21 12"/></svg></span>';
}

/** Cabecera para páginas públicas (landing, login, registro). Tema oscuro vivo fijo. */
function abrirPublico(string $titulo, string $claseBody, array $css = [], array $js = [], string $descripcion = ''): void
{
    iniciarSesionSegura();
    $desc = $descripcion !== '' ? $descripcion : 'Foro y red social en español para opinar sobre bolsa de valores, criptomonedas y mercados.';
    ?>
<!doctype html>
<html lang="es" data-tema="oscuro" data-fuente="moderna" data-anim="1" style="--accent:#7c4dff;--on-accent:#ffffff;--fs:16px">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="<?= escapar($desc) ?>">
  <meta name="theme-color" content="#0a0d1a">
  <meta name="csrf-token" content="<?= escapar(tokenCsrf()) ?>">
  <title><?= escapar($titulo) ?> | <?= escapar(APP_NOMBRE) ?></title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/css/app.css">
<?php foreach ($css as $c): ?>  <link rel="stylesheet" href="/assets/css/<?= escapar($c) ?>">
<?php endforeach; ?>
<?php foreach ($js as $j): ?>  <script src="/assets/js/<?= escapar($j) ?>" defer></script>
<?php endforeach; ?>
</head>
<body class="<?= escapar($claseBody) ?>">
<?php require __DIR__ . '/iconos.php'; ?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<?php
}

function cerrarPublico(): void
{
    echo "</body>\n</html>\n";
}

/** Cabecera de la aplicación (con sesión). Aplica las preferencias del usuario desde el servidor. */
function abrirApp(array $yo, string $titulo, string $activa, array $opciones = []): void
{
    $p = prefsDe($yo);
    $prefsJson = json_encode($p, JSON_UNESCAPED_UNICODE);
    $items = [
        ['inicio', '/inicio.php', 'home', 'Inicio'],
        ['noticias', '/noticias.php', 'news', 'Noticias'],
        ['mercado', '/mercado.php', 'up', 'Mercado'],
        ['buscar', '/buscar.php', 'search', 'Explorar'],
        ['perfil', '/perfil.php?u=' . rawurlencode((string)$yo['usuario']), 'user', 'Perfil'],
        ['configuracion', '/configuracion.php', 'sliders', 'Configuración'],
    ];
    ?>
<!doctype html>
<html lang="es" data-tema="<?= escapar($p['tema']) ?>" data-fuente="<?= escapar($p['fuente']) ?>" data-anim="<?= $p['animaciones'] ? '1' : '0' ?>" data-compacto="<?= $p['compacto'] ? '1' : '0' ?>" style="--accent:<?= escapar($p['acento']) ?>;--on-accent:<?= colorSobre($p['acento']) ?>;--fs:<?= (int)$p['tamano'] ?>px">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0a0d1a">
  <meta name="csrf-token" content="<?= escapar(tokenCsrf()) ?>">
  <title><?= escapar($titulo) ?> | <?= escapar(APP_NOMBRE) ?></title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/css/app.css">
  <script src="/assets/js/app.js" defer></script>
</head>
<body class="en-app" data-prefs="<?= escapar((string)$prefsJson) ?>" data-yo="<?= (int)$yo['id'] ?>">
<?php require __DIR__ . '/iconos.php'; ?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<div class="app">
  <aside class="nav-izq" aria-label="Menú principal">
    <a class="marca" href="/inicio.php"><?= logoMarca() ?><span>BolsaHub</span></a>
    <nav class="menu">
<?php foreach ($items as [$clave, $url, $ic, $etq]): ?>
      <a class="menu-item<?= $activa === $clave ? ' activo' : '' ?>" href="<?= escapar($url) ?>"<?= $activa === $clave ? ' aria-current="page"' : '' ?>><?= icono($ic) ?><span><?= escapar($etq) ?></span></a>
<?php endforeach; ?>
    </nav>
    <a class="btn btn-primario btn-bloque btn-publicar" href="/inicio.php#componer" data-ir-componer><?= icono('plus') ?><span>Publicar</span></a>
    <div class="usuario-chip">
      <?= avatarHtml($yo) ?>
      <div class="usuario-datos"><strong><?= escapar((string)$yo['nombre']) ?></strong><small>@<?= escapar((string)$yo['usuario']) ?></small></div>
      <form action="/salir.php" method="post" class="m-0">
        <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
        <button class="icono-btn" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"><?= icono('logout') ?></button>
      </form>
    </div>
  </aside>

  <div class="centro">
    <header class="barra-movil">
      <a class="marca" href="/inicio.php"><?= logoMarca() ?><span>BolsaHub</span></a>
      <div class="barra-acciones">
        <button class="icono-btn" type="button" data-tema-alternar title="Cambiar tema" aria-label="Cambiar entre tema claro y oscuro"><?= icono('moon', 'ic-luna') ?><?= icono('sun', 'ic-sol') ?></button>
        <a class="icono-btn" href="/configuracion.php" aria-label="Configuración"><?= icono('sliders') ?></a>
      </div>
    </header>
    <main id="contenido" tabindex="-1">
<?php
}

function columnaDerecha(array $yo): void
{
    $tend = [];
    $sug = [];
    try {
        $pdo = conectarPDO();
        $tend = tendencias($pdo, 5);
        $sug = sugerenciasSeguir($pdo, (int)$yo['id'], 3);
    } catch (Throwable $e) {
        error_log('BolsaHub: columna derecha: ' . get_class($e));
    }
    ?>
    <aside class="der" aria-label="Información adicional">
      <form class="buscador" action="/buscar.php" method="get" role="search">
        <?= icono('search') ?>
        <input type="search" name="q" placeholder="Buscar $BTC, #etf o personas" maxlength="60" aria-label="Buscar">
      </form>

      <section class="panel" aria-labelledby="t-mercado">
        <div class="panel-cab"><h2 id="t-mercado">Mercado ahora</h2><a href="/mercado.php">Ver todo</a></div>
        <div class="mini-mercado" data-mercado-mini><p class="suave">Cargando precios…</p></div>
      </section>

      <section class="panel" aria-labelledby="t-tend">
        <div class="panel-cab"><h2 id="t-tend">Tendencias</h2></div>
<?php if ($tend): foreach ($tend as $t): ?>
        <a class="tendencia" href="/buscar.php?q=<?= rawurlencode((string)$t['etiqueta']) ?>">
          <strong><?= escapar((string)$t['etiqueta']) ?></strong><small><?= (int)$t['total'] ?> <?= (int)$t['total'] === 1 ? 'publicación' : 'publicaciones' ?></small>
        </a>
<?php endforeach; else: ?>
        <p class="suave">Aún no hay tendencias. Publica con <b>$BTC</b> o <b>#etf</b>.</p>
<?php endif; ?>
      </section>

<?php if ($sug): ?>
      <section class="panel" aria-labelledby="t-sug">
        <div class="panel-cab"><h2 id="t-sug">A quién seguir</h2></div>
<?php foreach ($sug as $s): ?>
        <div class="sugerencia">
          <?= avatarHtml($s) ?>
          <div class="usuario-datos"><strong><?= escapar((string)$s['nombre']) ?></strong><small>@<?= escapar((string)$s['usuario']) ?></small></div>
          <button type="button" class="btn btn-sm btn-seguir" data-seguir="<?= (int)$s['id'] ?>" aria-pressed="false">Seguir</button>
        </div>
<?php endforeach; ?>
      </section>
<?php endif; ?>
      <p class="aviso-legal">Las publicaciones son opiniones de usuarios. <strong>No son asesoría financiera.</strong> Invertir implica riesgo de pérdida.</p>
    </aside>
<?php
}

function cerrarApp(array $yo, string $activa, bool $derecha = true): void
{
    ?>
    </main>
  </div>
<?php if ($derecha) columnaDerecha($yo); ?>
</div>

<nav class="nav-movil" aria-label="Navegación móvil">
  <a href="/inicio.php"<?= $activa === 'inicio' ? ' class="activo" aria-current="page"' : '' ?>><?= icono('home') ?><span>Inicio</span></a>
  <a href="/noticias.php"<?= $activa === 'noticias' ? ' class="activo" aria-current="page"' : '' ?>><?= icono('news') ?><span>Noticias</span></a>
  <a href="/mercado.php"<?= $activa === 'mercado' ? ' class="activo" aria-current="page"' : '' ?>><?= icono('up') ?><span>Mercado</span></a>
  <a href="/buscar.php"<?= $activa === 'buscar' ? ' class="activo" aria-current="page"' : '' ?>><?= icono('search') ?><span>Explorar</span></a>
  <a href="/perfil.php?u=<?= rawurlencode((string)$yo['usuario']) ?>"<?= $activa === 'perfil' ? ' class="activo" aria-current="page"' : '' ?>><?= icono('user') ?><span>Perfil</span></a>
</nav>
<a class="fab" href="/inicio.php#componer" data-ir-componer aria-label="Escribir una publicación"><?= icono('plus') ?></a>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
</body>
</html>
<?php
}
