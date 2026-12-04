#!/usr/bin/env node
/**
 * Genera una versión estática de la landing para publicarla en Vercel.
 *
 * Requiere que Apache y MySQL estén encendidos en XAMPP y que la landing
 * funcione en http://localhost/Mi_proyecto/pagina_web/
 *
 * Uso:
 *   node tools/build-vercel.js
 *   node tools/build-vercel.js http://localhost/Mi_proyecto/pagina_web/
 *
 * El resultado es index.html (misma carpeta), que Vercel sirve como portada.
 * El formulario deja de guardar en MySQL y abre WhatsApp.
 */
'use strict';

const fs = require('node:fs');
const path = require('node:path');

const url = process.argv[2] || process.env.LANDING_URL || 'http://localhost/Mi_proyecto/pagina_web/';
const root = path.join(__dirname, '..');
const destino = path.join(root, 'index.html');

async function main() {
  const respuesta = await fetch(url);
  if (!respuesta.ok) {
    throw new Error(`HTTP ${respuesta.status} al abrir ${url}`);
  }

  let html = await respuesta.text();

  // 1) Sin sesión PHP no hay token CSRF que valga.
  html = html.replace(/\s*<input type="hidden" name="csrf" value="[^"]*">/g, '');

  // 2) El formulario ya no envía a contacto.php: abre WhatsApp.
  html = html.replace('action="contacto.php"', 'action="#" data-demo="whatsapp"');

  // 3) Aviso visible en la cabecera del formulario.
  html = html.replace(
    '<span>Respuesta el mismo día hábil</span>',
    '<span>Demo: el formulario abre WhatsApp</span>'
  );

  // 4) Texto legal adaptado a la demostración.
  html = html.replace(
    /<p class="form-legal">[\s\S]*?<\/p>/,
    '<p class="form-legal">Demostración estática: al enviar se abrirá WhatsApp con tu solicitud. No se guarda en la base de datos.</p>'
  );

  // 5) El sistema interno no existe en Vercel: enlazamos al repositorio.
  html = html.replace(
    '<li><a href="../index.html">Sistema interno</a></li>',
    '<li><a href="https://github.com/eliseo-limachi/mi_proyecto" target="_blank" rel="noopener">Código en GitHub</a></li>'
  );

  // 6) Script que convierte el formulario en un enlace a WhatsApp.
  html = html.replace(
    '</body>',
    '    <script src="assets/landing-demo.js"></script>\n</body>'
  );

  fs.writeFileSync(destino, html, 'utf8');

  console.log(`Listo: ${destino}`);
  console.log(`Tamaño: ${(Buffer.byteLength(html) / 1024).toFixed(1)} KB`);
}

main().catch((error) => {
  console.error('Error:', error.message);
  console.error('Verifica que Apache y MySQL estén encendidos en XAMPP.');
  process.exit(1);
});
