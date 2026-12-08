/* Gráfico animado decorativo (caminata aleatoria) para las pantallas públicas */
(function () {
  'use strict';
  var cvs = document.querySelectorAll('canvas[data-grafico="linea"]');
  Array.prototype.forEach.call(cvs, function (c) {
    var ctx = c.getContext('2d'), W = c.width, H = c.height, N = 60, datos = [], v = 50;
    for (var i = 0; i < N; i++) { v += (Math.random() - 0.45) * 6; datos.push(v); }
    var quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;
    function dibujar() {
      var min = Math.min.apply(null, datos), max = Math.max.apply(null, datos), r = (max - min) || 1;
      ctx.clearRect(0, 0, W, H);
      ctx.strokeStyle = 'rgba(255,255,255,.12)'; ctx.lineWidth = 1;
      for (var g = 1; g < 5; g++) { ctx.beginPath(); ctx.moveTo(0, H * g / 5); ctx.lineTo(W, H * g / 5); ctx.stroke(); }
      var pts = datos.map(function (d, i) { return [i / (N - 1) * W, H - 16 - (d - min) / r * (H - 32)]; });
      var grad = ctx.createLinearGradient(0, 0, 0, H);
      grad.addColorStop(0, 'rgba(31,229,160,.45)'); grad.addColorStop(1, 'rgba(31,229,160,0)');
      ctx.beginPath(); ctx.moveTo(pts[0][0], H);
      pts.forEach(function (p) { ctx.lineTo(p[0], p[1]); });
      ctx.lineTo(W, H); ctx.closePath(); ctx.fillStyle = grad; ctx.fill();
      ctx.beginPath(); pts.forEach(function (p, i) { i ? ctx.lineTo(p[0], p[1]) : ctx.moveTo(p[0], p[1]); });
      ctx.strokeStyle = '#1fe5a0'; ctx.lineWidth = 3; ctx.lineJoin = 'round'; ctx.stroke();
      var u = pts[N - 1];
      ctx.beginPath(); ctx.arc(u[0] - 3, u[1], 6, 0, 7); ctx.fillStyle = '#fff'; ctx.fill();
    }
    function paso() { v += (Math.random() - 0.47) * 6; datos.push(v); datos.shift(); dibujar(); }
    dibujar();
    if (!quieto) setInterval(function () { if (!document.hidden) paso(); }, 450);
  });
})();
