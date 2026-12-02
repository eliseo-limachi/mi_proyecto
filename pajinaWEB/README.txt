# pajinaWEB

Landing page de Lubricantes Sapahaqueño (copia independiente dentro del proyecto).

## Abrir
- http://localhost/Mi_proyecto/pajinaWEB/

## Archivos
- index.php: página principal
- contacto.php: procesa el formulario
- api/landing.php: API JSON (stats/productos)
- landing-config.php: edita marca, WhatsApp, dirección, horario
- landing-bootstrap.php: sesión, cabeceras de seguridad y CSRF
- landing-data.php: conexión MySQL, consultas y datos de respaldo
- sql/landing.sql: tablas productos_aceite y mensajes_contacto
- GUIA-ESTUDIO.md: guía completa de PHP, MySQL, API, servidor, seguridad y más
- GUIA-ESTUDIO.pdf: la misma guía en PDF (38 páginas, con índice y numeración)
- docs/GUIA-ESTUDIO.html: versión HTML de la guía, útil para imprimir
- tools/md-to-html.js: convierte la guía Markdown a HTML
- tools/print-pdf.js: genera el PDF con numeración de páginas

## Regenerar el PDF
node tools/md-to-html.js GUIA-ESTUDIO.md docs/GUIA-ESTUDIO.html
node tools/print-pdf.js docs/GUIA-ESTUDIO.html GUIA-ESTUDIO.pdf

## Nota
Usa la misma base de datos tarjeta_control del proyecto. El sistema interno original sigue en la carpeta raíz (../index.html).
