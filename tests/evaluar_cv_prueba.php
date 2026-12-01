<?php
/* ============================================================
   SSR - A365 | Ejecuta el análisis automático de CV sobre los
   13 PDFs de prueba y genera reporte HTML + CSV (CLI).
   Uso: C:\xampp\php\php.exe tests\evaluar_cv_prueba.php
   Flujo real: extraerTextoCV() -> evaluarCV() -> flujoCvApto()
   ============================================================ */

if (PHP_SAPI !== 'cli') { die("Solo CLI\n"); }

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/evaluar_cv.php';
require_once __DIR__ . '/../includes/flujo.php';

$casos = require __DIR__ . '/pruebas_cv_def.php';
$pdo   = obtenerConexion();

$areas = [];
foreach ($pdo->query("SELECT id, nombre FROM areas") as $r) {
    $areas[(int)$r['id']] = $r['nombre'];
}

$filas = [];
$fallos = 0;

foreach ($casos as $c) {
    $area = (int)$c['area'];
    $ruta = __DIR__ . '/cv/' . $c['ref'] . '.pdf';

    if (!file_exists($ruta)) {
        $filas[] = [$c['ref'], '-', $areas[$area], 'ARCHIVO FALTA', '-', '-', '-', 'NO CONFORME'];
        $fallos++;
        continue;
    }

    $texto = extraerTextoCV($ruta);
    $res   = evaluarCV($texto, $area, $pdo);
    $puntaje = $res['puntaje'];

    // Esperado independiente: suma de pesos de las palabras pedidas.
    $suma = 0; $total = 0;
    $st = $pdo->prepare("SELECT palabra, peso FROM palabras_clave WHERE area_id = :a");
    $st->execute([':a' => $area]);
    foreach ($st as $r) {
        $total += (int)$r['peso'];
        if (in_array($r['palabra'], $c['palabras'], true)) { $suma += (int)$r['peso']; }
    }
    $esperado   = $total > 0 ? (int)round($suma * 100 / $total) : null;
    $aptoEsp    = flujoCvApto($esperado);
    $aptoObt    = flujoCvApto($puntaje);

    $conforme = ($texto !== '')
        && ((int)$puntaje === $esperado)
        && ($aptoObt === $aptoEsp);
    if (!$conforme) { $fallos++; }

    $filas[] = [
        $c['ref'],
        basename($ruta),
        $areas[$area],
        $esperado . '%',
        ($puntaje === null ? 'N/A' : $puntaje . '%'),
        ($aptoEsp ? 'APTO' : 'NO APTO') . ' → ' . ($aptoObt ? 'APTO' : 'NO APTO'),
        implode(', ', $res['coincidencias']) ?: '(ninguna)',
        $conforme ? 'CONFORME' : 'NO CONFORME',
    ];
    printf("%-6s %-40s esp=%-4s obt=%-4s %s\n", $c['ref'], basename($ruta),
        $esperado . '%', ($puntaje ?? 'N/A') . '%', $conforme ? 'CONFORME' : 'NO CONFORME: ' . implode(',', $res['coincidencias']));
}

/* ---- CSV ---- */
$csv = "ref,archivo,area,esperado,obtenido,umbral,coincidencias,resultado\n";
foreach ($filas as $f) {
    $csv .= implode(',', array_map(fn($x) => '"' . str_replace('"', '""', $x) . '"', $f)) . "\n";
}
file_put_contents(__DIR__ . '/informe_cv.csv', $csv);

/* ---- HTML ---- */
$h = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">
<title>Evaluación automática de CV - 13 casos</title><style>
body{font-family:Segoe UI,Arial,sans-serif;background:#f4f6fa;margin:0;padding:28px;color:#1a2233}
h1{font-size:19px;margin:0 0 4px;color:#0b3d91}
p.sub{margin:0 0 16px;color:#5a6478;font-size:13px}
table{border-collapse:collapse;width:100%;background:#fff;box-shadow:0 1px 4px rgba(11,61,145,.15);font-size:13px}
th{background:#0b3d91;color:#fff;padding:9px 10px;text-align:left;font-weight:600}
td{padding:8px 10px;border-bottom:1px solid #e3e8f2}
tr:nth-child(even) td{background:#f8fafd}
.ok{color:#0a7a3d;font-weight:700}.bad{color:#c0392b;font-weight:700}
.badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700}
.apt{background:#e2f6e9;color:#0a7a3d}.noapt{background:#fdeaea;color:#c0392b}
.sum{margin-top:14px;padding:10px 14px;background:#fff;border-left:4px solid #0b3d91;font-size:14px;box-shadow:0 1px 4px rgba(11,61,145,.15)}
</style></head><body>
<h1>Tabla 24. Verificación del análisis automático de CV (HU-05 / RF-05)</h1>
<p class="sub">Umbral de aptitud (FLUJO_UMBRAL_CV): 50% · Motor real: extraerTextoCV() + evaluarCV() + flujoCvApto() · 13 casos: 6 no aptos y 7 aptos</p>
<table><thead><tr>
<th>Ref.</th><th>Archivo</th><th>Área</th><th>% esperado</th><th>% obtenido</th><th>Umbral (esperado → obtenido)</th><th>Coincidencias</th><th>Resultado</th>
</tr></thead><tbody>';
foreach ($filas as $f) {
    $h .= '<tr><td><b>' . htmlspecialchars($f[0]) . '</b></td><td>' . htmlspecialchars($f[1]) . '</td><td>' . htmlspecialchars($f[2]) . '</td>'
        . '<td>' . htmlspecialchars($f[3]) . '</td><td>' . htmlspecialchars($f[4]) . '</td><td>' . htmlspecialchars($f[5]) . '</td>'
        . '<td style="font-size:12px">' . htmlspecialchars($f[6]) . '</td>'
        . '<td class="' . ($f[7] === 'CONFORME' ? 'ok' : 'bad') . '">' . $f[7] . '</td></tr>';
}
$h .= '</tbody></table><div class="sum"><b>Resultado:</b> ' . (count($filas) - $fallos) . ' de ' . count($filas)
    . ' casos conformes' . ($fallos ? ' (' . $fallos . ' con diferencia)' : ' — ambos caminos del flujo (APTO y NO APTO) verificados') . '.</div></body></html>';
file_put_contents(__DIR__ . '/informe_cv.html', $h);

echo "\n" . (count($filas) - $fallos) . '/' . count($filas) . " conformes\n";
echo "Reportes: tests\\informe_cv.html · tests\\informe_cv.csv\n";
exit($fallos ? 1 : 0);
