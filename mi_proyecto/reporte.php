<?php
require "conexion.php";
require_once "funciones.php";

$mes = trim(get_str("mes", date("Y-m")));
if (!mes_valido($mes)) $mes = date("Y-m");

$meses = $conn->query("SELECT DATE_FORMAT(fecha,'%Y-%m') AS mes, COUNT(*) AS n, SUM(total) AS t
  FROM servicios GROUP BY mes ORDER BY mes DESC LIMIT 12")->fetch_all(MYSQLI_ASSOC);

$st = $conn->prepare("SELECT fecha, COUNT(*) AS n, SUM(total) AS t FROM servicios
  WHERE DATE_FORMAT(fecha,'%Y-%m') = ? GROUP BY fecha ORDER BY fecha DESC");
$st->bind_param("s", $mes);
$st->execute();
$dias = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$totalMes = array_sum(array_column($dias, "t"));

$top = $conn->query("SELECT item, COUNT(*) AS n FROM servicio_items WHERE cambio = 1
  GROUP BY item ORDER BY n DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reporte</title><link rel="stylesheet" href="style.css"><link rel="icon" type="image/svg+xml" href="img/logo-auto.svg">
</head><body>
<div class="pagina">
  <?php include "menu.php"; ?>
  <h1>Reporte de ventas</h1>

  <form class="filtros" method="GET">
    <label>Mes <input type="month" name="mes" value="<?= e($mes) ?>"></label>
    <button type="submit">Ver</button>
  </form>
  <p class="resumen">Total del mes: <b>Bs <?= number_format($totalMes, 2) ?></b></p>

  <h2>Por día</h2>
  <table class="lista">
    <tr><th>Día</th><th>Servicios</th><th>Total</th></tr>
    <?php foreach ($dias as $d): ?>
    <tr><td><?= fecha($d["fecha"]) ?></td><td><?= $d["n"] ?></td><td>Bs <?= number_format($d["t"], 2) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$dias): ?><tr><td colspan="3">Sin servicios este mes.</td></tr><?php endif; ?>
  </table>

  <h2>Últimos meses</h2>
  <table class="lista">
    <tr><th>Mes</th><th>Servicios</th><th>Total</th></tr>
    <?php foreach ($meses as $m): ?>
    <tr><td><a href="?mes=<?= e($m["mes"]) ?>"><?= e($m["mes"]) ?></a></td><td><?= $m["n"] ?></td><td>Bs <?= number_format($m["t"], 2) ?></td></tr>
    <?php endforeach; ?>
  </table>

  <h2>Lo que más se cambia</h2>
  <table class="lista">
    <?php foreach ($top as $t): ?>
    <tr><td><?= e($t["item"]) ?></td><td><?= $t["n"] ?> veces</td></tr>
    <?php endforeach; ?>
  </table>
</div>
</body></html>