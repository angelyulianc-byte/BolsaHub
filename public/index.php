<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
iniciarSesionSegura();
exigirInvitado();

$stats = ['usuarios' => 0, 'publicaciones' => 0];
try {
    $stats = estadisticasGlobales(conectarPDO());
} catch (Throwable $e) {
    error_log('BolsaHub landing: ' . get_class($e));
}
$nodos = [
    ['n1', 'news', 'Noticias en vivo', 'Titulares de bolsa, cripto y economía.'],
    ['n2', 'comment', 'Opiniones', 'Publica en 500 caracteres con $TICKER y #temas.'],
    ['n3', 'chart', 'Mercado', 'Precios y mejores monedas de la semana.'],
    ['n4', 'user', 'Perfiles', 'Tu historial y tu sentimiento alcista o bajista.'],
    ['n5', 'users', 'Comunidad', 'Sigue, responde y da me gusta.'],
    ['n6', 'palette', 'Personalización', 'Tema, color, letra y animaciones a tu gusto.'],
];
abrirPublico('Opina sobre la bolsa y los mercados', 'pagina-landing', ['landing.css'], ['landing.js'],
    'BolsaHub: la red social en español para opinar sobre bolsa de valores, criptomonedas e inversión. Noticias, mercado y comunidad.');
?>
<header class="l-nav">
  <a class="marca" href="/"><?= logoMarca() ?><span>BolsaHub</span></a>
  <nav class="l-links" aria-label="Secciones">
    <a href="#ecosistema">Ecosistema</a><a href="#demo">Pruébalo</a><a href="#personaliza">Personaliza</a><a href="#faq">Preguntas</a>
  </nav>
  <div class="l-acc">
    <a class="btn btn-sec btn-sm" href="/login.php">Iniciar sesión</a>
    <a class="btn btn-primario btn-sm" href="/registro.php">Crear cuenta</a>
  </div>
</header>

<div class="ticker" aria-hidden="true"><div class="ticker-pista" data-ticker>
  <span>$BTC <b class="sube">▲ alcista</b></span><span>$ETH <b class="sube">▲ comunidad</b></span><span>$SPY <b class="baja">▼ riesgo</b></span><span>$AAPL <b class="sube">▲ largo plazo</b></span><span>#etf</span><span>#dividendos</span><span>#cripto</span><span>#macro</span>
</div></div>

<main id="contenido">
  <section class="hero">
    <div class="hero-orbe o1"></div><div class="hero-orbe o2"></div>
    <div class="hero-texto">
      <span class="etiqueta"><?= icono('zap') ?> Foro de inversión en español</span>
      <h1>Opina del mercado.<br><span class="grad-texto" data-escribe data-frases='["Sigue la bolsa.","Descubre monedas.","Debate sin miedo.","Aprende en comunidad."]'>Sigue la bolsa.</span></h1>
      <p class="hero-sub">Noticias actuales, precios, y una comunidad que comparte su punto de vista sobre acciones, ETFs y criptomonedas. Todo en un solo lugar, en tu PC o en tu celular.</p>
      <div class="hero-botones">
        <a class="btn btn-primario btn-grande" href="/registro.php">Empezar gratis <?= icono('arrow') ?></a>
        <a class="btn btn-sec btn-grande" href="/login.php">Ya tengo cuenta</a>
      </div>
      <dl class="contadores">
        <div><dd data-cuenta="<?= (int)$stats['usuarios'] ?>"><?= (int)$stats['usuarios'] ?></dd><dt>personas</dt></div>
        <div><dd data-cuenta="<?= (int)$stats['publicaciones'] ?>"><?= (int)$stats['publicaciones'] ?></dd><dt>opiniones</dt></div>
        <div><dd data-cuenta="4">4</dd><dt>temas de noticias</dt></div>
      </dl>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <article class="mock m1"><span class="avatar" style="--av:#ff3d81">VR</span><div><b>Valentina</b> <small>@valen_inversiones</small><p>No inviertas lo que vas a necesitar el próximo mes. <a>$SPY</a></p></div></article>
      <article class="mock m2"><span class="avatar" style="--av:#2f7bff">CM</span><div><b>Carlos</b> <span class="pill s-alcista"><?= icono('up') ?>Alcista</span><p>El DCA reduce la ansiedad de elegir el momento.</p></div></article>
      <div class="mock m3"><canvas data-grafico="linea" width="520" height="260"></canvas></div>
      <span class="flota-l fl1"><?= icono('heart') ?> 128</span><span class="flota-l fl2"><?= icono('news') ?> Noticias</span>
    </div>
  </section>

  <section class="seccion" id="ecosistema">
    <h2>Todo el ecosistema de la inversión, en un hub</h2>
    <p class="sub">Pasa el cursor o toca cada módulo para ver qué incluye.</p>
    <div class="eco" data-eco>
      <svg class="eco-lineas" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <line x1="50" y1="50" x2="15" y2="15" vector-effect="non-scaling-stroke"/><line x1="50" y1="50" x2="50" y2="8" vector-effect="non-scaling-stroke"/>
        <line x1="50" y1="50" x2="85" y2="15" vector-effect="non-scaling-stroke"/><line x1="50" y1="50" x2="15" y2="85" vector-effect="non-scaling-stroke"/>
        <line x1="50" y1="50" x2="50" y2="92" vector-effect="non-scaling-stroke"/><line x1="50" y1="50" x2="85" y2="85" vector-effect="non-scaling-stroke"/>
      </svg>
      <div class="eco-hub"><?= logoMarca() ?><b>BolsaHub</b></div>
<?php foreach ($nodos as [$cl, $ic, $tit, $txt]): ?>
      <button type="button" class="eco-nodo <?= $cl ?>" data-nodo aria-expanded="false"><?= icono($ic) ?><b><?= escapar($tit) ?></b><span><?= escapar($txt) ?></span></button>
<?php endforeach; ?>
    </div>
  </section>

  <section class="seccion seccion-alt" id="demo">
    <h2>Pruébalo ahora, sin registrarte</h2>
    <p class="sub">Así se siente publicar y votar en BolsaHub. (Es una demo: no se guarda nada.)</p>
    <div class="demo-grid">
      <div class="demo-caja">
        <h3>Escribe una opinión</h3>
        <textarea data-demo-texto maxlength="500" rows="3" placeholder="Ej.: Prefiero comprar poco a poco que adivinar el precio. $BTC"></textarea>
        <div class="demo-barra">
          <div class="demo-sent" role="radiogroup" aria-label="Sentimiento">
            <button type="button" class="chip" data-sent="alcista">Alcista</button><button type="button" class="chip activo" data-sent="neutral">Neutral</button><button type="button" class="chip" data-sent="bajista">Bajista</button>
          </div>
          <span class="suave" data-demo-cont>500</span>
          <button class="btn btn-primario btn-sm" type="button" data-demo-publicar>Publicar</button>
        </div>
        <div class="demo-salida" data-demo-salida aria-live="polite"></div>
      </div>
      <div class="demo-caja">
        <h3>¿Qué opina la comunidad hoy?</h3>
        <p class="suave">Vota si ves el mercado alcista o bajista.</p>
        <div class="votos">
          <button type="button" class="voto voto-alcista" data-voto="alcista"><?= icono('up') ?> Alcista</button>
          <button type="button" class="voto voto-bajista" data-voto="bajista"><?= icono('down') ?> Bajista</button>
        </div>
        <div class="barra-voto" data-barra-voto><span style="width:50%"></span></div>
        <p class="suave" data-voto-texto>Elige una opción para ver el resultado de esta demo.</p>
      </div>
    </div>
  </section>

  <section class="seccion">
    <h2>Lo que encontrarás dentro</h2>
    <div class="tarjetas">
      <article class="tarjeta"><?= icono('news') ?><h3>Noticias actuales</h3><p>Titulares recientes de bolsa, cripto, economía y Wall Street, con enlace al medio original.</p></article>
      <article class="tarjeta"><?= icono('chart') ?><h3>Mercado</h3><p>Criptomonedas con mejor desempeño, índices y acciones destacadas.</p></article>
      <article class="tarjeta"><?= icono('comment') ?><h3>Opiniones</h3><p>Publica, responde y marca tu postura alcista, bajista o neutral.</p></article>
      <article class="tarjeta"><?= icono('search') ?><h3>Explora</h3><p>Busca por $BTC, #etf o personas y descubre tendencias.</p></article>
      <article class="tarjeta"><?= icono('shield') ?><h3>Seguro</h3><p>Contraseñas cifradas, protección contra ataques comunes y datos en tu propia base de datos.</p></article>
      <article class="tarjeta"><?= icono('phone') ?><h3>PC y celular</h3><p>La interfaz se adapta: menú lateral en computador y barra inferior en el móvil.</p></article>
    </div>
  </section>

  <section class="seccion seccion-alt" id="personaliza">
    <h2>Hazlo tuyo</h2>
    <p class="sub">Cambia el color y el tamaño de letra: así de fácil es en Configuración.</p>
    <div class="pers" data-pers>
      <div class="pers-controles">
        <div><b>Color</b><div class="colores-demo">
          <button type="button" data-color="#7c4dff" style="--c:#7c4dff" aria-label="Violeta"></button><button type="button" data-color="#ff3d81" style="--c:#ff3d81" aria-label="Rosa"></button>
          <button type="button" data-color="#2f7bff" style="--c:#2f7bff" aria-label="Azul"></button><button type="button" data-color="#00b87a" style="--c:#00b87a" aria-label="Verde"></button>
          <button type="button" data-color="#ff7a1a" style="--c:#ff7a1a" aria-label="Naranja"></button>
        </div></div>
        <div><b>Tamaño de letra</b><input type="range" min="14" max="22" value="16" data-tam aria-label="Tamaño de letra de la vista previa"></div>
      </div>
      <article class="mock mock-pers" data-pers-vista>
        <span class="avatar" style="--av:var(--pers)">TÚ</span>
        <div><b>Tu nombre</b> <small>@tu_usuario</small><p>Así se verán tus publicaciones con tu estilo. <a>$ETH</a> <a>#inversion</a></p><button class="btn btn-primario btn-sm" type="button" tabindex="-1">Publicar</button></div>
      </article>
    </div>
  </section>

  <section class="seccion">
    <h2>Empieza en 3 pasos</h2>
    <ol class="pasos">
      <li><b>1</b><h3>Crea tu cuenta</h3><p>Nombre, usuario, correo y contraseña. Tarda un minuto.</p></li>
      <li><b>2</b><h3>Sigue y explora</h3><p>Lee noticias, mira el mercado y sigue a otras personas.</p></li>
      <li><b>3</b><h3>Publica tu opinión</h3><p>Comparte tu punto de vista y conversa con la comunidad.</p></li>
    </ol>
  </section>

  <section class="seccion seccion-alt" id="faq">
    <h2>Preguntas frecuentes</h2>
    <div class="faq">
      <details><summary>¿BolsaHub da recomendaciones de inversión?</summary><p>No. Es un foro de opiniones. Lo que publican los usuarios no es asesoría financiera; investiga y decide con tu propio criterio.</p></details>
      <details><summary>¿Cuesta algo usarlo?</summary><p>No. Crear una cuenta es gratis.</p></details>
      <details><summary>¿De dónde salen las noticias y los precios?</summary><p>Las noticias vienen de Google Noticias (RSS) con enlace al medio original; los precios, de CoinGecko y Stooq, con posible retraso.</p></details>
      <details><summary>¿Funciona en el celular?</summary><p>Sí. Se adapta a pantallas pequeñas con menú inferior y botón para publicar.</p></details>
      <details><summary>¿Qué pasa con mis datos?</summary><p>Se guardan en la base de datos de esta instalación. Las contraseñas se almacenan cifradas (hash), nunca en texto plano.</p></details>
    </div>
  </section>

  <section class="cta">
    <h2>¿Listo para opinar?</h2>
    <p>Únete y empieza a compartir tu mirada del mercado.</p>
    <a class="btn btn-grande cta-btn" href="/registro.php">Crear mi cuenta gratis</a>
  </section>
</main>
<footer class="l-pie">
  <p><b>Aviso:</b> BolsaHub es un foro de opiniones con fines informativos y educativos. No ofrece asesoría financiera. Invertir implica riesgo de pérdida.</p>
  <p class="suave">© <?= date('Y') ?> BolsaHub · Proyecto académico</p>
</footer>
<script src="/assets/js/grafico.js" defer></script>
<?php cerrarPublico();
