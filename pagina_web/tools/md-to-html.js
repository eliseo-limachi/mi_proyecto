#!/usr/bin/env node
'use strict';

/**
 * Conversor Markdown -> HTML para la guía de estudio.
 * Uso: node md-to-html.js entrada.md salida.html
 *
 * Soporta: títulos, párrafos, negritas, código en línea, enlaces,
 * bloques de código, tablas, listas (incluidas anidadas), citas,
 * separadores y checklist. No requiere dependencias externas.
 */

const fs = require('fs');

const [, , inFile, outFile] = process.argv;
if (!inFile || !outFile) {
    console.error('Uso: node md-to-html.js entrada.md salida.html');
    process.exit(1);
}

let md = fs.readFileSync(inFile, 'utf8').replace(/^\uFEFF/, '');
md = md.replace(/\r\n?/g, '\n');

const esc = (s) => String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

const stripTags = (s) => s.replace(/<[^>]+>/g, '');

const docTitle = (md.match(/^#\s+(.+)$/m) || [, 'Guía de estudio'])[1];
const parts = docTitle.split(/\s+[—–-]\s+/);
const coverTitle = parts[0].trim();
const coverSubtitle = parts.slice(1).join(' — ').trim();

let h2count = 0;

function inline(text) {
    let out = esc(text);

    // Checklist: - [ ] / - [x]
    out = out.replace(/^\[ \]\s+/, '☐ ');
    out = out.replace(/^\[[xX]\]\s+/, '☑ ');

    // Proteger código en línea para no aplicar negritas dentro de él.
    const codes = [];
    out = out.replace(/`([^`]+)`/g, (m, c) => {
        codes.push(c);
        return `\u0000C${codes.length - 1}\u0000`;
    });

    out = out.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    out = out.replace(/(^|[\s(])\*([^*\n]+)\*/g, '$1<em>$2</em>');
    out = out.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2">$1</a>');

    out = out.replace(/\u0000C(\d+)\u0000/g, (m, i) => `<code>${codes[Number(i)]}</code>`);

    return out;
}

function splitRow(line) {
    let s = line.trim();
    if (s.startsWith('|')) s = s.slice(1);
    if (s.endsWith('|')) s = s.slice(0, -1);
    return s.split('|').map((c) => c.trim().replace(/\\\|/g, '|'));
}

function isTableStart(lines, i) {
    return lines[i].trim().startsWith('|')
        && i + 1 < lines.length
        && /^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?\s*$/.test(lines[i + 1]);
}

function parseBlocks(lines) {
    let i = 0;
    const out = [];

    while (i < lines.length) {
        const line = lines[i];

        if (!line.trim()) { i++; continue; }

        // Bloques de código
        const fence = line.match(/^```(.*)$/);
        if (fence) {
            const lang = fence[1].trim();
            const code = [];
            i++;
            while (i < lines.length && !/^```/.test(lines[i])) {
                code.push(lines[i]);
                i++;
            }
            if (i < lines.length) i++;
            out.push(
                `<div class="code-card">${lang ? `<span class="code-lang">${esc(lang)}</span>` : ''}` +
                `<pre><code>${esc(code.join('\n'))}</code></pre></div>`
            );
            continue;
        }

        // Títulos
        const heading = line.match(/^(#{1,6})\s+(.*)$/);
        if (heading) {
            const level = heading[1].length;
            const text = inline(heading[2].trim());
            if (level === 1) {
                // El título principal se muestra en la portada.
                i++;
                continue;
            }
            if (level === 2) {
                h2count++;
                out.push(`<h2 id="s${h2count}">${text}</h2>`);
            } else {
                out.push(`<h${level}>${text}</h${level}>`);
            }
            i++;
            continue;
        }

        // Separador horizontal.
        // Si justo sigue un h2, se omite: el h2 ya empieza en página nueva
        // y un <hr> suelto podría quedar solo en una hoja.
        if (/^\s*---+\s*$/.test(line)) {
            let j = i + 1;
            while (j < lines.length && !lines[j].trim()) j++;
            if (!(j < lines.length && /^##\s/.test(lines[j]))) {
                out.push('<hr>');
            }
            i++;
            continue;
        }

        // Tablas
        if (isTableStart(lines, i)) {
            const head = splitRow(lines[i]);
            const sep = splitRow(lines[i + 1]);
            const aligns = sep.map((c) => {
                const l = c.startsWith(':');
                const r = c.endsWith(':');
                if (l && r) return 'center';
                if (r) return 'right';
                if (l) return 'left';
                return '';
            });
            i += 2;

            const rows = [];
            while (i < lines.length && lines[i].trim().startsWith('|')) {
                rows.push(splitRow(lines[i]));
                i++;
            }

            out.push('<table>');
            out.push('<thead><tr>');
            head.forEach((cell, idx) => {
                const a = aligns[idx] ? ` style="text-align:${aligns[idx]}"` : '';
                out.push(`<th${a}>${inline(cell)}</th>`);
            });
            out.push('</tr></thead>');
            out.push('<tbody>');
            rows.forEach((row) => {
                out.push('<tr>');
                row.forEach((cell, idx) => {
                    const a = aligns[idx] ? ` style="text-align:${aligns[idx]}"` : '';
                    out.push(`<td${a}>${inline(cell)}</td>`);
                });
                out.push('</tr>');
            });
            out.push('</tbody></table>');
            continue;
        }

        // Citas (pueden contener código, por eso se procesan recursivamente)
        if (/^>\s?/.test(line)) {
            const quoteLines = [];
            while (i < lines.length && /^>\s?/.test(lines[i])) {
                quoteLines.push(lines[i].replace(/^>\s?/, ''));
                i++;
            }
            out.push(`<blockquote>${parseBlocks(quoteLines)}</blockquote>`);
            continue;
        }

        // Listas
        if (/^\s*([-*]|\d+\.)\s+/.test(line)) {
            const [listHtml, next] = parseList(lines, i);
            out.push(listHtml);
            i = next;
            continue;
        }

        // Párrafo
        const para = [line.trim()];
        i++;
        while (i < lines.length && lines[i].trim() && !/^(#{1,6}\s|```|>|\s*([-*]|\d+\.)\s+|---+\s*$)/.test(lines[i])) {
            if (lines[i].trim().startsWith('|')) break;
            para.push(lines[i].trim());
            i++;
        }
        out.push(`<p>${inline(para.join(' '))}</p>`);
    }

    return out.join('\n');
}

function parseList(lines, start) {
    const first = lines[start];
    const indent = first.match(/^\s*/)[0].length;
    const ordered = /^\s*\d+\.\s+/.test(first);
    const tag = ordered ? 'ol' : 'ul';
    const out = [`<${tag}>`];
    let i = start;

    while (i < lines.length) {
        const line = lines[i];
        if (!line.trim()) break;

        const m = line.match(/^(\s*)([-*]|\d+\.)\s+(.*)$/);
        if (!m) break;

        const ind = m[1].length;
        if (ind < indent) break;
        if (ind > indent) break;

        const itemOrdered = /^\d+\.$/.test(m[2]);
        if (itemOrdered !== ordered) break;

        let html = `<li>${inline(m[3])}`;
        i++;

        if (i < lines.length && /^\s*([-*]|\d+\.)\s+/.test(lines[i])) {
            const nextIndent = lines[i].match(/^\s*/)[0].length;
            if (nextIndent > indent) {
                const [nested, next] = parseList(lines, i);
                html += nested;
                i = next;
            }
        }

        out.push(html + '</li>');
    }

    out.push(`</${tag}>`);
    return [out.join('\n'), i];
}

const body = parseBlocks(md.split('\n'));

// Extraer índice de secciones de segundo nivel.
const toc = [];
body.replace(/<h2 id="s(\d+)">(.*?)<\/h2>/g, (m, id, label) => {
    toc.push(`<li><a href="#s${id}">${stripTags(label)}</a></li>`);
    return m;
});

const now = new Date();
const meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
    'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const fecha = `${meses[now.getMonth()]} de ${now.getFullYear()}`;

const html = `<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${esc(coverTitle)} — ${esc(coverSubtitle)}</title>
<style>
  :root{
    --navy:#08131f;
    --navy-2:#102438;
    --gold:#d9a900;
    --gold-soft:#f6e6b4;
    --ink:#1b2a36;
    --muted:#5b6b78;
    --line:#d8e2ea;
    --paper:#ffffff;
    --soft:#f4f8fb;
  }
  *{ box-sizing:border-box; }
  html,body{ margin:0; padding:0; }
  body{
    font-family:"Segoe UI","Calibri","Helvetica Neue",Arial,sans-serif;
    color:var(--ink);
    font-size:10.6pt;
    line-height:1.55;
    background:var(--paper);
    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;
  }
  a{ color:#0b5c8a; text-decoration:none; }
  p{ margin:0 0 .62em; }
  strong{ color:#0d2233; }

  .cover{
    min-height:247mm;
    display:flex;
    flex-direction:column;
    justify-content:center;
    padding:8mm 6mm;
    page-break-after:always;
    break-after:page;
  }
  .cover .rule{
    width:64px;height:5px;background:var(--gold);
    margin-bottom:16px;border-radius:3px;
  }
  .cover .kicker{
    text-transform:uppercase;
    letter-spacing:.22em;
    font-size:9.5pt;
    font-weight:700;
    color:var(--muted);
    margin-bottom:10px;
  }
  .cover h1{
    font-size:36pt;
    line-height:1.06;
    margin:0 0 10px;
    color:var(--navy);
    letter-spacing:-.02em;
  }
  .cover .brand{
    font-size:17pt;
    font-weight:600;
    color:var(--navy-2);
    margin:0 0 22px;
  }
  .cover .tags{
    font-size:9.6pt;
    color:var(--muted);
    border-top:1px solid var(--line);
    border-bottom:1px solid var(--line);
    padding:12px 0;
    margin:0 0 26px;
    line-height:1.8;
  }
  .cover .meta{
    font-size:9.4pt;
    color:var(--muted);
    line-height:1.75;
  }
  .cover .meta b{ color:var(--ink); }

  /* El primer h2 de <main> ya fuerza el salto de página;
     no agregamos otro aquí para evitar una hoja en blanco. */
  .toc-page{ }
  .toc-page h2{
    font-size:19pt;
    color:var(--navy);
    margin:0 0 14px;
    padding-bottom:8px;
    border-bottom:2px solid var(--gold);
    break-before:auto;
  }
  .toc{
    columns:2;
    column-gap:24px;
    font-size:9.9pt;
  }
  .toc ol{ margin:0; padding-left:18px; }
  .toc li{ margin:0 0 5px; break-inside:avoid; }
  .toc a{ color:var(--ink); }

  main h2{
    font-size:17pt;
    color:var(--navy);
    margin:0 0 12px;
    padding-bottom:7px;
    border-bottom:2px solid var(--gold);
    break-before:page;
    page-break-before:always;
  }
  main h3{
    font-size:12.4pt;
    color:var(--navy-2);
    margin:18px 0 7px;
    break-after:avoid;
    page-break-after:avoid;
  }
  main h4{
    font-size:11pt;
    color:var(--navy-2);
    margin:14px 0 6px;
    break-after:avoid;
  }
  main p, main li{ orphans:2; widows:2; }
  ul,ol{ margin:0 0 .8em; padding-left:20px; }
  li{ margin:0 0 3px; }
  hr{
    border:0;
    height:1px;
    background:var(--line);
    margin:16px 0;
  }
  blockquote{
    margin:12px 0;
    padding:10px 14px;
    background:#fbf7e8;
    border-left:4px solid var(--gold);
    color:#3b4a56;
    border-radius:0 6px 6px 0;
    break-inside:avoid;
  }
  blockquote p:last-child{ margin-bottom:0; }

  code{
    font-family:"Consolas","Cascadia Mono","Courier New",monospace;
    font-size:.9em;
    background:#eef3f7;
    border:1px solid #dbe6ee;
    border-radius:4px;
    padding:1px 4px;
    color:#123449;
  }
  .code-card{
    position:relative;
    margin:10px 0 14px;
    background:#f7fafc;
    border:1px solid #dbe6ee;
    border-left:4px solid var(--gold);
    border-radius:6px;
    padding:10px 12px 8px;
    break-inside:avoid;
    page-break-inside:avoid;
  }
  .code-lang{
    position:absolute;
    top:6px;
    right:8px;
    font-family:"Segoe UI",Arial,sans-serif;
    font-size:7.4pt;
    font-weight:700;
    letter-spacing:.08em;
    text-transform:uppercase;
    color:#7a8a97;
  }
  .code-card pre{
    margin:0;
    padding:4px 0;
    white-space:pre-wrap;
    overflow-wrap:anywhere;
    word-break:break-word;
  }
  .code-card code{
    background:none;
    border:0;
    padding:0;
    font-size:8.9pt;
    line-height:1.5;
    color:#17313f;
  }

  table{
    width:100%;
    border-collapse:collapse;
    margin:10px 0 16px;
    font-size:9.2pt;
    break-inside:auto;
  }
  thead{ display:table-header-group; }
  tr{ break-inside:avoid; page-break-inside:avoid; }
  th,td{
    border:1px solid #d3e0e8;
    padding:6px 8px;
    vertical-align:top;
    text-align:left;
  }
  th{
    background:#e9f2f8;
    color:#0d2233;
    font-weight:700;
  }
  tbody tr:nth-child(even){ background:#f8fbfd; }
  td code, th code{ font-size:.88em; }

  .toc a, main a{ text-decoration:underline; text-decoration-color:#b9d3e2; }

  @page{
    size:A4;
    margin:16mm 15mm 16mm;
  }
  @media print{
    body{ font-size:10.2pt; }
    .cover{ min-height:255mm; }
  }
</style>
</head>
<body>

<header class="cover">
  <div class="rule"></div>
  <div class="kicker">Guía de estudio del proyecto</div>
  <h1>${esc(coverTitle)}</h1>
  <div class="brand">${esc(coverSubtitle)}</div>
  <div class="tags">
    PHP · MySQL / MariaDB · API JSON · Servidor Apache · Seguridad web<br>
    Cloud (preparado) · Contenedores (ejemplo didáctico) · HTML · CSS · JavaScript
  </div>
  <div class="meta">
    <b>Proyecto:</b> landing page de Lubricantes Sapahaqueño<br>
    <b>Ruta:</b> C:\\xampp\\htdocs\\Mi_proyecto\\pajinaWEB<br>
    <b>Fecha:</b> ${esc(fecha)}<br>
    <b>Contenido:</b> tecnologías usadas, códigos principales, seguridad,<br>
    despliegue, autoevaluación y glosario.
  </div>
</header>

<section class="toc-page">
  <h2>Índice</h2>
  <nav class="toc">
    <ol>
      ${toc.join('\n      ')}
    </ol>
  </nav>
</section>

<main>
${body}
</main>

</body>
</html>
`;

fs.writeFileSync(outFile, html, 'utf8');
console.log(`HTML generado: ${outFile}`);
