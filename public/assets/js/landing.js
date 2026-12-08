/* Landing: escritura animada, contadores, revelado al hacer scroll, demo interactiva */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // texto que se escribe
  var esc = $('[data-escribe]');
  if (esc && !quieto) {
    var frases = []; try { frases = JSON.parse(esc.getAttribute('data-frases')); } catch (e) {}
    var i = 0, c = 0, borrando = false;
    (function tick() {
      var f = frases[i];
      c += borrando ? -1 : 1;
      esc.firstChild.nodeValue = f.slice(0, c);
      var t = borrando ? 35 : 80;
      if (!borrando && c === f.length) { borrando = true; t = 1400; }
      else if (borrando && c === 0) { borrando = false; i = (i + 1) % frases.length; t = 300; }
      setTimeout(tick, t);
    })();
  }

  // ticker: duplica el contenido para un bucle continuo
  var tk = $('[data-ticker]');
  if (tk) tk.innerHTML += tk.innerHTML;

  // contadores
  function contar(el) {
    var fin = parseInt(el.getAttribute('data-cuenta'), 10) || 0, ini = performance.now();
    if (quieto || fin === 0) { el.textContent = fin; return; }
    (function paso(ahora) {
      var p = Math.min(1, (ahora - ini) / 1200);
      el.textContent = Math.round(fin * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(paso);
    })(ini);
  }

  // revelar
  var objetivos = $$('.seccion > *, .tarjeta, .pasos li, .cta');
  objetivos.forEach(function (e) { e.classList.add('reveal'); });
  if ('IntersectionObserver' in window) {
    var ob = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('visto'); ob.unobserve(x.target); } });
    }, { threshold: .12 });
    objetivos.forEach(function (e) { ob.observe(e); });
    var ob2 = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting) { contar(x.target); ob2.unobserve(x.target); } });
    });
    $$('[data-cuenta]').forEach(function (e) { ob2.observe(e); });
  } else {
    objetivos.forEach(function (e) { e.classList.add('visto'); });
  }

  // ecosistema: toque en móvil/teclado
  $$('[data-nodo]').forEach(function (n) {
    n.addEventListener('click', function () {
      var abierto = n.getAttribute('aria-expanded') === 'true';
      $$('[data-nodo]').forEach(function (o) { o.setAttribute('aria-expanded', 'false'); });
      n.setAttribute('aria-expanded', abierto ? 'false' : 'true');
    });
  });

  // demo de publicar (nada se guarda)
  var txt = $('[data-demo-texto]'), cont = $('[data-demo-cont]'), sal = $('[data-demo-salida]');
  var sent = 'neutral';
  if (txt) {
    txt.addEventListener('input', function () { cont.textContent = 500 - txt.value.length; });
    $$('[data-sent]').forEach(function (b) {
      b.addEventListener('click', function () {
        sent = b.getAttribute('data-sent');
        $$('[data-sent]').forEach(function (x) { x.classList.toggle('activo', x === b); });
      });
    });
    $('[data-demo-publicar]').addEventListener('click', function () {
      var t = txt.value.trim();
      if (!t) { txt.focus(); return; }
      var art = document.createElement('article'); art.className = 'mock';
      var av = document.createElement('span'); av.className = 'avatar'; av.textContent = 'TÚ';
      var d = document.createElement('div');
      var b = document.createElement('b'); b.textContent = 'Tú ';
      var sm = document.createElement('small'); sm.textContent = '· ahora' + (sent !== 'neutral' ? ' · ' + (sent === 'alcista' ? '▲ Alcista' : '▼ Bajista') : '');
      var p = document.createElement('p'); p.textContent = t;
      d.appendChild(b); d.appendChild(sm); d.appendChild(p); art.appendChild(av); art.appendChild(d);
      sal.insertBefore(art, sal.firstChild);
      txt.value = ''; cont.textContent = '500';
    });
  }

  // votación de demo
  var votos = { alcista: 62, bajista: 38 }, voto = null;
  $$('[data-voto]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-voto');
      if (voto === null) votos[v] += 1; else if (voto !== v) { votos[voto] -= 1; votos[v] += 1; }
      voto = v;
      $$('[data-voto]').forEach(function (x) { x.classList.toggle('elegido', x === b); });
      var tot = votos.alcista + votos.bajista, pa = Math.round(votos.alcista / tot * 100);
      $('[data-barra-voto] span').style.width = pa + '%';
      $('[data-voto-texto]').textContent = 'Demo: ' + pa + ' % alcista · ' + (100 - pa) + ' % bajista (datos de ejemplo).';
    });
  });

  // personalización de demostración
  var pers = $('[data-pers]');
  if (pers) {
    $$('[data-color]', pers).forEach(function (b) {
      b.addEventListener('click', function () {
        pers.style.setProperty('--pers', b.getAttribute('data-color'));
        $$('[data-color]', pers).forEach(function (x) { x.classList.toggle('activo', x === b); });
      });
    });
    $('[data-tam]', pers).addEventListener('input', function (e) {
      $('[data-pers-vista]', pers).style.setProperty('--tam', e.target.value + 'px');
    });
  }
})();
