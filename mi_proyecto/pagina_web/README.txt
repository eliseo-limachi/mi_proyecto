# pagina_web

Landing page de Lubricantes Sapahaqueño (copia independiente dentro del proyecto).

## Abrir
- http://localhost/Mi_proyecto/pagina_web/

## Archivos
- index.php: página principal (versión PHP con MySQL)
- index.html: versión estática generada para Vercel
- contacto.php: procesa el formulario y guarda en MySQL
- api/landing.php: API JSON (stats/productos)
- landing-config.php: edita marca, WhatsApp, dirección, horario
- landing-bootstrap.php: sesión, cabeceras de seguridad y CSRF
- landing-data.php: conexión MySQL, consultas y datos de respaldo
- sql/landing.sql: tablas productos_aceite y mensajes_contacto
- GUIA-ESTUDIO.pdf: guía completa en PDF (38 páginas, con índice y numeración)
- docs/GUIA-ESTUDIO.html: versión HTML de la guía, útil para imprimir
- tools/md-to-html.js: convierte la guía Markdown a HTML
- tools/print-pdf.js: genera el PDF con numeración de páginas
- tools/build-vercel.js: genera index.html estático para Vercel

## Publicar en Vercel (demo estática)
Vercel no ejecuta PHP ni MySQL. Para mostrar el diseño:

```
node tools/build-vercel.js
```

Luego, en Vercel: importar el repositorio, elegir **Root Directory: pagina_web**,
Framework Preset **Other** y desplegar. El formulario abre WhatsApp en lugar de
guardar en la base de datos.

## Regenerar el PDF
```
node tools/md-to-html.js GUIA-ESTUDIO.md docs/GUIA-ESTUDIO.html
node tools/print-pdf.js docs/GUIA-ESTUDIO.html GUIA-ESTUDIO.pdf
```

## Nota
Usa la misma base de datos tarjeta_control del proyecto. El sistema interno
original sigue en la carpeta raíz (../index.html).
