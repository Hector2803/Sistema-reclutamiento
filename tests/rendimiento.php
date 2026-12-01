<?php
/* ============================================================
   SSR - A365 | Prueba de rendimiento (RNF-01 / Tabla 25)
   Uso: C:\xampp\php\php.exe tests\rendimiento.php
   30 peticiones por operación; calcula promedio, percentil 95
   (interpolación R-7) y máximo en ms. Límite: 3000 ms.
   Salida: tests\rendimiento.csv · tests\rendimiento.html
   ============================================================ */

if (PHP_SAPI !== 'cli') { die("Solo CLI\n"); }

$BASE   = 'http://localhost/SSR_Claro/';
$USER   = 'admin';
$PASS   = 'admin123';
$n      = 30;          // muestras por operación
$calent = 3;           // peticiones de calentamiento (no se miden)
$limite = 3000;        // ms
$tol    = 1.5;         // tolerancia del motor de cURL (ms)

$ops = [
    // [operación, método, ruta, requiere sesión, cuerpo POST]
    ['Inicio de sesión (pantalla)',        'GET',  'login.php', false, ''],
    ['Validación de credenciales (bcrypt)', 'POST', 'procesar_login.php', false,
        'usuario=' . urlencode($USER) . '&clave=' . urlencode($PASS)],
    ['Dashboard',            'GET', 'dashboard.php',      true, ''],
    ['Requerimientos',       'GET', 'requerimientos.php', true, ''],
    ['Candidatos',           'GET', 'candidatos.php',     true, ''],
    ['Candidatos con filtros', 'GET', 'candidatos.php?q=asesora&etapa=&estado=', true, ''],
    ['Reportes',             'GET', 'reportes.php',       true, ''],
    ['Banco de preguntas',   'GET', 'banco_preguntas.php', true, ''],
    ['Usuarios',             'GET', 'usuarios.php',       true, ''],
    ['Mantenimiento',        'GET', 'mantenimiento.php',  true, ''],
];

function pedir(string $url, string $metodo, ?string $cuerpo, ?string $cookie): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    if ($metodo === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $cuerpo);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }
    if ($cookie !== null) { curl_setopt($ch, CURLOPT_COOKIE, $cookie); }

    $resp   = curl_exec($ch);
    $tiempo = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000; // ms de la petición/respuesta
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hsize  = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $err    = curl_error($ch);
    curl_close($ch);

    $cabeceras = is_string($resp) ? substr($resp, 0, $hsize) : '';
    $cuerpoR   = is_string($resp) ? substr($resp, $hsize) : '';
    // Varias Set-Cookie pueden repetir el mismo nombre (p. ej. PHPSESSID
    // al regenerarse la sesión): se conserva solo la última de cada nombre.
    $jar = [];
    if (preg_match_all('/^Set-Cookie:\s*([^=]+)=([^;]*)/mi', $cabeceras, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $c) { $jar[trim($c[1])] = trim($c[2]); }
    }
    $cookieR = [];
    foreach ($jar as $k => $v) { $cookieR[] = $k . '=' . $v; }
    return [
        'ms'     => $tiempo,
        'codigo' => $codigo,
        'cookie' => implode('; ', $cookieR),
        'error'  => $err,
        'cuerpo' => $cuerpoR,
    ];
}

/** Percentil 95 por interpolación R-7 (como lo reporta la Tabla 25). */
function percentil(array $v, float $p): float
{
    sort($v);
    $n = count($v);
    $h = ($n - 1) * $p;
    $lo = (int)floor($h);
    $hi = (int)ceil($h);
    if ($lo === $hi) { return $v[$lo]; }
    return $v[$lo] + ($h - $lo) * ($v[$hi] - $v[$lo]);
}

/* ---------- Progreso en vivo (lo muestra monitor_rendimiento.php) ---------- */
$rutaProg = __DIR__ . '/progreso.json';
$prog = [
    'activo' => false, 'finalizado' => false, 'error' => null,
    'inicio' => date('d/m/Y H:i:s'), 'actualizado' => '',
    'umbral' => $limite, 'muestra_objetivo' => $n,
    'orden' => [], 'ops' => [],
];
function escribirProg(string $ruta, array $d): void
{
    $d['actualizado'] = date('d/m/Y H:i:s');
    file_put_contents($ruta, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

/* ---------- Sesión del administrador ---------- */
$login = pedir($BASE . 'procesar_login.php', 'POST',
    'usuario=' . urlencode($USER) . '&clave=' . urlencode($PASS), null);
if ($login['codigo'] !== 302 || $login['cookie'] === '') {
    $prog['error'] = "No se pudo iniciar sesión (HTTP {$login['codigo']} {$login['error']})";
    escribirProg($rutaProg, $prog);
    fwrite(STDERR, "No se pudo iniciar sesión (HTTP {$login['codigo']} {$login['error']}).\n");
    exit(2);
}
$cookie = $login['cookie'];
echo "Sesión iniciada: " . strtok($cookie, '=') . "...\n\n";

/* ---------- Medición ---------- */
$filas = [];
$incumplen = 0;
$prog['activo'] = true;
escribirProg($rutaProg, $prog);

foreach ($ops as $op) {
    [$nombre, $met, $ruta, $sesion, $cuerpo] = $op;
    $url  = $BASE . $ruta;
    $ck   = $sesion ? $cookie : null;
    $met2 = $met;

    for ($i = 0; $i < $calent; $i++) { pedir($url, $met2, $cuerpo ?: null, $ck); }

    $prog['orden'][] = $nombre;
    $tiempos = [];
    $codigos = [];
    for ($i = 0; $i < $n; $i++) {
        $r = pedir($url, $met2, $cuerpo ?: null, $ck);
        $tiempos[] = $r['ms'];
        $codigos[] = $r['codigo'];
        $prog['ops'][$nombre] = [
            'n'      => count($tiempos),
            'prom'   => round(array_sum($tiempos) / count($tiempos), 1),
            'p95'    => round(percentil($tiempos, 0.95), 1),
            'max'    => round(max($tiempos), 1),
            'ultimo' => round($r['ms'], 1),
            'cumple' => null,
        ];
        escribirProg($rutaProg, $prog);
    }

    $prom = array_sum($tiempos) / $n;
    $p95  = percentil($tiempos, 0.95);
    $max  = max($tiempos);
    $okCod = min($codigos) === max($codigos);
    $cumple = ($max <= $limite + $tol) && $okCod && min($codigos) > 0;
    if (!$cumple) { $incumplen++; }

    $filas[] = [
        $nombre, $n, round($prom, 1), round($p95, 1), round($max, 1),
        $limite, ($okCod ? 'HTTP ' . min($codigos) : 'HTTP mixto'), $cumple ? 'Cumple' : 'No cumple',
    ];
    $prog['ops'][$nombre]['cumple'] = $cumple;
    escribirProg($rutaProg, $prog);
    printf("%-38s n=%d  prom=%6.1f ms  p95=%6.1f ms  max=%6.1f ms  %s\n",
        $nombre, $n, $prom, $p95, $max, $cumple ? 'Cumple' : 'NO CUMPLE (' . min($codigos) . ')');
}

$prog['activo'] = false;
$prog['finalizado'] = true;
$prog['incumplimientos'] = $incumplen;
escribirProg($rutaProg, $prog);

/* ---------- CSV ---------- */
$csv = "operacion,muestras,promedio_ms,percentil95_ms,maximo_ms,limite_ms,http,resultado\n";
foreach ($filas as $f) { $csv .= implode(',', $f) . "\n"; }
file_put_contents(__DIR__ . '/rendimiento.csv', $csv);

/* ---------- HTML ---------- */
$h = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">
<title>Tabla 25 - Rendimiento (RNF-01)</title><style>
body{font-family:Segoe UI,Arial,sans-serif;background:#f4f6fa;margin:0;padding:28px;color:#1a2233}
h1{font-size:19px;margin:0 0 4px;color:#0b3d91}
p.sub{margin:0 0 16px;color:#5a6478;font-size:13px}
table{border-collapse:collapse;width:100%;background:#fff;box-shadow:0 1px 4px rgba(11,61,145,.15);font-size:13px}
th{background:#0b3d91;color:#fff;padding:9px 12px;text-align:left;font-weight:600}
td{padding:8px 12px;border-bottom:1px solid #e3e8f2;font-variant-numeric:tabular-nums}
tr:nth-child(even) td{background:#f8fafd}
.ok{color:#0a7a3d;font-weight:700}.bad{color:#c0392b;font-weight:700}
.num{text-align:right}
.sum{margin-top:14px;padding:10px 14px;background:#fff;border-left:4px solid #0b3d91;font-size:14px;box-shadow:0 1px 4px rgba(11,61,145,.15)}
</style></head><body>
<h1>Tabla 25. Tiempos de respuesta con 30 peticiones por operación (RNF-01)</h1>
<p class="sub">Servidor local XAMPP (Apache + PHP 8.0 + MariaDB) · sesión de administrador · 3 peticiones de calentamiento no medidas · percentil 95 por interpolación R-7 · límite de aceptación: 3000 ms</p>
<table><thead><tr><th>Operación</th><th class="num">Muestras</th><th class="num">Promedio (ms)</th>
<th class="num">Percentil 95 (ms)</th><th class="num">Máximo (ms)</th><th class="num">Límite (ms)</th><th>HTTP</th><th>Resultado</th></tr></thead><tbody>';
foreach ($filas as $f) {
    $h .= '<tr><td>' . htmlspecialchars($f[0]) . '</td><td class="num">' . $f[1] . '</td>'
        . '<td class="num">' . number_format($f[2], 1) . '</td>'
        . '<td class="num">' . number_format($f[3], 1) . '</td>'
        . '<td class="num">' . number_format($f[4], 1) . '</td>'
        . '<td class="num">' . $f[5] . '</td><td>' . htmlspecialchars($f[6]) . '</td>'
        . '<td class="' . ($f[7] === 'Cumple' ? 'ok' : 'bad') . '">' . $f[7] . '</td></tr>';
}
$h .= '</tbody></table><div class="sum"><b>Resultado:</b> ' . (count($filas) - $incumplen) . ' de '
    . count($filas) . ' operaciones cumplen el límite de 3000 ms.'
    . ($incumplen ? ' (' . $incumplen . ' incumplen)' : ' — RNF-01 satisfecho en este entorno.') . '</div></body></html>';
file_put_contents(__DIR__ . '/rendimiento.html', $h);

echo "\n" . (count($filas) - $incumplen) . '/' . count($filas) . " operaciones cumplen (límite {$limite} ms)\n";
echo "Reportes: tests\\rendimiento.html · tests\\rendimiento.csv\n";
exit($incumplen ? 1 : 0);
