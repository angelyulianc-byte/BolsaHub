<?php
declare(strict_types=1);

const APP_NOMBRE = 'BolsaHub';
const ZONA_HORARIA = 'America/Bogota';
const MAX_PUBLICACION = 500;

// Colores de acento disponibles en Configuración (hex => nombre).
const COLORES_ACENTO = [
    '#7c4dff' => 'Violeta',
    '#2f7bff' => 'Azul',
    '#00b87a' => 'Verde',
    '#ff7a1a' => 'Naranja',
    '#ff3d81' => 'Rosa',
    '#00b8d9' => 'Cian',
];

date_default_timezone_set(ZONA_HORARIA);
mb_internal_encoding('UTF-8');
