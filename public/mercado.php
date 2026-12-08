<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$yo = exigirAcceso();
abrirApp($yo, 'Mercado', 'mercado');
?>
<div class="cab-pagina">
  <h1>Mercado</h1>
  <button type="button" class="icono-btn" data-recargar-mercado title="Actualizar" aria-label="Actualizar precios"><?= icono('refresh') ?></button>
</div>
<p class="suave estado-mercado" data-estado-mercado>Consultando precios…</p>

<section class="panel panel-ancho" aria-labelledby="t-mejores">
  <div class="panel-cab"><h2 id="t-mejores">Monedas con mejor desempeño (7 días)</h2></div>
  <div class="mejores" data-mejores><div class="esqueleto"></div></div>
</section>

<section class="panel panel-ancho" aria-labelledby="t-cripto">
  <div class="panel-cab"><h2 id="t-cripto">Criptomonedas principales</h2><span class="suave">Precios en USD</span></div>
  <div class="tabla-scroll">
    <table class="tabla" data-tabla-cripto>
      <thead><tr><th>#</th><th>Moneda</th><th class="num">Precio</th><th class="num">24 h</th><th class="num">7 d</th><th class="num ocultar-movil">Capitalización</th></tr></thead>
      <tbody><tr><td colspan="6"><div class="esqueleto"></div></td></tr></tbody>
    </table>
  </div>
</section>

<section class="panel panel-ancho" aria-labelledby="t-acc">
  <div class="panel-cab"><h2 id="t-acc">Índices y acciones</h2><span class="suave">Variación del día</span></div>
  <div class="tabla-scroll">
    <table class="tabla" data-tabla-acciones>
      <thead><tr><th>Símbolo</th><th>Nombre</th><th class="num">Precio</th><th class="num">Hoy</th></tr></thead>
      <tbody><tr><td colspan="4"><div class="esqueleto"></div></td></tr></tbody>
    </table>
  </div>
</section>
<p class="aviso-legal">Datos de CoinGecko y Stooq, con posible retraso. Son solo informativos y <strong>no constituyen una recomendación de inversión</strong>. Rentabilidades pasadas no garantizan resultados futuros.</p>
<?php cerrarApp($yo, 'mercado');
