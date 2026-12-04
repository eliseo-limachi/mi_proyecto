<?php
require "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") { header("Location: index.html"); exit; }

$placa    = strtoupper(trim($_POST["placa"]));
$marca    = $_POST["marca"] ?? "";
$cliente  = $_POST["cliente"] ?? "";
$telefono = $_POST["telefono"] ?? "";
$fecha    = $_POST["fecha"];
$aceite   = $_POST["aceite"] ?? "";
$sae      = $_POST["sae"] ?? "";
$km       = (int)$_POST["km"];
$prox_fecha = !empty($_POST["prox_fecha"]) ? $_POST["prox_fecha"] : null;
$prox_km    = !empty($_POST["prox_km"]) ? (int)$_POST["prox_km"] : null;
$obs      = $_POST["observaciones"] ?? "";
$total    = (float)($_POST["total"] ?? 0);

$conn->begin_transaction();
try {
    $st = $conn->prepare("SELECT id FROM vehiculos WHERE placa=?");
    $st->bind_param("s", $placa);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    if ($res) {
        $vid = $res["id"];
        $st = $conn->prepare("UPDATE vehiculos SET marca=?, cliente=?, telefono=? WHERE id=?");
        $st->bind_param("sssi", $marca, $cliente, $telefono, $vid);
        $st->execute();
    } else {
        $st = $conn->prepare("INSERT INTO vehiculos (placa,marca,cliente,telefono) VALUES (?,?,?,?)");
        $st->bind_param("ssss", $placa, $marca, $cliente, $telefono);
        $st->execute();
        $vid = $conn->insert_id;
    }
    $st = $conn->prepare("INSERT INTO servicios (vehiculo_id,fecha,aceite,sae,km,prox_fecha,prox_km,observaciones,total) VALUES (?,?,?,?,?,?,?,?,?)");
    $st->bind_param("isssisisd", $vid, $fecha, $aceite, $sae, $km, $prox_fecha, $prox_km, $obs, $total);
    $st->execute();
    $sid = $conn->insert_id;
    $st = $conn->prepare("INSERT INTO servicio_items (servicio_id,item,revision,cambio,litros,precio) VALUES (?,?,?,?,?,?)");
    foreach ($_POST["items"] ?? [] as $it) {
        $rev = isset($it["revision"]) ? 1 : 0;
        $cam = isset($it["cambio"]) ? 1 : 0;
        $lit = ($it["litros"] ?? "") !== "" ? (float)$it["litros"] : null;
        $pre = (float)($it["precio"] ?? 0);
        if ($rev || $cam || $lit !== null || $pre > 0) {
            $nombre = $it["item"];
            $st->bind_param("isiidd", $sid, $nombre, $rev, $cam, $lit, $pre);
            $st->execute();
        }
    }

    $conn->commit();
    echo "<h2 style='font-family:sans-serif;text-align:center;margin-top:40px'>✅ Servicio guardado</h2>
          <p style='text-align:center'><a href='index.html'>Registrar otro</a> · <a href='registros.php'>Ver registros</a></p>";
} catch (Exception $e) {
    $conn->rollback();
    echo "Error al guardar: " . $e->getMessage();
}