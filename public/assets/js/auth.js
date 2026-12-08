/* Login y registro: ver contraseña, fuerza, disponibilidad de usuario */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };

  Array.prototype.forEach.call(document.querySelectorAll('[data-ver-clave]'), function (b) {
    b.addEventListener('click', function () {
      var inp = $('input', b.parentNode);
      var ver = inp.type === 'password';
      inp.type = ver ? 'text' : 'password';
      b.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
  });

  var form = $('[data-registro]');
  if (!form) return;
  var clave = $('[data-nueva-clave]', form), conf = $('[data-confirmar]', form);
  var fuerza = $('[data-fuerza]', form), ayudaC = $('[data-ayuda-clave]', form);
  var usu = $('[data-usuario]', form), ayudaU = $('[data-ayuda-usuario]', form);
  var textoU = ayudaU.textContent;

  clave.addEventListener('input', function () {
    var v = clave.value, n = 0;
    if (v.length >= 8) n++;
    if (v.length >= 12) n++;
    if (/[a-z]/i.test(v) && /\d/.test(v)) n++;
    if (/[^a-z0-9]/i.test(v) && v.length >= 8) n++;
    if (!v) n = 0;
    fuerza.setAttribute('data-nivel', n);
    ayudaC.textContent = ['Usa letras y números. Cuanto más larga, mejor.', 'Muy débil', 'Aceptable', 'Buena', 'Excelente'][n];
    check();
  });
  function check() {
    if (!conf.value) return;
    var ok = conf.value === clave.value;
    conf.style.borderColor = ok ? 'var(--alcista)' : 'var(--bajista)';
  }
  conf.addEventListener('input', check);

  var t;
  usu.addEventListener('input', function () {
    usu.value = usu.value.toLowerCase().replace(/^@/, '');
    clearTimeout(t);
    ayudaU.className = 'ayuda';
    var v = usu.value;
    if (!/^[a-z0-9_]{3,20}$/.test(v)) { ayudaU.textContent = textoU; return; }
    ayudaU.textContent = 'Comprobando…';
    t = setTimeout(function () {
      fetch('/api/disponible.php?usuario=' + encodeURIComponent(v), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (usu.value !== v) return;
          if (j.disponible) { ayudaU.textContent = '@' + v + ' está disponible ✓'; ayudaU.className = 'ayuda ok'; }
          else { ayudaU.textContent = '@' + v + ' ya está en uso'; ayudaU.className = 'ayuda mal'; }
        }).catch(function () { ayudaU.textContent = textoU; });
    }, 350);
  });
})();
