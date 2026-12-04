const items = ["Motor","Filtro de aceite","Filtro de aire","Filtro de caja",
  "Aditivo","Caja","Corona","Roster","Engrase","Fumigado","Lavado"];

const tbody = document.getElementById("tabla-items");
items.forEach((nombre, i) => {
  tbody.insertAdjacentHTML("beforeend", `
    <tr>
      <td>${nombre}<input type="hidden" name="items[${i}][item]" value="${nombre}"></td>
      <td><input type="checkbox" name="items[${i}][revision]" value="1"></td>
      <td><input type="checkbox" name="items[${i}][cambio]" value="1"></td>
      <td><input type="number" step="0.1" min="0" name="items[${i}][litros]"></td>
      <td><input type="number" step="0.01" min="0" class="precio" name="items[${i}][precio]"></td>
    </tr>`);
});

// Próximo cambio automático: +5000 km y +3 meses
const km = document.getElementById("km");
const fecha = document.querySelector("[name=fecha]");
const proxKm = document.getElementById("prox_km");
const proxFecha = document.getElementById("prox_fecha");

km.addEventListener("input", () => {
  proxKm.value = km.value ? parseInt(km.value, 10) + 5000 : "";
});

// Suma meses sin desfase de zona horaria y ajusta fines de mes
// (ej: 31 de enero + 3 meses = 30 de abril, no 1 de mayo).
const sumarMeses = (iso, meses) => {
  const [anio, mes, dia] = iso.split("-").map(Number);
  const destino = new Date(anio, mes - 1 + meses, 1);
  const ultimoDia = new Date(destino.getFullYear(), destino.getMonth() + 1, 0).getDate();
  destino.setDate(Math.min(dia, ultimoDia));
  const mm = String(destino.getMonth() + 1).padStart(2, "0");
  const dd = String(destino.getDate()).padStart(2, "0");
  return `${destino.getFullYear()}-${mm}-${dd}`;
};

fecha.addEventListener("change", () => {
  if (!fecha.value) return;
  proxFecha.value = sumarMeses(fecha.value, 3);
});

// Total automático = suma de los precios
const total = document.getElementById("total");
tbody.addEventListener("input", () => {
  let suma = 0;
  document.querySelectorAll(".precio").forEach(p => suma += parseFloat(p.value) || 0);
  total.value = suma.toFixed(2);
});