<?php
require "conexion.php";
require_once "funciones.php";

if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
    header("Location: registros.php", true, 303);
    exit;
}

$id = (int)post_str("id", "0");

if ($id > 0) {
    $st = $conn->prepare("DELETE FROM servicios WHERE id = ?"); // borra también sus ítems
    $st->bind_param("i", $id);
    $st->execute();
    $st->close();
}

header("Location: registros.php", true, 303);
exit;
