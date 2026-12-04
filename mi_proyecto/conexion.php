<?php
// Se pueden sobrescribir con variables de entorno (Docker, nube, etc.).
$host = getenv("DB_HOST") ?: "localhost";
$port = (int)(getenv("DB_PORT") ?: 3306);
$user = getenv("DB_USER") ?: "root";
$pass = getenv("DB_PASS") ?: "";   // en XAMPP por defecto está vacía
$db   = getenv("DB_NAME") ?: "tarjeta_control";

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");