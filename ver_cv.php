<?php
/* ============================================================
   SSR - A365 | Ver el CV adjunto de un candidato (HU-05 / RF-05)
   - Sesión obligatoria (guardia) + alcance: solo quien puede
     gestionar la postulación (admin, supervisor, reclutador
     de su área) ve el documento.
   - uploads/ está bloqueado por .htaccess: este script es la
     única vía autorizada de visualización (sin traversal).
   ============================================================ */
require_once __DIR__ . '/includes/guardia.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/alcance.php';

$pdo    = obtenerConexion();
$postId = (int)($_GET['post'] ?? 0);

if ($postId <= 0) { http_response_code(400); exit('Solicitud inválida.'); }
if (!puedeGestionarPostulacion($pdo, $postId)) { http_response_code(403); exit('No autorizado para ver este documento.'); }

$st = $pdo->prepare(
    "SELECT po.cv_ruta, po.nombres
       FROM postulaciones p
       INNER JOIN postulantes po ON po.id = p.postulante_id
      WHERE p.id = :id LIMIT 1");
$st->execute([':id' => $postId]);
$fila = $st->fetch();
$cv   = (string)($fila['cv_ruta'] ?? '');

/* Se toma solo el nombre del archivo (tolera rutas absolutas antiguas). */
$nombre = $cv !== '' ? basename(str_replace('\\', '/', $cv)) : '';
$rel    = 'uploads/cv/' . $nombre;
$abs    = __DIR__ . '/' . $rel;

if ($nombre === '' || !is_file($abs)) {
    http_response_code(404);
    exit('Este postulante no tiene CV adjunto.');
}

$ext  = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
$mime = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'txt'  => 'text/plain; charset=utf-8',
][$ext] ?? 'application/octet-stream';

/* Nombre sugerido al navegador: cv_<dni>.<ext> */
$sugerido = 'cv_' . preg_replace('/[^0-9A-Za-z_-]/', '', pathinfo($nombre, PATHINFO_FILENAME)) . '.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($abs));
header('Content-Disposition: inline; filename="' . $sugerido . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($abs);
exit;
