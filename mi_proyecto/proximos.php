<?php
require "conexion.php";
require_once "funciones.php";

$res = $conn->query("SELECT v.placa, v.cliente, v.telefono, s.prox_fecha, s.prox_km, s.km
  FROM servicios s JOIN vehiculos v ON v.id = s.vehiculo_id
  WHERE s.id = (SELECT MAX(id) FROM servicios WHERE vehiculo_id = v.id)
    AND s.prox_fecha IS NOT NULL
    AND s.prox_fecha <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
  ORDER BY s.prox_fecha");
$filas = $res->fetch_all(MYSQLI_ASSOC);
$hoy = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Próximos cambios</title><link rel="stylesheet" href="style.css"><link rel="icon" type="image/svg+xml" href="img/logo-auto.svg">
</head><body>
<div class="pagina">
  <?php include "menu.php"; ?>
  <h1>Próximos cambios</h1>
  <p class="resumen">Vehículos vencidos o que vencen en los próximos 15 días.</p>
  <div class="scroll">
  <table class="lista">
    <tr><th>Placa</th><th>Cliente</th><th>Fecha</th><th>Km</th><th>Avisar</th></tr>
    <?php foreach ($filas as $f):
      $vencido = $f["prox_fecha"] < $hoy;
      $msg = "Hola {$f['cliente']}, le recordamos que su vehículo placa {$f['placa']} tiene su próximo cambio de aceite el "
           . fecha($f["prox_fecha"]) . " o a los " . number_format((int)$f["prox_km"]) . " km. ¡Lo esperamos!";
      $wa = whatsapp($f["telefono"], $msg);
    ?>
    <tr class="<?= $vencido ? 'vencido' : '' ?>">
      <td><b><?= e($f["placa"]) ?></b></td>
      <td><?= e($f["cliente"]) ?></td>
      <td><?= fecha($f["prox_fecha"]) ?><?= $vencido ? " ⚠️" : "" ?></td>
      <td><?= number_format((int)$f["prox_km"]) ?></td>
      <td><?php if ($wa): ?><a class="btn verde" href="<?= e($wa) ?>" target="_blank">📲</a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$filas): ?><tr><td colspan="5">Nadie por avisar 👍</td></tr><?php endif; ?>
  </table>
  </div>
</div>
</body></html>