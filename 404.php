<?php
/* ============================================================
   SSR - A365 | Página 404 (ErrorDocument del .htaccess)
   Autónoma a propósito: NO usa layout_top (que incluye la
   guardia de sesión) para poder mostrarse a visitantes sin
   sesión; los enlaces se calculan para funcionar igual en
   local (/SSR_Claro/) que en hosting (raíz del dominio).
   ============================================================ */
http_response_code(404);

/* Carpeta base del sistema según la petición original */
$origen = $_SERVER['REDIRECT_URL'] ?? ($_SERVER['REQUEST_URI'] ?? '/');
$base   = preg_match('#^(.*?/SSR_Claro)(/|$)#', $origen, $m) ? $m[1] : '';
$enlaceInicio = $base . '/index.php';
$enlacePortal = $base . '/portal/index.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Página no encontrada · SSR Claro</title>
<style>
  body{margin:0;font-family:Segoe UI,Arial,sans-serif;background:#f4f6fa;color:#1a2233;
       min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
  .caja{max-width:560px;text-align:center;background:#fff;padding:40px 30px;border-radius:14px;
        box-shadow:0 2px 12px rgba(11,61,145,.14)}
  .marca{font-size:15px;font-weight:800;color:#0b3d91;letter-spacing:.5px}
  .marca span{color:#e30613}
  .n404{font-size:64px;font-weight:800;color:#0b3d91;line-height:1;margin:14px 0 4px}
  h1{font-size:20px;margin:6px 0 8px}
  p{color:#5a6478;font-size:14px;line-height:1.6;margin:0 0 22px}
  a.ppal{display:inline-block;background:#0b3d91;color:#fff;padding:11px 24px;border-radius:8px;
         font-weight:700;text-decoration:none}
  a.sec{display:inline-block;margin-left:10px;padding:10px 22px;border-radius:8px;color:#0b3d91;
        border:1px solid #cfd8ea;text-decoration:none;font-weight:600}
  a.ppal:hover{background:#092f70}
</style>
</head>
<body>
  <div class="caja">
    <div class="marca">A365<span>·</span> SSR CLARO</div>
    <div class="n404">404</div>
    <h1>Página no encontrada</h1>
    <p>La dirección que intentas abrir no existe, fue movida o tiene un error de escritura.</p>
    <a class="ppal" href="<?= htmlspecialchars($enlaceInicio) ?>">Ir al inicio</a>
    <a class="sec" href="<?= htmlspecialchars($enlacePortal) ?>">Portal de postulaciones</a>
  </div>
</body>
</html>
