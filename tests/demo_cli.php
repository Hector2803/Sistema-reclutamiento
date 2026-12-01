<?php
/* Demostración: ejecuta la prueba de rendimiento 3 veces seguidas
   para observar el "Prueba CLI en vivo" del monitor_rendimiento.php. */
for ($i = 1; $i <= 3; $i++) {
    echo "=== Pasada $i/3 ===\n";
    passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/rendimiento.php'), $cod);
    if ($cod !== 0) { exit($cod); }
}
echo "DEMO COMPLETADA\n";
