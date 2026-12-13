const USUARIOS = '/admin/users';
const AREAS = '/admin/areas';
const MOVIMIENTOS = '/admin/movimientos';
const EXTERNOS = '/admin/usuarios-externos';

export default [
    { archivo: 'ver-usuarios-01', ir: USUARIOS },
    { archivo: 'registrar-usuario-01', ir: USUARIOS, resaltar: 'Nuevo usuario' },
    {
        archivo: 'registrar-usuario-02',
        ir: `${USUARIOS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    {
        archivo: 'editar-usuario-01',
        ir: USUARIOS,
        pasos: async (page, guia) => {
            await guia.escribir('.fi-ta-search-field input', 'Lucía');
            const href = await page.evaluate(() => {
                const fila = [...document.querySelectorAll('tr, .fi-ta-row')].find((el) =>
                    /Luc[ií]a/i.test(el.textContent ?? ''),
                );
                const link = fila
                    ? [...fila.querySelectorAll('a[href*="/users/"][href$="/edit"]')].find(
                        (a) => a.textContent.replace(/\s+/g, ' ').trim() === 'Editar',
                    )
                    : null;

                return link?.href ?? null;
            });

            if (! href) {
                throw new Error('No se encontró el enlace Editar de Lucía');
            }

            await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
            await guia.esperar();
        },
        completa: true,
        resaltar: 'Guardar cambios',
    },
    {
        archivo: 'contrasena-01',
        ir: USUARIOS,
        pasos: async (page, guia) => {
            await guia.escribir('.fi-ta-search-field input', 'Lucía');
            const href = await page.evaluate(() => {
                const fila = [...document.querySelectorAll('tr, .fi-ta-row')].find((el) =>
                    /Luc[ií]a/i.test(el.textContent ?? ''),
                );
                const link = fila ? fila.querySelector('a[href*="/users/"][href$="/edit"]') : null;

                return link ? link.href.replace(/\/edit$/, '/seguridad') : null;
            });

            if (! href) {
                throw new Error('No se encontró la ficha de Lucía');
            }

            await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
            await guia.esperar();
        },
        resaltar: 'Nueva contraseña',
    },
    { archivo: 'areas-01', ir: AREAS },
    {
        archivo: 'areas-02',
        ir: `${AREAS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    {
        archivo: 'cargos-01',
        ir: AREAS,
        pasos: async (page, guia) => {
            const href = await page.evaluate(() => {
                const link = [...document.querySelectorAll('a[href*="/areas/"]')].find(
                    (a) => /\/areas\/\d+$/.test(a.getAttribute('href') ?? ''),
                );

                return link?.href ?? null;
            });

            if (! href) {
                throw new Error('No se encontró ninguna ficha de área');
            }

            await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
            await guia.esperar();
        },
        completa: true,
        resaltar: 'Cargos',
    },
    { archivo: 'movimientos-01', ir: MOVIMIENTOS },
    { archivo: 'movimientos-02', ir: MOVIMIENTOS, resaltar: 'Nuevo movimiento' },
    {
        archivo: 'movimientos-03',
        ir: `${MOVIMIENTOS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'usuarios-externos-01', ir: EXTERNOS },
    { archivo: 'usuarios-externos-02', ir: EXTERNOS, resaltar: 'Nuevo usuario externo' },
    {
        archivo: 'usuarios-externos-03',
        ir: `${EXTERNOS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    {
        archivo: 'reasignar-todo-01',
        ir: USUARIOS,
        pasos: async (page, guia) => {
            await guia.escribir('.fi-ta-search-field input', 'Martín');
            const href = await page.evaluate(() => {
                const fila = [...document.querySelectorAll('tr, .fi-ta-row')].find((el) =>
                    /Mart[ií]n/i.test(el.textContent ?? ''),
                );
                const edit = fila
                    ? [...fila.querySelectorAll('a[href*="/users/"][href$="/edit"]')].find(
                        (a) => a.textContent.replace(/\s+/g, ' ').trim() === 'Editar',
                    )
                    : null;
                const editHref = edit?.href ?? null;

                return editHref ? editHref.replace(/\/edit\/?$/, '') : null;
            });

            if (! href) {
                throw new Error('No se encontró la ficha de Martín');
            }

            await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
            await guia.esperar();
        },
        resaltar: 'Reasignar todo',
    },
    {
        archivo: 'reasignar-todo-02',
        pasos: async (page, guia) => guia.clic('Reasignar todo'),
        resaltar: 'Sí, reasignar todo',
    },
];
