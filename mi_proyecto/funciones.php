<?php
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8"); }

/** Lee un parámetro de la URL sin romperse si llega como arreglo (ej: ?q[]=x). */
function get_str(string $clave, string $defecto = ""): string
{
    $valor = $_GET[$clave] ?? $defecto;
    return is_string($valor) ? $valor : $defecto;
}

/** Lee un campo POST sin romperse si llega como arreglo. */
function post_str(string $clave, string $defecto = ""): string
{
    $valor = $_POST[$clave] ?? $defecto;
    return is_string($valor) ? $valor : $defecto;
}

/** Valida una fecha en formato AAAA-MM-DD. */
function fecha_valida(string $fecha): bool
{
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha);
}

/** Valida un mes en formato AAAA-MM. */
function mes_valido(string $mes): bool
{
    return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes);
}
function fecha($f) { return $f ? date("d/m/Y", strtotime($f)) : "-"; }
function whatsapp($tel, $msg) {
    $n = preg_replace("/\D/", "", (string)$tel);
    if ($n === "") return "";
    if (strlen($n) == 8) $n = "591" . $n;   // Bolivia
    return "https://wa.me/" . $n . "?text=" . rawurlencode($msg);
}