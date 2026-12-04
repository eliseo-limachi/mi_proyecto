<?php
require "conexion.php";
require_once "funciones.php";

// Sesión solo para el token de seguridad al eliminar.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "secure"   => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

if (empty($_SESSION["mensajes_csrf"])) {
    $_SESSION["mensajes_csrf"] = bin2hex(random_bytes(32));
}
$csrf = (string)$_SESSION["mensajes_csrf"];

// Eliminar una reserva (POST + token CSRF).
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST" && post_str("accion") === "eliminar") {
    if (!hash_equals($csrf, post_str("csrf"))) {
        http_response_code(400);
        exit("Solicitud no válida. Recarga la página e inténtalo de nuevo.");
    }

    $id = (int)post_str("id", "0");
    if ($id > 0) {
        $st = $conn->prepare("DELETE FROM mensajes_contacto WHERE id = ?");
        $st->bind_param("i", $id);
        $st->execute();
        $st->close();
    }

    header("Location: mensajes.php?ok=1", true, 303);
    exit;
}

$q        = trim(get_str("q"));
$servicio = trim(get_str("servicio"));
$desde    = get_str("desde");
$hasta    = get_str("hasta");

if (!fecha_valida($desde)) $desde = "";
if (!fecha_valida($hasta)) $hasta = "";

$servicios = [
    "Cambio de aceite",
    "Filtros",
    "Revisión preventiva",
    "Frenos y suspensión",
    "Diagnóstico",
    "Flotas y empresas",
];

$like = "%" . $q . "%";
$sql = "SELECT id, nombre, telefono, email, servicio, mensaje, creado_en
          FROM mensajes_contacto
         WHERE (nombre LIKE ? OR telefono LIKE ? OR mensaje LIKE ?)
           AND (? = '' OR servicio = ?)
           AND (? = '' OR DATE(creado_en) >= ?)
           AND (? = '' OR DATE(creado_en) <= ?)
         ORDER BY creado_en DESC, id DESC
         LIMIT 300";

$st = $conn->prepare($sql);
$st->bind_param("sssssssss", $like, $like, $like, $servicio, $servicio, $desde, $desde, $hasta, $hasta);
$st->execute();
$filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();

$total = 0;
$totalHoy = 0;
if ($r = $conn->query("SELECT COUNT(*) AS n FROM mensajes_contacto")) {
    $total = (int)($r->fetch_assoc()["n"] ?? 0);
}
if ($r = $conn->query("SELECT COUNT(*) AS n FROM mensajes_contacto WHERE DATE(creado_en) = CURDATE()")) {
    $totalHoy = (int)($r->fetch_assoc()["n"] ?? 0);
}

$hoy = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reservas y mensajes</title><link rel="stylesheet" href="style.css"><link rel="icon" type="image/svg+xml" href="img/logo-auto.svg">
</head><body>
<div class="pagina">
  <?php include "menu.php"; ?>
  <h1>Reservas y mensajes</h1>

  <?php if (isset($_GET["ok"])): ?>
    <p class="aviso-ok">✅ Reserva eliminada correctamente.</p>
  <?php endif; ?>

  <p class="resumen">
    Mostrando <b><?= count($filas) ?></b> de <b><?= $total ?></b> reservas
    · Hoy: <b><?= $totalHoy ?></b>
  </p>

  <form class="filtros" method="GET" action="mensajes.php">
    <label>Buscar
      <input type="text" name="q" placeholder="Nombre, teléfono o mensaje" value="<?= e($q) ?>">
    </label>
    <label>Servicio
      <select name="servicio">
        <option value="">Todos</option>
        <?php foreach ($servicios as $s): ?>
          <option value="<?= e($s) ?>" <?= $servicio === $s ? "selected" : "" ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <button type="submit">Buscar</button>
    <a class="btn" href="mensajes.php">Limpiar</a>
  </form>

  <div class="scroll">
  <table class="lista tabla-mensajes">
    <tr>
      <th>Fecha</th>
      <th>Cliente</th>
      <th>Teléfono</th>
      <th>Servicio</th>
      <th>Mensaje</th>
      <th>Acciones</th>
    </tr>
    <?php foreach ($filas as $f):
      $esNuevo = substr((string)$f["creado_en"], 0, 10) === $hoy;
      $textoWa = "Hola " . $f["nombre"] . ", le saludamos de Lubricantes Sapahaqueño. "
               . "Recibimos su solicitud para: " . $f["servicio"]
               . ". ¿Qué día y hora le gustaría venir?";
      $wa = whatsapp($f["telefono"], $textoWa);
    ?>
    <tr class="<?= $esNuevo ? "nuevo" : "" ?>">
      <td class="fecha">
        <?= e(date("d/m/Y H:i", strtotime((string)$f["creado_en"]))) ?>
        <?php if ($esNuevo): ?><span class="nuevo-tag">NUEVO</span><?php endif; ?>
      </td>
      <td>
        <b><?= e($f["nombre"]) ?></b>
        <?php if (!empty($f["email"])): ?><span class="correo"><?= e($f["email"]) ?></span><?php endif; ?>
      </td>
      <td><?= e($f["telefono"]) ?></td>
      <td><span class="servicio-tag"><?= e($f["servicio"]) ?></span></td>
      <td class="mensaje"><div class="mensaje-texto"><?= e($f["mensaje"]) ?></div></td>
      <td class="acc">
        <?php if ($wa !== ""): ?>
          <a class="btn verde" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="Escribir por WhatsApp">📲</a>
        <?php endif; ?>
        <form method="POST" action="mensajes.php" onsubmit="return confirm('¿Eliminar esta reserva?');">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id" value="<?= (int)$f["id"] ?>">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <button class="btn rojo" type="submit" title="Eliminar">🗑️</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$filas): ?>
      <tr><td colspan="6">No hay reservas que coincidan con la búsqueda.</td></tr>
    <?php endif; ?>
  </table>
  </div>

  <p class="nota-centro">
    Estas reservas llegan desde el formulario de la página web.
    Para registrar el servicio realizado, usa <a href="index.html">Nuevo</a>.
  </p>
</div>
</body></html>
