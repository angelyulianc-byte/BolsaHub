/* BolsaHub - comportamiento de la aplicación (sin librerías, compatible con CSP estricta) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var meta = $('meta[name="csrf-token"]');
  var CSRF = meta ? meta.content : '';

  function toast(texto, tipo) {
    var cont = $('#toasts');
    if (!cont) return;
    var t = document.createElement('div');
    t.className = 'toast' + (tipo === 'error' ? ' error' : '');
    t.textContent = texto;
    cont.appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
  }

  function api(url, opciones) {
    opciones = opciones || {};
    var cab = { 'Accept': 'application/json' };
    var init = { method: opciones.metodo || 'GET', headers: cab, credentials: 'same-origin' };
    if (init.method === 'POST') {
      cab['Content-Type'] = 'application/json';
      cab['X-CSRF-Token'] = CSRF;
      init.body = JSON.stringify(opciones.datos || {});
    }
    return fetch(url, init).then(function (r) {
      if (r.status === 401) { location.href = '/login.php'; throw new Error('sesion'); }
      return r.json().catch(function () { return { ok: false, error: 'Respuesta no válida.' }; })
        .then(function (j) { j.estado = r.status; return j; });
    });
  }

  function html(el, cadena) { // el HTML viene del servidor ya escapado
    var t = document.createElement('template');
    t.innerHTML = cadena;
    return t.content;
  }

  /* ---------- tema y preferencias ---------- */
  var raiz = document.documentElement;
  var prefs = {};
  try { prefs = JSON.parse(document.body.getAttribute('data-prefs') || '{}'); } catch (e) { prefs = {}; }

  function colorSobre(hex) {
    var n = parseInt(hex.slice(1), 16), r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
    return (0.299 * r + 0.587 * g + 0.114 * b) > 165 ? '#10142b' : '#ffffff';
  }
  function aplicar(p) {
    raiz.setAttribute('data-tema', p.tema);
    raiz.setAttribute('data-fuente', p.fuente);
    raiz.setAttribute('data-anim', p.animaciones ? '1' : '0');
    raiz.setAttribute('data-compacto', p.compacto ? '1' : '0');
    raiz.style.setProperty('--accent', p.acento);
    raiz.style.setProperty('--on-accent', colorSobre(p.acento));
    raiz.style.setProperty('--fs', p.tamano + 'px');
  }
  var temporizador;
  function guardar() {
    clearTimeout(temporizador);
    var est = $('[data-estado-ajustes]');
    if (est) est.textContent = 'Guardando…';
    temporizador = setTimeout(function () {
      api('/api/preferencias.php', { metodo: 'POST', datos: prefs }).then(function (j) {
        if (est) est.textContent = j.ok ? 'Cambios guardados ✓' : 'No se pudo guardar: ' + (j.error || 'error');
        if (!j.ok) toast(j.error || 'No se pudo guardar', 'error');
      });
    }, 500);
  }
  var botonTema = $('[data-tema-alternar]');
  if (botonTema) botonTema.addEventListener('click', function () {
    var oscuro = raiz.getAttribute('data-tema') === 'oscuro' ||
      (raiz.getAttribute('data-tema') === 'sistema' && matchMedia('(prefers-color-scheme: dark)').matches);
    prefs.tema = oscuro ? 'claro' : 'oscuro';
    aplicar(prefs); guardar();
  });

  var ajustes = $('[data-ajustes]');
  if (ajustes) {
    var leer = function () {
      var v = function (n) { var e = $('[name="' + n + '"]:checked', ajustes); return e ? e.value : null; };
      prefs.tema = v('tema') || prefs.tema;
      prefs.fuente = v('fuente') || prefs.fuente;
      prefs.acento = (v('acento') || prefs.acento).toLowerCase();
      prefs.tamano = parseInt($('[name="tamano"]', ajustes).value, 10);
      prefs.animaciones = $('[name="animaciones"]', ajustes).checked;
      prefs.compacto = $('[name="compacto"]', ajustes).checked;
    };
    ajustes.addEventListener('input', function (e) {
      if (e.target.name === 'acento-libre') {
        prefs.acento = e.target.value.toLowerCase();
        $$('[name="acento"]', ajustes).forEach(function (r) { r.checked = false; });
      } else {
        leer();
        if (e.target.name === 'acento') $('[name="acento-libre"]', ajustes).value = prefs.acento;
      }
      var sal = $('[data-salida-tamano]', ajustes);
      if (sal) sal.textContent = prefs.tamano + ' px';
      aplicar(prefs); guardar();
    });
  }

  /* ---------- publicaciones ---------- */
  function actualizarContador(form) {
    var ta = $('textarea', form), max = parseInt(form.getAttribute('data-max'), 10) || 500;
    var rest = max - ta.value.length, c = $('[data-contador]', form);
    c.textContent = rest;
    c.classList.toggle('alerta-n', rest < 40);
    $('button[type="submit"]', form).disabled = ta.value.trim() === '' || rest < 0;
    ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 260) + 'px';
  }
  $$('[data-componer]').forEach(function (form) {
    var ta = $('textarea', form), boton = $('button[type="submit"]', form);
    ta.addEventListener('input', function () { actualizarContador(form); });
    form.addEventListener('click', function (e) {
      var ch = e.target.closest('[data-insertar]');
      if (!ch) return;
      var t = ch.getAttribute('data-insertar');
      var pre = ta.value && !/\s$/.test(ta.value) ? ' ' : '';
      ta.value += pre + t + ' ';
      ta.focus(); actualizarContador(form);
    });
    ta.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && !boton.disabled) form.requestSubmit();
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (boton.disabled) return;
      boton.disabled = true;
      var datos = { contenido: ta.value.trim(), sentimiento: ($('[name="sentimiento"]:checked', form) || {}).value || 'neutral' };
      var padre = form.getAttribute('data-padre');
      if (padre) datos.padre_id = parseInt(padre, 10);
      api('/api/publicar.php', { metodo: 'POST', datos: datos }).then(function (j) {
        if (!j.ok) { toast(j.error || 'No se pudo publicar', 'error'); actualizarContador(form); return; }
        var feed = $('[data-feed]');
        if (feed) {
          var vacio = $('.vacio', feed); if (vacio) vacio.remove();
          var frag = html(null, j.html);
          var art = $('.post', frag); if (art) art.classList.add('nuevo');
          feed.insertBefore(frag, feed.firstChild);
        }
        ta.value = ''; actualizarContador(form);
        toast(padre ? 'Respuesta publicada' : '¡Publicado!');
      }).catch(function () { toast('Sin conexión con el servidor', 'error'); actualizarContador(form); });
    });
    actualizarContador(form);
  });

  document.addEventListener('click', function (e) {
    var el = e.target;
    var volver = el.closest('[data-volver]');
    if (volver) { if (history.length > 1 && document.referrer.indexOf(location.host) !== -1) { e.preventDefault(); history.back(); } return; }
    var ir = el.closest('[data-ir-componer]');
    if (ir) {
      var f = $('[data-componer]');
      if (f) { e.preventDefault(); f.scrollIntoView({ behavior: 'smooth', block: 'center' }); $('textarea', f).focus(); }
      return;
    }
    var seg = el.closest('[data-seguir]');
    if (seg) { seguir(seg); return; }
    var acc = el.closest('[data-accion]');
    if (acc) {
      var post = acc.closest('.post'); if (!post) return;
      var a = acc.getAttribute('data-accion');
      if (a === 'like') like(acc, post);
      else if (a === 'compartir') compartir(post);
      else if (a === 'eliminar') eliminar(post);
      return;
    }
    var post2 = el.closest('.post[data-url]');
    if (post2 && !el.closest('a, button, input, textarea') && !post2.classList.contains('post-detalle') && !getSelection().toString()) {
      location.href = post2.getAttribute('data-url');
    }
  });

  function like(btn, post) {
    api('/api/like.php', { metodo: 'POST', datos: { id: parseInt(post.getAttribute('data-id'), 10) } }).then(function (j) {
      if (!j.ok) return toast(j.error || 'Error', 'error');
      btn.classList.toggle('activo', !!j.activo);
      btn.setAttribute('aria-pressed', j.activo ? 'true' : 'false');
      $('[data-n]', btn).textContent = j.total;
    });
  }
  function compartir(post) {
    var url = location.origin + post.getAttribute('data-url');
    var ok = function () { toast('Enlace copiado'); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(ok, function () { prompt('Copia el enlace:', url); });
    else prompt('Copia el enlace:', url);
  }
  function eliminar(post) {
    if (!confirm('¿Eliminar esta publicación?')) return;
    api('/api/eliminar.php', { metodo: 'POST', datos: { id: parseInt(post.getAttribute('data-id'), 10) } }).then(function (j) {
      if (!j.ok) return toast(j.error || 'No se pudo eliminar', 'error');
      post.classList.add('sale');
      setTimeout(function () { post.remove(); if ($('.post-detalle') === null && !$('.post')) location.reload(); }, 300);
      if (post.classList.contains('post-detalle')) location.href = '/inicio.php';
      toast('Publicación eliminada');
    });
  }
  function seguir(btn) {
    btn.disabled = true;
    api('/api/seguir.php', { metodo: 'POST', datos: { usuario_id: parseInt(btn.getAttribute('data-seguir'), 10) } }).then(function (j) {
      btn.disabled = false;
      if (!j.ok) return toast(j.error || 'Error', 'error');
      $$('[data-seguir="' + btn.getAttribute('data-seguir') + '"]').forEach(function (b) {
        b.textContent = j.siguiendo ? 'Siguiendo' : 'Seguir';
        b.setAttribute('aria-pressed', j.siguiendo ? 'true' : 'false');
        b.classList.toggle('btn-sec', j.siguiendo);
        if (b.classList.contains('btn') && !b.classList.contains('btn-sm')) b.classList.toggle('btn-primario', !j.siguiendo);
      });
      var n = $('[data-seguidores]'); if (n) n.textContent = j.seguidores;
    });
  }

  /* ---------- paginación del feed ---------- */
  var feed = $('[data-feed]'), mas = $('[data-cargar-mas]');
  if (feed && mas) {
    var cargando = false;
    var estado = function () { mas.hidden = !feed.getAttribute('data-siguiente'); };
    var cargarMas = function () {
      var sig = feed.getAttribute('data-siguiente');
      if (cargando || !sig) return;
      cargando = true;
      var q = new URLSearchParams({ modo: feed.getAttribute('data-modo'), antes: sig });
      if (feed.getAttribute('data-u')) q.set('u', feed.getAttribute('data-u'));
      if (feed.getAttribute('data-q')) q.set('q', feed.getAttribute('data-q'));
      api('/api/feed.php?' + q.toString()).then(function (j) {
        cargando = false;
        if (!j.ok) return toast(j.error || 'Error al cargar', 'error');
        feed.appendChild(html(null, j.html));
        feed.setAttribute('data-siguiente', j.siguiente || '');
        estado();
      }).catch(function () { cargando = false; });
    };
    $('button', mas).addEventListener('click', cargarMas);
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { if (en[0].isIntersecting) cargarMas(); }, { rootMargin: '400px' }).observe(mas);
    }
    estado();
  }

  /* ---------- formato de números ---------- */
  function usd(n) {
    if (n === null || n === undefined) return '—';
    var d = n >= 100 ? 2 : (n >= 1 ? 2 : 4);
    return '$' + n.toLocaleString('es-CO', { minimumFractionDigits: d, maximumFractionDigits: d });
  }
  function pct(n) {
    var s = document.createElement('span');
    if (n === null || n === undefined) { s.textContent = '—'; return s; }
    s.className = n >= 0 ? 'sube' : 'baja';
    s.textContent = (n >= 0 ? '▲ ' : '▼ ') + Math.abs(n).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' %';
    return s;
  }
  function grande(n) {
    if (n === null || n === undefined) return '—';
    if (n >= 1e12) return '$' + (n / 1e12).toFixed(2) + ' B';
    if (n >= 1e9) return '$' + (n / 1e9).toFixed(1) + ' MM';
    return '$' + (n / 1e6).toFixed(0) + ' M';
  }
  function celda(tr, contenido, clase) {
    var td = document.createElement('td');
    if (clase) td.className = clase;
    if (typeof contenido === 'string') td.textContent = contenido; else td.appendChild(contenido);
    tr.appendChild(td);
  }

  /* ---------- noticias ---------- */
  var lista = $('[data-noticias]');
  if (lista) {
    var estadoN = $('[data-estado-noticias]');
    var cat = lista.getAttribute('data-cat');
    var cargarNoticias = function () {
      estadoN.textContent = 'Buscando las noticias más recientes…';
      api('/api/noticias.php?cat=' + encodeURIComponent(cat)).then(function (j) {
        lista.textContent = '';
        if (!j.ok || !j.items || !j.items.length) {
          estadoN.textContent = j.ok ? 'No hay noticias disponibles ahora mismo.' : (j.error || 'No se pudieron cargar las noticias.');
          return;
        }
        estadoN.textContent = (j.en_vivo ? 'Actualizado ' : 'Sin conexión; mostrando lo último guardado ') + (j.actualizado || '');
        j.items.forEach(function (n, i) {
          if (!/^https:\/\//i.test(n.enlace)) return;
          var a = document.createElement('a');
          a.className = 'noticia'; a.href = n.enlace; a.target = '_blank'; a.rel = 'noopener noreferrer nofollow';
          a.style.animationDelay = (i * 40) + 'ms';
          var t = document.createElement('strong'); t.textContent = n.titulo;
          var s = document.createElement('small');
          s.textContent = (n.fuente || 'Fuente') + ' · ' + new Date(n.fecha).toLocaleString('es-CO', { dateStyle: 'medium', timeStyle: 'short' });
          a.appendChild(t); a.appendChild(s); lista.appendChild(a);
        });
      }).catch(function () { estadoN.textContent = 'No se pudo conectar.'; });
    };
    $$('[data-cat]').forEach(function (t) {
      t.addEventListener('click', function (e) {
        e.preventDefault();
        cat = t.getAttribute('data-cat'); lista.setAttribute('data-cat', cat);
        $$('[data-cat].tab').forEach(function (x) { x.classList.toggle('activo', x === t); x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
        history.replaceState(null, '', '/noticias.php?cat=' + cat);
        lista.innerHTML = '<div class="esqueleto"></div><div class="esqueleto"></div><div class="esqueleto"></div>';
        cargarNoticias();
      });
    });
    var rn = $('[data-recargar-noticias]'); if (rn) rn.addEventListener('click', cargarNoticias);
    cargarNoticias();
  }

  /* ---------- mercado ---------- */
  var tc = $('[data-tabla-cripto]'), mini = $('[data-mercado-mini]');
  if (tc || mini) {
    var cargarMercado = function () {
      var est = $('[data-estado-mercado]');
      api('/api/mercado.php').then(function (j) {
        if (!j.ok) { if (est) est.textContent = j.error || 'Precios no disponibles.'; if (mini) mini.textContent = 'Precios no disponibles.'; return; }
        if (est) est.textContent = (j.parcial ? 'Algunos datos no están disponibles. ' : '') + (j.hace ? 'Actualizado ' + j.hace + '.' : '');
        var cr = j.cripto || [], ac = j.acciones || [];
        if (mini) {
          mini.textContent = '';
          cr.slice(0, 3).concat(ac.slice(0, 2)).forEach(function (m) {
            var f = document.createElement('div'); f.className = 'mini-fila';
            var a = document.createElement('b'); a.textContent = m.simbolo;
            var b = document.createElement('span'); b.appendChild(pct(m.cambio24 !== undefined ? m.cambio24 : m.cambio));
            f.appendChild(a); f.appendChild(b); mini.appendChild(f);
          });
          if (!mini.children.length) mini.textContent = 'Precios no disponibles.';
        }
        if (tc) {
          var tb = $('tbody', tc); tb.textContent = '';
          cr.forEach(function (m, i) {
            var tr = document.createElement('tr');
            celda(tr, String(i + 1)); celda(tr, m.nombre + ' (' + m.simbolo + ')'); celda(tr, usd(m.precio), 'num');
            celda(tr, pct(m.cambio24), 'num'); celda(tr, pct(m.cambio7d), 'num'); celda(tr, grande(m.capital), 'num ocultar-movil');
            tb.appendChild(tr);
          });
          if (!cr.length) tb.innerHTML = '<tr><td colspan="6">Sin datos de criptomonedas por ahora.</td></tr>';
          var ta = $('[data-tabla-acciones] tbody'); ta.textContent = '';
          ac.forEach(function (m) {
            var tr = document.createElement('tr');
            celda(tr, m.simbolo); celda(tr, m.nombre); celda(tr, usd(m.precio), 'num'); celda(tr, pct(m.cambio), 'num');
            ta.appendChild(tr);
          });
          if (!ac.length) ta.innerHTML = '<tr><td colspan="4">Sin datos de acciones por ahora.</td></tr>';
          var me = $('[data-mejores]');
          if (me) {
            me.textContent = '';
            cr.filter(function (m) { return m.cambio7d !== null && m.cambio7d !== undefined; })
              .sort(function (a, b) { return b.cambio7d - a.cambio7d; }).slice(0, 4).forEach(function (m, i) {
                var d = document.createElement('div'); d.className = 'mejor'; d.style.animationDelay = (i * 80) + 'ms';
                var n = document.createElement('b'); n.textContent = m.simbolo;
                var s = document.createElement('span'); s.textContent = m.nombre;
                var e = document.createElement('em'); e.textContent = (m.cambio7d >= 0 ? '+' : '') + m.cambio7d.toFixed(2) + ' %';
                d.appendChild(n); d.appendChild(s); d.appendChild(e); me.appendChild(d);
              });
            if (!me.children.length) me.textContent = 'Sin datos por ahora.';
          }
        }
      }).catch(function () { if (mini) mini.textContent = 'Sin conexión.'; });
    };
    var rm = $('[data-recargar-mercado]'); if (rm) rm.addEventListener('click', cargarMercado);
    cargarMercado();
    setInterval(cargarMercado, 120000);
  }
})();
