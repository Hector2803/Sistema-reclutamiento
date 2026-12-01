<?php
/* ============================================================
   SSR - A365 | Genera los 13 CV de prueba en PDF (CLI)
   Uso: C:\xampp\php\php.exe tests\generar_cv_prueba.php
   Crea tests\cv\CV-01.pdf ... CV-13.pdf con las palabras clave
   del área controladas según tests\pruebas_cv_def.php.
   ============================================================ */

if (PHP_SAPI !== 'cli') { die("Solo CLI\n"); }

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/evaluar_cv.php';

$casos = require __DIR__ . '/pruebas_cv_def.php';
$pdo   = obtenerConexion();

/* ---- Pesos del catálogo por área ---- */
$pesos = [];
$st = $pdo->query("SELECT area_id, palabra, peso FROM palabras_clave");
foreach ($st as $r) { $pesos[$r['area_id']][$r['palabra']] = (int)$r['peso']; }

/* ---- Texto base sin palabras clave de ningún área ---- */
function cuerpoBase(string $ref): array
{
    return [
        "CURRICULUM VITAE - $ref",
        "Nombre: Postulante de Prueba $ref",
        "DNI: 71234501   Correo: prueba$ref@correo.com   Tel: 0999000001",
        "",
        "OBJETIVO",
        "Profesional responsable y proactivo con disposicion de trabajo en equipo,",
        "organizacion de agendas, elaboracion de reportes y uso de Microsoft Word y PowerPoint.",
        "",
        "EXPERIENCIA",
        "Empresa Importadora Andina S.A. (2021 - 2024)",
        "Responsable de tareas administrativas, seguimiento de indicadores y apoyo al equipo.",
        "Empresa Distribuidora del Norte S.A. (2019 - 2021)",
        "Elaboracion de informes mensuales, control documental y atencion a usuarios internos.",
        "",
        "ESTUDIOS",
        "Titulo profesional en Administracion de Empresas - Universidad Ejemplo (2018).",
        "",
        "REFERENCIAS",
        "Disponibilidad inmediata. Ejemplos adicionales de logros y proyectos disponibles.",
    ];
}

/* ---- Oraciones con las palabras clave requeridas ---- */
function cuerpoPalabras(array $palabras): array
{
    $map = [
        // Área 1
        'atención al cliente' => 'Desempeño en atención al cliente con estándares de calidad.',
        'call center'         => 'Trabajé en un call center atendiendo consultas entrantes.',
        'excel'               => 'Manejo intermedio de Excel para tablas y seguimiento.',
        'reclamos'            => 'Gestión y resolución de reclamos dentro de tiempos comprometidos.',
        'comunicación'        => 'Comunicación efectiva con clientes y equipos internos.',
        'servicio'            => 'Enfoque en servicio y satisfacción del usuario.',
        // Área 2
        'ventas'               => 'Alcance sostenido de ventas durante tres ejercicios consecutivos.',
        'comercial'            => 'Trato directo con proveedores y distribuidores en términos comerciales.',
        'retención'            => 'Programas de retención y fidelización de la cartera asignada.',
        'clientes'             => 'Gestión de cartera de clientes mayoristas y minoristas.',
        'metas'                => 'Planificación trimestral de metas y seguimiento de resultados.',
        'negociación'          => 'Procesos de negociación de contratos y condiciones de pago.',
        // Área 3
        'soporte'    => 'Brindé soporte técnico a usuarios en sitio y de forma remota.',
        'técnico'    => 'Mantenimiento técnico de equipos de cómputo e impresoras.',
        'hardware'   => 'Diagnóstico y reemplazo de componentes de hardware.',
        'software'   => 'Instalación y configuración de software de ofimática.',
        'redes'      => 'Administración básica de redes cableadas e inalámbricas.',
        'windows'    => 'Soporte del sistema operativo Windows 10 y Windows 11.',
    ];
    $lineas = ["PERFIL"];
    foreach ($palabras as $p) {
        if (!isset($map[$p])) { die("Falta oración para la palabra: $p\n"); }
        $lineas[] = $map[$p];
    }
    return $lineas;
}

/* ---- Escritor PDF mínimo (Helvetica, texto literal) ---- */
function crearPdf(string $ruta, array $lineas): void
{
    $stream = '';
    $y = 790;
    foreach ($lineas as $i => $l) {
        $tam  = $i === 0 ? 15 : 11;
        $l1252 = mb_convert_encoding($l, 'Windows-1252', 'UTF-8');
        $esc = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $l1252);
        $stream .= "BT /F1 {$tam} Tf 50 {$y} Td ({$esc}) Tj ET\n";
        $y -= ($i === 0) ? 30 : 16;
        if ($y < 60) { break; }
    }

    $objs = [
        "<</Type/Catalog/Pages 2 0 R>>",
        "<</Type/Pages/Kids[3 0 R]/Count 1>>",
        "<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>",
        "<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>",
        "<</Length " . strlen($stream) . ">>\nstream\n" . $stream . "endstream",
    ];

    $pdf = "%PDF-1.4\n";
    $off = [0];
    foreach ($objs as $i => $body) {
        $off[$i + 1] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= count($objs); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $off[$i]);
    }
    $pdf .= "trailer\n<</Size " . (count($objs) + 1) . "/Root 1 0 R>>\nstartxref\n{$xref}\n%%EOF\n";

    file_put_contents($ruta, $pdf);
}

/* ---- Generación + verificación previa ---- */
@mkdir(__DIR__ . '/cv', 0777, true);
$fallos = 0;
printf("%-7s %-4s %-8s %-6s %-6s %s\n", 'REF', 'AREA', 'PESO', 'ESPER.', 'OBTEN.', 'RESULTADO');

foreach ($casos as $c) {
    $area  = (int)$c['area'];
    $total = array_sum($pesos[$area]);
    $suma  = 0;
    foreach ($c['palabras'] as $p) {
        if (!isset($pesos[$area][$p])) { die("La palabra '{$p}' no existe en el área {$area}\n"); }
        $suma += $pesos[$area][$p];
    }
    $esperado = (int)round($suma * 100 / $total);

    $lineas = array_merge(cuerpoBase($c['ref']), [''], cuerpoPalabras($c['palabras']));
    $texto  = implode("\n", $lineas);

    // Verificación con el motor real ANTES de escribir el PDF.
    $res = evaluarCV($texto, $area, $pdo);
    $ok  = ((int)$res['puntaje'] === $esperado);
    if (!$ok) { $fallos++; }

    $ruta = __DIR__ . '/cv/' . $c['ref'] . '.pdf';
    crearPdf($ruta, $lineas);

    printf("%-7s %-4d %-8s %-6d %-6d %s\n",
        $c['ref'], $area, $esperado . '%', $esperado, $res['puntaje'],
        $ok ? 'OK' : 'DIFIERE (coincidencias: ' . implode(',', $res['coincidencias']) . ')');
}

echo "\nPDFs escritos en tests\\cv\\ (" . count($casos) . " archivos)\n";
exit($fallos ? 1 : 0);
