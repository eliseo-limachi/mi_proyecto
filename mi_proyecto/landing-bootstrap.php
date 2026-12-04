<?php
declare(strict_types=1);

/**
 * Arranque seguro de la página pública:
 * - sesión con cookies HttpOnly y SameSite
 * - cabeceras de seguridad
 * - helpers de escape, CSRF y mensajes flash
 */

if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header(
    "Content-Security-Policy: default-src 'self'; " .
    "img-src 'self' data:; " .
    "style-src 'self' 'unsafe-inline'; " .
    "script-src 'self'; " .
    "font-src 'self'; " .
    "connect-src 'self'; " .
    "frame-ancestors 'self'; " .
    "base-uri 'self'; " .
    "form-action 'self'"
);
header('X-XSS-Protection: 0');

require_once __DIR__ . '/landing-data.php';

function landing_e(mixed $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function landing_csrf_token(): string
{
    if (empty($_SESSION['landing_csrf'])) {
        $_SESSION['landing_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['landing_csrf'];
}

function landing_csrf_check(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['landing_csrf'])
        && hash_equals((string)$_SESSION['landing_csrf'], $token);
}

function landing_flash(string $tipo, string $mensaje): void
{
    $_SESSION['landing_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function landing_take_flash(): ?array
{
    if (empty($_SESSION['landing_flash'])) {
        return null;
    }
    $flash = $_SESSION['landing_flash'];
    unset($_SESSION['landing_flash']);
    return is_array($flash) ? $flash : null;
}

/** Límite simple por sesión para el formulario de contacto. */
function landing_rate_limit(int $segundos = 30): bool
{
    $ahora = time();
    $ultimo = (int)($_SESSION['landing_last_contact'] ?? 0);
    if ($ultimo > 0 && ($ahora - $ultimo) < $segundos) {
        return false;
    }
    $_SESSION['landing_last_contact'] = $ahora;
    return true;
}
