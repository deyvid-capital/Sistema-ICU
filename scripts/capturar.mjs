/**
 * Toma las capturas de la guía de usuario. Lo lanza `artisan guia:capturar`
 * contra la copia de demostración del sistema; no se corre a mano.
 *
 * Cada capítulo tiene su receta en `docs/<nn>-<capitulo>/capturas.mjs`,
 * que exporta una lista de capturas:
 *
 *   {
 *     archivo: 'registrar-01',          // -> img/registrar-01.webp
 *     ir: '/admin/equipos/equipos',     // opcional: si falta, sigue en la pantalla anterior
 *     pasos: async (page, guia) => {},  // opcional: interacción previa (clics, escribir)
 *     resaltar: 'Nuevo equipo',         // opcional: texto visible, { selector }, o una lista
 *     sinSesion: true,                  // opcional: pantalla pública (login)
 *     completa: true,                   // opcional: captura la página entera, no solo lo visible
 *   }
 *
 * `guia` trae ayudas: guia.clic('Texto'), guia.escribir(selector, texto) y guia.esperar().
 */
import { mkdir } from 'node:fs/promises';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import puppeteer from 'puppeteer';

const config = {
    url: process.env.GUIA_URL,
    email: process.env.GUIA_EMAIL,
    password: process.env.GUIA_PASSWORD,
    ruta: process.env.GUIA_RUTA,
    capitulos: (process.env.GUIA_CAPITULOS ?? '').split(',').filter(Boolean),
    chrome: process.env.GUIA_CHROME || undefined,
};

const VENTANA = { width: 1440, height: 900, deviceScaleFactor: 1 };
const INTERACTIVOS = 'a, button, [role="button"], [role="tab"], [role="menuitem"], label, th, legend, h1, h2, h3';

/** Espera a que Livewire y la red se queden quietos y las fuentes estén cargadas. */
async function esperar(page) {
    await page.waitForNetworkIdle({ idleTime: 400, timeout: 20000 }).catch(() => {});
    await page.evaluate(() => document.fonts.ready);
    await new Promise((listo) => setTimeout(listo, 250));
}

/** Primer elemento visible cuyo texto es exactamente `texto`. */
async function buscarPorTexto(page, texto) {
    const elemento = await page.evaluateHandle(
        (texto, selector) => {
            const visible = (el) => {
                const caja = el.getBoundingClientRect();
                return caja.width > 0 && caja.height > 0 && getComputedStyle(el).visibility !== 'hidden';
            };
            const limpio = (el) => el.textContent.replace(/\s+/g, ' ').trim();
            const buscarEn = (lista) => [...lista].find((el) => visible(el) && limpio(el) === texto);

            return buscarEn(document.querySelectorAll(selector)) ?? buscarEn(document.querySelectorAll('span, p, div')) ?? null;
        },
        texto,
        INTERACTIVOS,
    );

    return elemento.asElement();
}

async function localizar(page, objetivo) {
    const elemento =
        typeof objetivo === 'string' ? await buscarPorTexto(page, objetivo) : await page.$(objetivo.selector);

    if (!elemento) {
        throw new Error(`No se encontró en pantalla: ${JSON.stringify(objetivo)}`);
    }

    return elemento;
}

/** Dibuja un marco numerado sobre cada objetivo: "aquí se hace clic". */
async function resaltar(page, objetivos) {
    const lista = Array.isArray(objetivos) ? objetivos : [objetivos];

    const primero = await localizar(page, lista[0]);
    await primero.evaluate((el) => el.scrollIntoView({ block: 'center', behavior: 'instant' }));

    for (const [indice, objetivo] of lista.entries()) {
        const elemento = await localizar(page, objetivo);

        await elemento.evaluate(
            (el, numero, total) => {
                const caja = el.getBoundingClientRect();
                // Con varios objetivos el marco va ajustado, para que no se pisen si son contiguos.
                const margen = total > 1 ? 0 : 6;
                const marco = document.createElement('div');
                marco.dataset.guiaResaltado = '';
                Object.assign(marco.style, {
                    position: 'fixed',
                    boxSizing: 'border-box',
                    left: `${caja.left - margen}px`,
                    top: `${caja.top - margen}px`,
                    width: `${caja.width + margen * 2}px`,
                    height: `${caja.height + margen * 2}px`,
                    border: '3px solid #e11d48',
                    borderRadius: '10px',
                    boxShadow: '0 0 0 4px rgba(225, 29, 72, 0.25)',
                    zIndex: '2147483647',
                    pointerEvents: 'none',
                });

                if (total > 1) {
                    const numeroEl = document.createElement('div');
                    numeroEl.textContent = String(numero);
                    Object.assign(numeroEl.style, {
                        position: 'absolute',
                        left: '-14px',
                        top: '-14px',
                        width: '26px',
                        height: '26px',
                        borderRadius: '9999px',
                        background: '#e11d48',
                        color: '#fff',
                        font: '700 14px/26px system-ui, sans-serif',
                        textAlign: 'center',
                    });
                    marco.appendChild(numeroEl);
                }

                document.body.appendChild(marco);
            },
            indice + 1,
            lista.length,
        );
    }
}

async function quitarResaltados(page) {
    await page.evaluate(() => document.querySelectorAll('[data-guia-resaltado]').forEach((el) => el.remove()));
}

/** Ayudas que recibe `pasos` en las recetas. */
function ayudas(page) {
    return {
        esperar: () => esperar(page),
        clic: async (objetivo) => {
            const elemento = await localizar(page, objetivo);
            await elemento.evaluate((el) => el.scrollIntoView({ block: 'center', behavior: 'instant' }));
            await elemento.click();
            await esperar(page);
        },
        escribir: async (selector, texto) => {
            await page.waitForSelector(selector, { visible: true, timeout: 10000 });
            await page.click(selector, { clickCount: 3 });
            await page.type(selector, texto, { delay: 15 });
            await esperar(page);
        },
    };
}

async function nuevaPagina(contexto) {
    const page = await contexto.newPage();
    await page.setViewport(VENTANA);
    await page.emulateMediaFeatures([
        { name: 'prefers-color-scheme', value: 'light' },
        { name: 'prefers-reduced-motion', value: 'reduce' },
    ]);

    return page;
}

async function iniciarSesion(page) {
    await page.goto(`${config.url}/admin/login`, { waitUntil: 'networkidle2' });
    await page.waitForSelector('input[type="email"]', { visible: true, timeout: 10000 });
    await page.click('input[type="email"]', { clickCount: 3 });
    await page.type('input[type="email"]', config.email, { delay: 15 });
    await page.click('input[type="password"]', { clickCount: 3 });
    await page.type('input[type="password"]', config.password, { delay: 15 });
    await page.click('button[type="submit"]');

    // Livewire redirige sin full page reload: esperar a salir de /login.
    try {
        await page.waitForFunction(
            () => !window.location.pathname.includes('/login'),
            { timeout: 30000 },
        );
        await page.waitForNetworkIdle({ idleTime: 500, timeout: 15000 }).catch(() => {});
    } catch {
        const texto = await page.evaluate(() => document.body?.innerText?.slice(0, 800) ?? '');
        throw new Error(
            'No se pudo iniciar sesión con el usuario de demostración.\n'
            + `URL: ${page.url()}\n`
            + `Pantalla:\n${texto}`,
        );
    }
}

async function tomarCaptura(page, capitulo, captura) {
    if (captura.ir) {
        await page.goto(config.url + captura.ir, { waitUntil: 'networkidle2', timeout: 30000 });
    }

    await esperar(page);

    if (captura.pasos) {
        await captura.pasos(page, ayudas(page));
        await esperar(page);
    }

    // Página completa: se agranda la ventana al alto del contenido en vez de usar
    // fullPage, que descoloca el menú lateral fijo.
    if (captura.completa) {
        const alto = await page.evaluate(() => document.documentElement.scrollHeight);
        await page.setViewport({ ...VENTANA, height: Math.max(alto, VENTANA.height) });
        await esperar(page);
    }

    if (captura.resaltar) {
        await resaltar(page, captura.resaltar);
    }

    const destino = path.join(config.ruta, capitulo, 'img', `${captura.archivo}.webp`);
    await mkdir(path.dirname(destino), { recursive: true });
    await page.screenshot({ path: destino, type: 'webp', quality: 85 });
    await quitarResaltados(page);

    if (captura.completa) {
        await page.setViewport(VENTANA);
    }
}

const navegador = await puppeteer.launch({
    headless: true,
    executablePath: config.chrome,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--lang=es'],
});

const fallos = [];
let tomadas = 0;

try {
    let conSesion = await nuevaPagina(navegador.defaultBrowserContext());
    await iniciarSesion(conSesion);

    const contextoPublico = await navegador.createBrowserContext();
    const sinSesion = await nuevaPagina(contextoPublico);

    for (const capitulo of config.capitulos) {
        const receta = (await import(pathToFileURL(path.join(config.ruta, capitulo, 'capturas.mjs')).href)).default;
        console.log(`\n${capitulo}`);

        for (const captura of receta) {
            // Cada pantalla nueva se abre en una pestaña limpia: así las peticiones que la
            // anterior dejó en curso (consultas periódicas de Livewire) no interfieren.
            // La sesión sigue: las cookies son del navegador, no de la pestaña.
            if (captura.ir && ! captura.sinSesion) {
                const anterior = conSesion;
                conSesion = await nuevaPagina(navegador.defaultBrowserContext());
                await anterior.close();
            }

            try {
                await tomarCaptura(captura.sinSesion ? sinSesion : conSesion, capitulo, captura);
                tomadas++;
                console.log(`  ✓ ${captura.archivo}`);
            } catch (error) {
                fallos.push(`${capitulo}/${captura.archivo}: ${error.message}`);
                console.log(`  ✗ ${captura.archivo} — ${error.message}`);
            }
        }
    }
} finally {
    await navegador.close();
}

console.log(`\n${tomadas} capturas guardadas, ${fallos.length} con error.`);

if (fallos.length > 0) {
    process.exitCode = 1;
}
