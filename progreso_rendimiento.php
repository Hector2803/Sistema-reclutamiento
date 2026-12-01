<?php
/* ============================================================
   SSR - A365 | Estado de la prueba de rendimiento CLI (RNF-01)
   Devuelve en JSON el progreso en vivo de tests\rendimiento.php
   para que monitor_rendimiento.php lo muestre en la pestaña
   "Monitor → Prueba CLI en vivo". Solo Administrador.
   ============================================================ */

require_once __DIR__ . '/includes/guardia.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SESSION['usuario_rol'] ?? '') !== 'Administrador') {
    http_response_code(403);
    echo json_encode(['error' => 'Solo administradores']);
    exit;
}

$ruta = __DIR__ . '/tests/progreso.json';
if (is_file($ruta)) {
    echo file_get_contents($ruta);
} else {
    echo json_encode([
        'activo' => false, 'finalizado' => false, 'error' => null,
        'inicio' => null, 'actualizado' => null,
        'umbral' => 3000, 'muestra_objetivo' => 30,
        'orden' => [], 'ops' => [],
    ], JSON_UNESCAPED_UNICODE);
}
