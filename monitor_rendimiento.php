<?php
/* ============================================================
   SSR - A365 | Monitor de rendimiento en vivo (RNF-01)
   Página admin (solo Administrador) que mide desde el navegador
   el tiempo de respuesta de cada operación mientras corre la
   prueba, con gráfica en vivo, percentil 95, alerta a 3000 ms
   y exportación a CSV. Complementa tests\rendimiento.php (CLI).
   ============================================================ */

require_once __DIR__ . '/includes/guardia.php';

if (($_SESSION['usuario_rol'] ?? '') !== 'Administrador') {
    header('Location: dashboard.php'); exit;
}

/* Operaciones iguales a la Tabla 25 (RNF-01). */
$ops = [
    ['id' => 'login',      'nombre' => 'Inicio de sesión (pantalla)',         'ruta' => 'login.php',             'metodo' => 'GET',  'cuerpo' => null, 'anonima' => true],
    ['id' => 'bcrypt',     'nombre' => 'Validación de credenciales (bcrypt)', 'ruta' => 'procesar_login.php',    'metodo' => 'POST', 'cuerpo' => 'usuario=admin&clave=admin123', 'anonima' => true],
    ['id' => 'dashboard',  'nombre' => 'Dashboard',                            'ruta' => 'dashboard.php',         'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
    ['id' => 'requerimientos', 'nombre' => 'Requerimientos',                   'ruta' => 'requerimientos.php',    'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
    ['id' => 'candidatos', 'nombre' => 'Candidatos',                           'ruta' => 'candidatos.php',        'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
    ['id' => 'candidatos_f', 'nombre' => 'Candidatos con filtros',             'ruta' => 'candidatos.php?q=asesora&etapa=&estado=', 'metodo' => 'GET', 'cuerpo' => null, 'anonima' => false],
    ['id' => 'reportes',   'nombre' => 'Reportes',                             'ruta' => 'reportes.php',          'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
    ['id' => 'banco',      'nombre' => 'Banco de preguntas',                   'ruta' => 'banco_preguntas.php',   'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
    ['id' => 'usuarios',   'nombre' => 'Usuarios',                             'ruta' => 'usuarios.php',          'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
    ['id' => 'mantenimiento', 'nombre' => 'Mantenimiento',                     'ruta' => 'mantenimiento.php',     'metodo' => 'GET',  'cuerpo' => null, 'anonima' => false],
];

$tituloPagina = 'Administración · Monitor de rendimiento';
$activo = 'administracion';
$estilosExtra = ['assets/css/candidatos.css', 'assets/css/usuarios.css', 'assets/css/admin_panel.css'];
require_once __DIR__ . '/includes/layout_top.php';

function h($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
?>

<style>
.mon-ctrl{display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;background:#fff;padding:14px 16px;border-radius:10px;box-shadow:0 1px 4px rgba(11,61,145,.15);margin-bottom:14px}
.mon-ctrl label{display:block;font-size:12px;color:#5a6478;font-weight:600;margin-bottom:4px}
.mon-ctrl input[type=number]{width:90px;padding:7px 9px;border:1px solid #cfd8ea;border-radius:7px;font-size:13px}
.mon-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border:0;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer}
.mon-btn.run{background:#0a7a3d;color:#fff}.mon-btn.stop{background:#c0392b;color:#fff}.mon-btn.exp{background:#0b3d91;color:#fff}
.mon-btn:disabled{opacity:.45;cursor:not-allowed}
.mon-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:14px}
.mon-kpi{background:#fff;border-radius:10px;padding:12px 14px;box-shadow:0 1px 4px rgba(11,61,145,.15);border-left:4px solid #0b3d91}
.mon-kpi b{display:block;font-size:20px;color:#0b3d91;font-variant-numeric:tabular-nums}
.mon-kpi span{font-size:12px;color:#5a6478}
.mon-kpi.warn{border-left-color:#c0392b}.mon-kpi.warn b{color:#c0392b}
.mon-graf{background:#fff;border-radius:10px;padding:12px 14px;box-shadow:0 1px 4px rgba(11,61,145,.15);margin-bottom:14px}
.mon-graf h4{margin:0 0 8px;font-size:14px;color:#0b3d91}
#monCanvas{width:100%;height:260px;display:block}
.mon-legenda{display:flex;flex-wrap:wrap;gap:10px;margin-top:8px;font-size:11px;color:#3a4358}
.mon-legenda i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:4px;vertical-align:-1px}
.mon-tabla{background:#fff;border-radius:10px;box-shadow:0 1px 4px rgba(11,61,145,.15);overflow-x:auto}
.mon-tabla table{border-collapse:collapse;width:100%;font-size:13px}
.mon-tabla th{background:#0b3d91;color:#fff;padding:9px 12px;text-align:left;font-weight:600}
.mon-tabla td{padding:8px 12px;border-bottom:1px solid #e3e8f2;font-variant-numeric:tabular-nums}
.mon-tabla tr:nth-child(even) td{background:#f8fafd}
.mon-ops{display:flex;flex-wrap:wrap;gap:8px 14px;font-size:13px;color:#26304a;flex:1 1 260px}
.mon-ops label{display:flex;align-items:center;gap:5px;font-weight:400;color:#26304a;margin:0}
.ok{color:#0a7a3d;font-weight:700}.bad{color:#c0392b;font-weight:700}
.mon-estado{font-size:13px;color:#5a6478}
.mon-cli{background:#fff;border-radius:10px;padding:12px 16px;box-shadow:0 1px 4px rgba(11,61,145,.15);margin-bottom:14px;border-left:4px solid #8b94ab}
.mon-cli.activo{border-left-color:#0a7a3d}.mon-cli.final{border-left-color:#0b3d91}.mon-cli.err{border-left-color:#c0392b}
.mon-cli h4{margin:0;font-size:14px;color:#0b3d91;display:flex;align-items:center;gap:10px}
.cli-chip{font-size:11px;padding:2px 10px;border-radius:10px;background:#eef1f7;color:#5a6478;font-weight:700}
.cli-chip.on{background:#e2f6e9;color:#0a7a3d}.cli-chip.fin{background:#e5edfb;color:#0b3d91}.cli-chip.bad{background:#fdeaea;color:#c0392b}
.mon-cli p{margin:2px 0 8px;font-size:12px;color:#5a6478}
.mon-cli table{border-collapse:collapse;width:100%;font-size:13px}
.mon-cli th{background:#f0f3fa;color:#0b3d91;padding:7px 10px;text-align:left;font-weight:600}
.mon-cli td{padding:7px 10px;border-bottom:1px solid #e3e8f2;font-variant-numeric:tabular-nums}
</style>

<div class="panel-encabezado">
  <div>
    <h2>Monitor de rendimiento</h2>
    <p>Tiempo de respuesta en vivo de cada operación (RNF-01) mientras corre la prueba.</p>
  </div>
  <div class="acciones-panel">
    <span class="version-chip">Límite: <strong>3000 ms</strong></span>
  </div>
</div>

<div class="subtabs">
  <a href="usuarios.php">Usuarios</a>
  <a href="correo.php">Correo</a>
  <a href="mantenimiento.php">Mantenimiento</a>
  <a href="backup.php">Backup</a>
  <a href="monitor_rendimiento.php" class="on">Monitor</a>
</div>

<div class="mon-ctrl">
  <div class="mon-ops" id="monOps">
    <?php foreach ($ops as $o): ?>
      <label><input type="checkbox" value="<?= h($o['id']) ?>" checked> <?= h($o['nombre']) ?></label>
    <?php endforeach; ?>
  </div>
  <div><label for="monRondas">Rondas (0 = infinito)</label><input type="number" id="monRondas" min="0" max="9999" value="30"></div>
  <div><label for="monUmbral">Umbral (ms)</label><input type="number" id="monUmbral" min="100" max="60000" value="3000"></div>
  <div><label for="monPausa">Pausa entre rondas (ms)</label><input type="number" id="monPausa" min="0" max="10000" value="0"></div>
  <button class="mon-btn run" id="monIniciar" type="button">▶ Iniciar prueba</button>
  <button class="mon-btn stop" id="monDetener" type="button" disabled>■ Detener</button>
  <button class="mon-btn exp" id="monCsv" type="button">⬇ Exportar CSV</button>
  <span class="mon-estado" id="monEstado">Listo. Seleccione operaciones y pulse Iniciar.</span>
</div>

<div class="mon-cli" id="cliBox">
  <h4>Prueba CLI en vivo <span class="cli-chip" id="cliChip">Inactivo</span></h4>
  <p>Cuando se ejecuta <code>C:\xampp\php\php.exe tests\rendimiento.php</code> desde la consola, cada medición de la Tabla 25 aparece aquí en tiempo real.</p>
  <div class="mon-estado" id="cliMeta" style="margin-bottom:8px">—</div>
  <table>
    <thead><tr>
      <th>Operación</th><th>Muestras</th><th>Promedio (ms)</th><th>Percentil 95 (ms)</th>
      <th>Máximo (ms)</th><th>Último (ms)</th><th>Estado</th>
    </tr></thead>
    <tbody id="cliCuerpo"><tr><td colspan="7" style="color:#8b94ab">Sin datos de prueba CLI todavía.</td></tr></tbody>
  </table>
</div>

<div class="mon-kpis">
  <div class="mon-kpi"><b id="kpRonda">0</b><span>Ronda actual</span></div>
  <div class="mon-kpi"><b id="kpProm">—</b><span>Promedio global (ms)</span></div>
  <div class="mon-kpi"><b id="kpP95">—</b><span>Percentil 95 global (ms)</span></div>
  <div class="mon-kpi" id="kpMaxBox"><b id="kpMax">—</b><span>Máximo global (ms)</span></div>
  <div class="mon-kpi" id="kpFailBox"><b id="kpFail">0</b><span>Mediciones sobre el umbral</span></div>
</div>

<div class="mon-graf">
  <h4>Tiempo de respuesta por ronda (ms)</h4>
  <canvas id="monCanvas"></canvas>
  <div class="mon-legenda" id="monLegenda"></div>
</div>

<div class="mon-tabla">
  <table>
    <thead><tr>
      <th>Operación</th><th>Muestras</th><th>Promedio (ms)</th><th>Percentil 95 (ms)</th>
      <th>Máximo (ms)</th><th>Último (ms)</th><th>Estado</th>
    </tr></thead>
    <tbody id="monCuerpo"></tbody>
  </table>
</div>

<script>
(function () {
  'use strict';
  var OPS = <?= json_encode($ops, JSON_UNESCAPED_UNICODE) ?>;
  var BASE = '<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), "/\\") ?>/';
  var PALETA = ['#0b3d91','#0a7a3d','#c0392b','#b7791f','#6b46c1','#0e7490','#9d174d','#3f6212','#7c2d12','#1e40af'];

  var corriendo = false, ronda = 0, datos = {}, registro = [], timers = [];
  var $ = function (id) { return document.getElementById(id); };

  var canvas = $('monCanvas'), ctx = canvas.getContext('2d');

  function pct95(v) {
    if (!v.length) return 0;
    var s = v.slice().sort(function (a, b) { return a - b; });
    var h = (s.length - 1) * 0.95, lo = Math.floor(h), hi = Math.ceil(h);
    return lo === hi ? s[lo] : s[lo] + (h - lo) * (s[hi] - s[lo]);
  }
  function prom(v) { return v.length ? v.reduce(function (a, b) { return a + b; }, 0) / v.length : 0; }
  function fmt(x) { return (Math.round(x * 10) / 10).toLocaleString('es-PE', { minimumFractionDigits: 1, maximumFractionDigits: 1 }); }

  function seleccionadas() {
    var sel = [];
    Array.prototype.forEach.call(document.querySelectorAll('#monOps input:checked'), function (cb) { sel.push(cb.value); });
    return sel;
  }

  function medir(op) {
    var url = BASE + op.ruta;
    var cfg = { method: op.metodo, cache: 'no-store', credentials: 'same-origin' };
    if (op.metodo === 'POST') {
      cfg.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
      cfg.body = op.cuerpo;
    }
    if (op.anonima) { cfg.redirect = 'manual'; } // no seguir el 302: medir solo la operación
    var t0 = performance.now();
    return fetch(url, cfg).then(function (r) {
      return r.text().catch(function () { return ''; }).then(function () { return performance.now() - t0; });
    }).catch(function () { return performance.now() - t0; });
  }

  function pintarTabla() {
    var umbral = +$('monUmbral').value || 3000;
    var html = '';
    OPS.forEach(function (op) {
      var d = datos[op.id];
      if (!d) {
        html += '<tr><td>' + op.nombre + '</td><td colspan="6" style="color:#8b94ab">Sin datos</td></tr>';
        return;
      }
      var sobre = d.tiempos.filter(function (t) { return t > umbral; }).length;
      var estado = sobre === 0 ? '<span class="ok">Cumple</span>'
                              : '<span class="bad">' + sobre + ' sobre ' + umbral + ' ms</span>';
      html += '<tr><td>' + op.nombre + '</td><td>' + d.tiempos.length + '</td>'
        + '<td>' + (d.tiempos.length ? fmt(prom(d.tiempos)) : '—') + '</td>'
        + '<td>' + (d.tiempos.length ? fmt(pct95(d.tiempos)) : '—') + '</td>'
        + '<td>' + (d.tiempos.length ? fmt(Math.max.apply(null, d.tiempos)) : '—') + '</td>'
        + '<td>' + (d.ultimo != null ? fmt(d.ultimo) : '—') + '</td>'
        + '<td>' + estado + '</td></tr>';
    });
    $('monCuerpo').innerHTML = html;
  }

  function pintarKpis() {
    var todos = [];
    OPS.forEach(function (op) { if (datos[op.id]) todos = todos.concat(datos[op.id].tiempos); });
    var umbral = +$('monUmbral').value || 3000;
    var sobre = todos.filter(function (t) { return t > umbral; }).length;
    $('kpRonda').textContent = ronda;
    $('kpProm').textContent = todos.length ? fmt(prom(todos)) : '—';
    $('kpP95').textContent  = todos.length ? fmt(pct95(todos)) : '—';
    $('kpMax').textContent  = todos.length ? fmt(Math.max.apply(null, todos)) : '—';
    $('kpFail').textContent = sobre;
    $('kpMaxBox').classList.toggle('warn', todos.length > 0 && Math.max.apply(null, todos) > umbral);
    $('kpFailBox').classList.toggle('warn', sobre > 0);
  }

  function pintarGrafica() {
    var sel = seleccionadas();
    var dpr = window.devicePixelRatio || 1;
    var w = canvas.clientWidth, hgt = canvas.clientHeight;
    canvas.width = w * dpr; canvas.height = hgt * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, hgt);

    var maxMs = 10;
    sel.forEach(function (id) {
      if (datos[id]) datos[id].serie.forEach(function (t) { if (t > maxMs) maxMs = t; });
    });
    maxMs = maxMs * 1.15;

    var padL = 46, padR = 10, padT = 10, padB = 22;
    var iw = w - padL - padR, ih = hgt - padT - padB;
    var maxPuntos = Math.max(30, Math.max.apply(null, sel.map(function (id) { return datos[id] ? datos[id].serie.length : 0; }).concat([30])));

    // rejilla
    ctx.strokeStyle = '#e3e8f2'; ctx.fillStyle = '#8b94ab'; ctx.font = '11px Segoe UI, Arial';
    for (var g = 0; g <= 4; g++) {
      var y = padT + ih - (ih * g / 4);
      ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(w - padR, y); ctx.stroke();
      ctx.fillText(fmt(maxMs * g / 4), 4, y + 4);
    }
    var umbral = +$('monUmbral').value || 3000;
    if (umbral <= maxMs) {
      var yt = padT + ih - (ih * umbral / maxMs);
      ctx.strokeStyle = '#c0392b'; ctx.setLineDash([5, 4]); ctx.beginPath();
      ctx.moveTo(padL, yt); ctx.lineTo(w - padR, yt); ctx.stroke(); ctx.setLineDash([]);
    }

    var leg = '';
    sel.forEach(function (id, i) {
      var op = OPS.filter(function (o) { return o.id === id; })[0];
      var d = datos[id];
      var color = PALETA[i % PALETA.length];
      leg += '<span><i style="background:' + color + '"></i>' + op.nombre + '</span>';
      if (!d || !d.serie.length) return;
      ctx.strokeStyle = color; ctx.lineWidth = 1.8; ctx.beginPath();
      d.serie.forEach(function (t, k) {
        var x = padL + (maxPuntos <= 1 ? 0 : iw * k / (maxPuntos - 1));
        var y = padT + ih - (ih * t / maxMs);
        if (k === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
      });
      ctx.stroke();
    });
    $('monLegenda').innerHTML = leg;
  }

  function ciclo() {
    if (!corriendo) return;
    var sel = seleccionadas();
    var rondas = +$('monRondas').value || 0;
    if (rondas > 0 && ronda >= rondas) { detener('Prueba finalizada: ' + ronda + ' rondas.'); return; }
    ronda++;
    $('monEstado').textContent = 'Midiendo ronda ' + ronda + (rondas ? ' de ' + rondas : '') + '…';

    var pendientes = sel.map(function (id) {
      var op = OPS.filter(function (o) { return o.id === id; })[0];
      return medir(op).then(function (ms) {
        if (!datos[id]) datos[id] = { tiempos: [], serie: [], ultimo: null };
        datos[id].tiempos.push(ms);
        datos[id].serie.push(ms);
        if (datos[id].serie.length > 120) datos[id].serie.shift();
        datos[id].ultimo = ms;
        registro.push([ronda, op.nombre, Math.round(ms * 10) / 10, new Date().toLocaleTimeString('es-PE')]);
      });
    });

    Promise.all(pendientes).then(function () {
      pintarTabla(); pintarKpis(); pintarGrafica();
      var pausa = +$('monPausa').value || 0;
      timers.push(setTimeout(ciclo, pausa));
    });
  }

  function detener(msg) {
    corriendo = false;
    timers.forEach(clearTimeout); timers = [];
    $('monIniciar').disabled = false;
    $('monDetener').disabled = true;
    $('monEstado').textContent = msg || 'Prueba detenida en la ronda ' + ronda + '.';
  }

  $('monIniciar').addEventListener('click', function () {
    if (!seleccionadas().length) { $('monEstado').textContent = 'Seleccione al menos una operación.'; return; }
    corriendo = true; ronda = 0; datos = {}; registro = [];
    $('monIniciar').disabled = true; $('monDetener').disabled = false;
    pintarTabla(); pintarKpis(); pintarGrafica();
    ciclo();
  });
  $('monDetener').addEventListener('click', function () { detener(); });
  $('monCsv').addEventListener('click', function () {
    var filas = ['ronda,operacion,ms,hora'];
    registro.forEach(function (r) { filas.push('"' + r[0] + '","' + r[1] + '",' + r[2] + ',"' + r[3] + '"'); });
    var blob = new Blob([filas.join('\n')], { type: 'text/csv;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'monitor_rendimiento_' + new Date().toISOString().slice(0, 10) + '.csv';
    a.click(); URL.revokeObjectURL(a.href);
  });
  window.addEventListener('resize', pintarGrafica);

  /* ---- Prueba CLI en vivo (progreso_rendimiento.php) ---- */
  function pintarCli(d) {
    var box = $('cliBox'), chip = $('cliChip');
    var est = !d ? 'off' : (d.error ? 'err' : (d.activo ? 'on' : (d.finalizado ? 'fin' : 'off')));
    box.className = 'mon-cli' + (est === 'on' ? ' activo' : est === 'fin' ? ' final' : est === 'err' ? ' err' : '');
    chip.className = 'cli-chip ' + (est === 'on' ? 'on' : est === 'fin' ? 'fin' : est === 'err' ? 'bad' : '');
    chip.textContent = est === 'on' ? 'En curso' : est === 'fin' ? 'Finalizado' : est === 'err' ? 'Error' : 'Inactivo';
    $('cliMeta').textContent = d && (d.inicio || d.error)
      ? ((d.error ? d.error : 'Inicio: ' + d.inicio)
         + ' · Actualizado: ' + (d.actualizado || '—')
         + (d.umbral ? ' · Umbral ' + d.umbral + ' ms · Objetivo ' + d.muestra_objetivo + ' muestras/operación' : '')
         + (d.finalizado && d.incumplimientos != null ? ' · Incumplimientos: ' + d.incumplimientos : ''))
      : 'Sin prueba CLI activa. Ejecútela desde la consola y recargue esta página.';
    var html = '', orden = (d && d.orden) || [], ops = (d && d.ops) || {};
    orden.forEach(function (nom) {
      var o = ops[nom];
      if (!o) return;
      var e = o.cumple === null ? '<span style="color:#8b94ab">midiendo…</span>'
                              : (o.cumple ? '<span class="ok">Cumple</span>' : '<span class="bad">No cumple</span>');
      html += '<tr><td>' + nom + '</td><td>' + o.n + '</td><td>' + o.prom + '</td><td>' + o.p95
            + '</td><td>' + o.max + '</td><td>' + o.ultimo + '</td><td>' + e + '</td></tr>';
    });
    $('cliCuerpo').innerHTML = html || '<tr><td colspan="7" style="color:#8b94ab">Sin datos de prueba CLI todavía.</td></tr>';
  }
  function refrescarCli() {
    if (document.hidden) return;
    fetch('progreso_rendimiento.php', { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(pintarCli)
      .catch(function () {});
  }
  setInterval(refrescarCli, 800);
  refrescarCli();

  pintarTabla(); pintarGrafica();
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
