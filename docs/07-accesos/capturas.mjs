const USUARIOS = '/admin/users';
const DAZA = '/admin/acceso-dazas';
const SHAREPOINT = '/admin/acceso-sharepoints';
const SISTEMAS = '/admin/acceso-sistemas';
const WIFI = '/admin/acceso-internets';
const VIRTUALES = '/admin/acceso-virtuals';

async function irARecursosDeLucia(page, guia) {
    await guia.escribir('.fi-ta-search-field input', 'Lucía');
    const href = await page.evaluate(() => {
        const fila = [...document.querySelectorAll('tr, .fi-ta-row')].find((el) =>
            /Luc[ií]a/i.test(el.textContent ?? ''),
        );
        const edit = fila
            ? [...fila.querySelectorAll('a[href*="/users/"][href$="/edit"]')].find(
                (a) => a.textContent.replace(/\s+/g, ' ').trim() === 'Editar',
            )
            : null;
        const editHref = edit?.href ?? null;

        return editHref ? editHref.replace(/\/edit\/?$/, '/recursos') : null;
    });

    if (! href) {
        throw new Error('No se encontró la ficha de recursos de Lucía');
    }

    await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
    await guia.esperar();
}

export default [
    {
        archivo: 'azure-ad-01',
        ir: USUARIOS,
        pasos: irARecursosDeLucia,
        completa: true,
        resaltar: 'Azure AD',
    },
    { archivo: 'accesos-daza-01', ir: DAZA },
    {
        archivo: 'accesos-daza-02',
        ir: `${DAZA}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-sharepoint-01', ir: SHAREPOINT },
    {
        archivo: 'accesos-sharepoint-02',
        ir: `${SHAREPOINT}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-sistemas-01', ir: SISTEMAS },
    {
        archivo: 'accesos-sistemas-02',
        ir: `${SISTEMAS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-wifi-01', ir: WIFI },
    {
        archivo: 'accesos-wifi-02',
        ir: `${WIFI}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-virtuales-01', ir: VIRTUALES },
    {
        archivo: 'accesos-virtuales-02',
        ir: `${VIRTUALES}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    {
        archivo: 'unidades-compartidas-01',
        ir: USUARIOS,
        pasos: irARecursosDeLucia,
        completa: true,
        resaltar: 'Unidades compartidas',
    },
];
