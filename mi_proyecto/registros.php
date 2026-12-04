<?php
require "conexion.php";
require_once "funciones.php";
$q     = trim(get_str("q"));
$desde = get_str("desde");
$hasta = get_str("hasta");
if (!fecha_valida($desde)) $desde = "";
if (!fecha_valida($hasta)) $hasta = "";
$like  = "%" . $q . "%";
$d1 = $desde ?: "2000-01-01";
$d2 = $hasta ?: "2999-12-31";

$st = $conn->prepare("SELECT s.id, s.fecha, s.km, s.total, v.placa, v.cliente
  FROM servicios s JOIN vehiculos v ON v.id = s.vehiculo_id
  WHERE (v.placa LIKE ? OR v.cliente LIKE ?) AND s.fecha BETWEEN ? AND ?
  ORDER BY s.fecha DESC, s.id DESC LIMIT 200");
$st->bind_param("ssss", $like, $like, $d1, $d2);
$st->execute();
$filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$suma = array_sum(array_column($filas, "total"));
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registros</title><link rel="stylesheet" href="style.css"><link rel="icon" type="image/svg+xml" href="img/logo-auto.svg">
</head><body>
<div class="pagina">
  <?php include "menu.php"; ?>
  <h1>Registros</h1>
  <form class="filtros" method="GET">
    <input type="text" name="q" placeholder="Placa o cliente" value="<?= e($q) ?>">
    <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <button type="submit">Buscar</button>
  </form>
  <p class="resumen"><?= count($filas) ?> servicios · Total: <b>Bs <?= number_format($suma, 2) ?></b></p>
  <div class="scroll">
  <table class="lista">
    <tr><th>Fecha</th><th>Placa</th><th>Cliente</th><th>Km</th><th>Total</th><th>Acciones</th></tr>
    <?php foreach ($filas as $f): ?>
    <tr>
      <td><?= fecha($f["fecha"]) ?></td>
      <td><b><?= e($f["placa"]) ?></b></td>
      <td><?= e($f["cliente"]) ?></td>
      <td><?= number_format($f["km"]) ?></td>
      <td>Bs <?= number_format($f["total"], 2) ?></td>
      <td class="acc">
        <a class="btn" href="ver.php?id=<?= $f["id"] ?>">Ver</a>
        <form method="POST" action="eliminar.php" onsubmit="return confirm('¿Eliminar este servicio?')">
          <input type="hidden" name="id" value="<?= $f["id"] ?>">
          <button class="btn rojo" type="submit">🗑️</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$filas): ?><tr><td colspan="6">No hay registros.</td></tr><?php endif; ?>
  </table>
  </div>
</div>
</body></html>