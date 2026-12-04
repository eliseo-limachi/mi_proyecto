<?php
require "conexion.php";
require_once "funciones.php";
$id = (int)($_GET["id"] ?? 0);
$st = $conn->prepare("SELECT s.*, v.placa, v.marca, v.cliente, v.telefono
  FROM servicios s JOIN vehiculos v ON v.id = s.vehiculo_id WHERE s.id = ?");
$st->bind_param("i", $id);
$st->execute();
$s = $st->get_result()->fetch_assoc();
if (!$s) { die("Servicio no encontrado. <a href='registros.php'>Volver</a>"); }

$st = $conn->prepare("SELECT * FROM servicio_items WHERE servicio_id = ?");
$st->bind_param("i", $id);
$st->execute();
$items = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$msg = "Hola {$s['cliente']}, le recordamos que su vehículo placa {$s['placa']} tiene su próximo cambio el "
     . fecha($s["prox_fecha"]) . " o a los " . number_format((int)$s["prox_km"]) . " km. ¡Gracias por su preferencia!";
$wa = whatsapp($s["telefono"], $msg);
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Servicio <?= e($s["placa"]) ?></title><link rel="stylesheet" href="style.css"><link rel="icon" type="image/svg+xml" href="img/logo-auto.svg">
</head><body>
<div class="pagina">
  <?php include "menu.php"; ?>
  <div class="tarjeta">
    <img class="logo-form" src="img/logo-auto.svg" alt="Logo">
    <h1>Tarjeta de Control</h1>
    <section class="bloque">
      <p>La Paz, <b><?= fecha($s["fecha"]) ?></b></p>
      <p>Placa: <b><?= e($s["placa"]) ?></b> · Marca: <?= e($s["marca"]) ?></p>
      <p>Cliente: <?= e($s["cliente"]) ?> · Tel: <?= e($s["telefono"]) ?></p>
      <p>Aceite: <?= e($s["aceite"]) ?> · SAE: <?= e($s["sae"]) ?> · Km: <b><?= number_format($s["km"]) ?></b></p>
    </section>
    <table class="items">
      <thead><tr><th>Aceite</th><th>Rev.</th><th>Cambio</th><th>Litros</th><th>Bs</th></tr></thead>
      <?php foreach ($items as $i): ?>
      <tr>
        <td><?= e($i["item"]) ?></td>
        <td><?= $i["revision"] ? "✔" : "—" ?></td>
        <td><?= $i["cambio"] ? "✔" : "—" ?></td>
        <td><?= e($i["litros"]) ?></td>
        <td><?= number_format($i["precio"], 2) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>

    <section class="bloque">
      <h2>Próximo cambio</h2>
      <p>Fecha: <b><?= fecha($s["prox_fecha"]) ?></b> · Km: <b><?= number_format((int)$s["prox_km"]) ?></b></p>
      <p>Observaciones: <?= e($s["observaciones"]) ?></p>
      <p class="total">TOTAL: Bs <?= number_format($s["total"], 2) ?></p>
    </section>
    <p class="gracias">Gracias por su preferencia</p>
  </div>

  <div class="barra no-imprimir">
    <button onclick="window.print()">🖨️ Imprimir</button>
    <?php if ($wa): ?><a class="btn verde" href="<?= e($wa) ?>" target="_blank">📲 WhatsApp</a><?php endif; ?>
    <a class="btn" href="registros.php">⬅️ Volver</a>
  </div>
</div>
</body></html>