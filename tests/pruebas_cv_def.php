<?php
/* ============================================================
   SSR - A365 | Definición de los 13 CV de prueba (RF-05 / HU-05)
   Cada caso indica el área y las palabras clave (del catálogo
   `palabras_clave`) que DEBEN aparecer en el CV; con ellas se
   calcula el puntaje esperado y se verifica si supera o no el
   umbral de 50% (FLUJO_UMBRAL_CV):
     - 6 casos NO aptos (0%, 13%, 25%, 38%)
     - 7 casos aptos   (50%, 63%, 75%, 88%, 100%)
   ============================================================ */

return [
    // ---- Área 1: Atención al Cliente (peso total 8) ----
    ['ref' => 'CV-01', 'area' => 1, 'palabras' => [],
     'desc' => 'CV sin palabras clave del área (0%)'],
    ['ref' => 'CV-02', 'area' => 1, 'palabras' => ['excel'],
     'desc' => 'CV con una sola coincidencia de peso bajo (13%)'],
    ['ref' => 'CV-03', 'area' => 1, 'palabras' => ['call center', 'servicio', 'reclamos'],
     'desc' => 'CV exactamente en el umbral (50%)'],
    ['ref' => 'CV-04', 'area' => 1, 'palabras' => ['atención al cliente', 'call center', 'excel', 'reclamos', 'comunicación', 'servicio'],
     'desc' => 'CV con todas las palabras clave (100%)'],

    // ---- Área 2: Ventas (peso total 8) ----
    ['ref' => 'CV-05', 'area' => 2, 'palabras' => ['clientes'],
     'desc' => 'CV con coincidencia parcial mínima (13%)'],
    ['ref' => 'CV-06', 'area' => 2, 'palabras' => ['retención', 'metas', 'negociación'],
     'desc' => 'CV por debajo del umbral (38%)'],
    ['ref' => 'CV-07', 'area' => 2, 'palabras' => ['ventas', 'comercial', 'metas'],
     'desc' => 'CV por encima del umbral (63%)'],
    ['ref' => 'CV-08', 'area' => 2, 'palabras' => ['ventas', 'comercial', 'retención', 'clientes', 'negociación'],
     'desc' => 'CV casi completo (88%)'],

    // ---- Área 3: Técnica (peso total 8) ----
    ['ref' => 'CV-09', 'area' => 3, 'palabras' => [],
     'desc' => 'CV genérico sin perfil técnico (0%)'],
    ['ref' => 'CV-10', 'area' => 3, 'palabras' => ['hardware', 'redes'],
     'desc' => 'CV con coincidencias parciales (25%)'],
    ['ref' => 'CV-11', 'area' => 3, 'palabras' => ['soporte', 'técnico'],
     'desc' => 'CV exactamente en el umbral (50%)'],
    ['ref' => 'CV-12', 'area' => 3, 'palabras' => ['soporte', 'técnico', 'hardware', 'software'],
     'desc' => 'CV con buen dominio técnico (75%)'],
    ['ref' => 'CV-13', 'area' => 3, 'palabras' => ['soporte', 'técnico', 'windows'],
     'desc' => 'CV técnico por encima del umbral (63%)'],
];
