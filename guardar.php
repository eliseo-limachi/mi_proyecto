<?php
require "conexion.php";
require_once "funciones.php";

if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
    header("Location: index.html");
    exit;
}

/** Detiene el guardado con un mensaje claro para el usuario. */
function guardar_error(string $mensaje): never
{
    http_response_code(400);
    echo "<h2 style='font-family:sans-serif;text-align:center;margin-top:40px'>" . e($mensaje) . "</h2>
          <p style='text-align:center'><a href='index.html'>Volver al formulario</a></p>";
    exit;
}

$placa     = strtoupper(trim(post_str("placa")));
$marca     = trim(post_str("marca"));
$cliente   = trim(post_str("cliente"));
$telefono  = trim(post_str("telefono"));
$fecha     = post_str("fecha");
$aceite    = trim(post_str("aceite"));
$sae       = trim(post_str("sae"));
$kmRaw     = post_str("km");
$proxFecha = post_str("prox_fecha");
$proxKmRaw = post_str("prox_km");
$obs       = trim(post_str("observaciones"));
$totalRaw  = post_str("total", "0");

if ($placa === "") {
    guardar_error("Falta la placa del vehículo.");
}
if (!fecha_valida($fecha)) {
    guardar_error("La fecha del servicio no es válida.");
}
if (!fecha_valida($proxFecha)) {
    $proxFecha = "";
}
if (!is_numeric($kmRaw) || (int)$kmRaw < 0) {
    guardar_error("El kilometraje no es válido.");
}

$km         = (int)$kmRaw;
$prox_fecha = $proxFecha !== "" ? $proxFecha : null;
$prox_km    = is_numeric($proxKmRaw) && (int)$proxKmRaw > 0 ? (int)$proxKmRaw : null;
$total      = is_numeric($totalRaw) ? (float)$totalRaw : 0.0;

$conn->begin_transaction();
try {
    // 1) Vehículo: buscar o crear
    $st = $conn->prepare("SELECT id FROM vehiculos WHERE placa=?");
    $st->bind_param("s", $placa);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();

    if ($res) {
        $vid = (int)$res["id"];
        $st = $conn->prepare("UPDATE vehiculos SET marca=?, cliente=?, telefono=? WHERE id=?");
        $st->bind_param("sssi", $marca, $cliente, $telefono, $vid);
        $st->execute();
        $st->close();
    } else {
        $st = $conn->prepare("INSERT INTO vehiculos (placa,marca,cliente,telefono) VALUES (?,?,?,?)");
        $st->bind_param("ssss", $placa, $marca, $cliente, $telefono);
        $st->execute();
        $vid = (int)$conn->insert_id;
        $st->close();
    }

    // 2) Servicio
    $st = $conn->prepare("INSERT INTO servicios (vehiculo_id,fecha,aceite,sae,km,prox_fecha,prox_km,observaciones,total) VALUES (?,?,?,?,?,?,?,?,?)");
    $st->bind_param("isssisisd", $vid, $fecha, $aceite, $sae, $km, $prox_fecha, $prox_km, $obs, $total);
    $st->execute();
    $sid = (int)$conn->insert_id;
    $st->close();

    // 3) Ítems (se ignoran valores que no sean texto/número)
    $items = $_POST["items"] ?? [];
    if (is_array($items)) {
        $st = $conn->prepare("INSERT INTO servicio_items (servicio_id,item,revision,cambio,litros,precio) VALUES (?,?,?,?,?,?)");
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $rev = !empty($it["revision"]) ? 1 : 0;
            $cam = !empty($it["cambio"]) ? 1 : 0;
            $litRaw = $it["litros"] ?? "";
            $preRaw = $it["precio"] ?? 0;
            $lit = is_scalar($litRaw) && $litRaw !== "" ? (float)$litRaw : null;
            $pre = is_scalar($preRaw) ? (float)$preRaw : 0.0;
            $nombre = is_string($it["item"] ?? null) ? $it["item"] : "Ítem";

            if ($rev || $cam || $lit !== null || $pre > 0) {
                $st->bind_param("isiidd", $sid, $nombre, $rev, $cam, $lit, $pre);
                $st->execute();
            }
        }
        $st->close();
    }

    $conn->commit();
    echo "<h2 style='font-family:sans-serif;text-align:center;margin-top:40px'>✅ Servicio guardado</h2>
          <p style='text-align:center'>
            <a href='ver.php?id=" . $sid . "'>Ver tarjeta</a> ·
            <a href='index.html'>Registrar otro</a> ·
            <a href='registros.php'>Ver registros</a>
          </p>";
} catch (Throwable $e) {
    $conn->rollback();
    error_log("Error al guardar servicio: " . $e->getMessage());
    echo "<h2 style='font-family:sans-serif;text-align:center;margin-top:40px'>No se pudo guardar el servicio</h2>
          <p style='text-align:center'>Inténtalo de nuevo o revisa la conexión con la base de datos.</p>
          <p style='text-align:center'><a href='index.html'>Volver al formulario</a></p>";
}
