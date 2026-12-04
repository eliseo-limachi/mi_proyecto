<?php
declare(strict_types=1);

/**
 * API pública de solo lectura.
 * GET api/landing.php?recurso=todo|stats|productos
 */

require_once __DIR__ . '/../landing-data.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: public, max-age=60');
header('X-Robots-Tag: noindex');

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = landing_config();
$conn   = landing_db();
$recurso = strtolower(trim((string)($_GET['recurso'] ?? 'todo')));

$respuesta = [
    'ok'      => true,
    'marca'   => $config['marca'],
    'moneda'  => $config['moneda'],
    'generado' => gmdate('c'),
];

if ($recurso === 'todo' || $recurso === 'stats') {
    $stats = landing_stats($conn);
    $respuesta['stats'] = [
        'servicios'    => $stats['servicios'],
        'vehiculos'    => $stats['vehiculos'],
        'proximos'     => $stats['proximos'],
        // No se expone el ingreso mensual en la API pública.
    ];
}

if ($recurso === 'todo' || $recurso === 'productos') {
    $productos = [];
    foreach (landing_products($conn) as $p) {
        $productos[] = [
            'id'           => (int)$p['id'],
            'nombre'       => (string)$p['nombre'],
            'marca'        => (string)$p['marca'],
            'tipo'         => (string)$p['tipo'],
            'presentacion' => (string)$p['presentacion'],
            'litros'       => (float)$p['litros'],
            'precio'       => (float)$p['precio'],
            'imagen'       => (string)$p['imagen'],
        ];
    }
    $respuesta['productos'] = $productos;
}

if (!in_array($recurso, ['todo', 'stats', 'productos'], true)) {
    http_response_code(400);
    $respuesta = [
        'ok'    => false,
        'error' => 'Recurso no válido. Usa: todo, stats o productos.',
    ];
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
