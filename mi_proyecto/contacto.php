<?php
declare(strict_types=1);

require __DIR__ . '/landing-bootstrap.php';

$config = landing_config();

function contacto_volver(string $tipo, string $mensaje): never
{
    landing_flash($tipo, $mensaje);
    header('Location: index.php#contacto', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php#contacto', true, 303);
    exit;
}

if (!landing_csrf_check($_POST['csrf'] ?? null)) {
    contacto_volver('error', 'La sesión expiró. Vuelve a cargar la página e inténtalo otra vez.');
}

// Honeypot: si viene completo, es un bot. No guardamos y respondemos igual.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    contacto_volver('ok', '¡Gracias! Revisaremos tu mensaje.');
}

if (!landing_rate_limit(20)) {
    contacto_volver('error', 'Acabas de enviar una solicitud. Espera unos segundos antes de intentarlo de nuevo.');
}

$nombre   = trim((string)($_POST['nombre'] ?? ''));
$telefono = trim((string)($_POST['telefono'] ?? ''));
$email    = trim((string)($_POST['email'] ?? ''));
$servicio = trim((string)($_POST['servicio'] ?? ''));
$mensaje  = trim((string)($_POST['mensaje'] ?? ''));

$errores = [];

if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
    $errores[] = 'Escribe tu nombre completo.';
}

$soloTelefono = preg_replace('/[^0-9]/', '', $telefono);
if (strlen($soloTelefono) < 6 || strlen($soloTelefono) > 20 || !preg_match('/^[0-9+\s().-]+$/', $telefono)) {
    $errores[] = 'Revisa el número de teléfono.';
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo electrónico no es válido.';
}

$serviciosValidos = ['Cambio de aceite', 'Filtros', 'Revisión preventiva', 'Frenos y suspensión', 'Diagnóstico', 'Flotas y empresas'];
if (!in_array($servicio, $serviciosValidos, true)) {
    $servicio = 'Cambio de aceite';
}

if (mb_strlen($mensaje) < 5 || mb_strlen($mensaje) > 1000) {
    $errores[] = 'Cuéntanos brevemente qué necesitas (entre 5 y 1000 caracteres).';
}

if ($errores) {
    contacto_volver('error', implode(' ', $errores));
}

$conn = landing_db();
if (!$conn) {
    contacto_volver('error', 'No pudimos guardar tu solicitud en este momento. Escríbenos por WhatsApp y te atendemos de inmediato.');
}

$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if (!filter_var($ip, FILTER_VALIDATE_IP)) {
    $ip = '';
}

try {
    $stmt = $conn->prepare(
        'INSERT INTO mensajes_contacto (nombre, telefono, email, servicio, mensaje, ip)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta.');
    }

    $emailParam = $email !== '' ? $email : null;
    $ipParam    = $ip !== '' ? $ip : null;
    $stmt->bind_param('ssssss', $nombre, $telefono, $emailParam, $servicio, $mensaje, $ipParam);
    $stmt->execute();
    $stmt->close();

    contacto_volver('ok', '¡Gracias, ' . $nombre . '! Recibimos tu solicitud. Te contactaremos pronto al ' . $telefono . '.');
} catch (Throwable $e) {
    error_log('Error al guardar contacto: ' . $e->getMessage());
    contacto_volver('error', 'No pudimos guardar tu solicitud. Intenta de nuevo o escríbenos por WhatsApp.');
}
