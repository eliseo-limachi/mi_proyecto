#!/usr/bin/env node
'use strict';

/**
 * Genera el PDF final con pie de página y numeración.
 * Uso: node print-pdf.js entrada.html salida.pdf
 *
 * Requiere Microsoft Edge o Google Chrome instalado.
 * Usa el protocolo de DevTools (CDP) sin dependencias externas.
 */

const { spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { pathToFileURL } = require('url');

const [, , htmlArg, pdfArg] = process.argv;
if (!htmlArg || !pdfArg) {
    console.error('Uso: node print-pdf.js entrada.html salida.pdf');
    process.exit(1);
}

const html = path.resolve(htmlArg);
const pdf = path.resolve(pdfArg);

const browsers = [
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
];
const browser = browsers.find((p) => fs.existsSync(p));
if (!browser) {
    console.error('No se encontró Edge ni Chrome.');
    process.exit(1);
}

const port = 9333;
const profile = path.join(os.tmpdir(), `pdf-cdp-${Date.now()}`);
const fileUrl = pathToFileURL(html).href;

const child = spawn(browser, [
    '--headless=new',
    '--disable-gpu',
    '--no-first-run',
    '--no-default-browser-check',
    `--remote-debugging-port=${port}`,
    `--user-data-dir=${profile}`,
    fileUrl,
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function waitForDevtools() {
    for (let i = 0; i < 80; i++) {
        try {
            const res = await fetch(`http://127.0.0.1:${port}/json/list`);
            if (res.ok) return res.json();
        } catch (e) { /* todavía no está listo */ }
        await sleep(250);
    }
    throw new Error('El navegador no abrió el puerto de depuración.');
}

function connect(url) {
    return new Promise((resolve, reject) => {
        const ws = new WebSocket(url);
        ws.onopen = () => resolve(ws);
        ws.onerror = (e) => reject(new Error('No se pudo conectar a DevTools.'));
    });
}

(async () => {
    let ws;
    try {
        const targets = await waitForDevtools();
        const page = targets.find((t) => t.type === 'page' && String(t.url).startsWith('file:'))
            || targets.find((t) => t.type === 'page');
        if (!page) throw new Error('No hay una pestaña disponible.');

        ws = await connect(page.webSocketDebuggerUrl);

        let nextId = 0;
        const pending = new Map();
        ws.onmessage = (event) => {
            const msg = JSON.parse(event.data);
            if (msg.id && pending.has(msg.id)) {
                const { resolve, reject } = pending.get(msg.id);
                pending.delete(msg.id);
                if (msg.error) reject(new Error(JSON.stringify(msg.error)));
                else resolve(msg.result);
            }
        };

        const send = (method, params = {}) => new Promise((resolve, reject) => {
            const id = ++nextId;
            pending.set(id, { resolve, reject });
            ws.send(JSON.stringify({ id, method, params }));
        });

        await send('Page.enable');
        await send('Runtime.enable');
        await send('Runtime.evaluate', {
            expression: 'document.readyState',
            returnByValue: true,
        });
        await send('Runtime.evaluate', {
            expression: 'document.fonts ? document.fonts.ready.then(() => true) : true',
            awaitPromise: true,
            returnByValue: true,
        });
        await sleep(400);

        const footer = `
            <div style="width:100%; padding:0 0.59in; font-size:8px; color:#5b6b78;
                        font-family:'Segoe UI',Arial,sans-serif; display:flex;
                        justify-content:space-between; align-items:center;">
                <span>Lubricantes Sapahaqueño · Guía de estudio</span>
                <span>Página <span class="pageNumber"></span> de <span class="totalPages"></span></span>
            </div>`;

        const result = await send('Page.printToPDF', {
            printBackground: true,
            paperWidth: 8.27,
            paperHeight: 11.69,
            marginTop: 0.55,
            marginBottom: 0.7,
            marginLeft: 0.59,
            marginRight: 0.59,
            displayHeaderFooter: true,
            headerTemplate: '<div></div>',
            footerTemplate: footer,
            preferCSSPageSize: false,
        });

        fs.writeFileSync(pdf, Buffer.from(result.data, 'base64'));
        console.log(`PDF generado: ${pdf}`);
    } catch (error) {
        console.error('ERROR:', error.message);
        process.exitCode = 1;
    } finally {
        if (ws) ws.close();
        child.kill();
        await sleep(300);
        try { fs.rmSync(profile, { recursive: true, force: true }); } catch (e) { /* ignorar */ }
    }
})();
