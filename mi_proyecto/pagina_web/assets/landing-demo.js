/* ============================================================
   Demostración estática para Vercel
   El formulario no guarda en MySQL: arma el mensaje y abre WhatsApp.
   ============================================================ */
(() => {
  'use strict';

  const form = document.getElementById('contactForm');
  if (!form) return;

  const numero = '59169987118';

  const aviso = document.createElement('p');
  aviso.id = 'demoAviso';
  aviso.className = 'form-legal';
  aviso.hidden = true;
  form.appendChild(aviso);

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    const datos = new FormData(form);
    const valor = (clave) => String(datos.get(clave) || '').trim();

    const nombre = valor('nombre');
    const telefono = valor('telefono');
    const email = valor('email');
    const servicio = valor('servicio');
    const mensaje = valor('mensaje');

    const texto = [
      'Hola, quiero reservar un servicio.',
      `Nombre: ${nombre}`,
      `Teléfono: ${telefono}`,
      email ? `Correo: ${email}` : '',
      `Servicio: ${servicio}`,
      `Mensaje: ${mensaje}`,
    ].filter(Boolean).join('\n');

    window.open(`https://wa.me/${numero}?text=${encodeURIComponent(texto)}`, '_blank', 'noopener');

    aviso.hidden = false;
    aviso.textContent = 'Se abrió WhatsApp con tu solicitud. Esta demostración no guarda datos en la base.';
  });
})();
