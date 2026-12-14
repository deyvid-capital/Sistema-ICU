const ROLES = '/admin/shield/roles';
const ACTIVIDAD = '/admin/activitylogs';
const CONFIGURACION = '/admin/configuracion';

/** Abre el menú de usuario (el nombre, abajo del menú lateral). */
async function abrirMenuDeUsuario(page, guia) {
    await guia.clic('Administrador Demo');
    await guia.esperar();
}

/** Abre la edición del primer rol que no sea super_admin. */
async function editarRolOperativo(page, guia) {
    const href = await page.evaluate(() => {
        const fila = [...document.querySelectorAll('.fi-ta-row, tr')].find((el) =>
            /Consultor/i.test(el.textContent ?? ''),
        );

        return fila?.querySelector('a[href$="/edit"]')?.href ?? null;
    });

    if (! href) {
        throw new Error('No se encontró un rol para editar');
    }

    await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
    await guia.esperar();
}

/** Abre el detalle del cambio de estado del equipo de demostración. */
async function verCambioDeEquipo(page, guia) {
    const href = await page.evaluate(() => {
        const fila = [...document.querySelectorAll('.fi-ta-row, tr')].find((el) => /Equipo #/.test(el.textContent ?? ''));
        const link = [...(fila?.querySelectorAll('a[href*="/activitylogs/"]') ?? [])].find((a) =>
            /\/activitylogs\/[^/]+$/.test(a.getAttribute('href') ?? ''),
        );

        return link?.href ?? null;
    });

    if (! href) {
        throw new Error('No se encontró un registro de actividad');
    }

    await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
    await guia.esperar();
}

/** Abre la página Seguridad de Lucía. */
async function seguridadDeLucia(page, guia) {
    await guia.escribir('.fi-ta-search-field input', 'Lucía');
    const href = await page.evaluate(() => {
        const fila = [...document.querySelectorAll('tr, .fi-ta-row')].find((el) => /Luc[ií]a/i.test(el.textContent ?? ''));
        const link = fila ? fila.querySelector('a[href*="/users/"][href$="/edit"]') : null;

        return link ? link.href.replace(/\/edit$/, '/seguridad') : null;
    });

    if (! href) {
        throw new Error('No se encontró la ficha de Lucía');
    }

    await page.goto(href, { waitUntil: 'networkidle2', timeout: 30000 });
    await guia.esperar();
}

const pestana = (nombre) => async (page, guia) => {
    await guia.clic(nombre);
    await guia.esperar();
};

export default [
    { archivo: 'menu-de-usuario-01', ir: '/admin', pasos: abrirMenuDeUsuario },
    { archivo: 'mi-apariencia-01', ir: '/admin/mi-apariencia', resaltar: 'Guardar cambios' },
    { archivo: 'roles-y-permisos-01', ir: ROLES, resaltar: 'Crear Rol' },
    {
        archivo: 'crear-o-editar-rol-01',
        ir: ROLES,
        pasos: editarRolOperativo,
        resaltar: [{ selector: 'input[placeholder="Recurso, página o permiso…"]' }, 'Marcar todo', 'Seleccionar todos'],
    },
    {
        archivo: 'asignar-roles-01',
        ir: '/admin/users',
        pasos: seguridadDeLucia,
        resaltar: 'Los roles definen qué puede ver y hacer en el sistema.',
    },
    { archivo: 'apariencia-del-panel-01', ir: '/admin/apariencia', resaltar: 'Guardar cambios' },
    { archivo: 'apariencia-del-panel-02', pasos: pestana('Colores') },
    { archivo: 'apariencia-del-panel-03', pasos: pestana('Marca') },
    { archivo: 'apariencia-del-panel-04', pasos: pestana('Perfiles'), resaltar: 'Permitir «Mi apariencia»' },
    { archivo: 'registro-de-actividad-01', ir: ACTIVIDAD, resaltar: 'Exportar CSV' },
    {
        archivo: 'registro-de-actividad-02',
        pasos: async (page, guia) => {
            await guia.clic({ selector: '.fi-ta-filters-trigger-action-ctn button, [title="Filtrar"], .fi-ta-header-toolbar .fi-icon-btn' });
            await guia.esperar();
        },
        resaltar: 'Aplicar filtros',
    },
    { archivo: 'registro-de-actividad-03', ir: ACTIVIDAD, pasos: verCambioDeEquipo },
    { archivo: 'configuraciones-01', ir: `${CONFIGURACION}/archivos`, resaltar: { selector: '.fi-page-sub-navigation-sidebar, .fi-sub-navigation, nav.fi-page-sub-navigation' } },
    { archivo: 'archivos-01', ir: `${CONFIGURACION}/archivos`, resaltar: 'Guardar cambios' },
    { archivo: 'correo-01', ir: `${CONFIGURACION}/correo`, resaltar: 'Enviar correo de prueba' },
    { archivo: 'ajustes-de-firma-01', ir: `${CONFIGURACION}/firma-digital`, resaltar: 'Guardar cambios' },
    { archivo: 'firmas-digitales-01', ir: `${CONFIGURACION}/firmas-digitales`, resaltar: 'Asignar firma' },
    { archivo: 'microsoft-365-01', ir: `${CONFIGURACION}/microsoft-365`, resaltar: 'Probar conexión' },
    { archivo: 'sincronizacion-de-licencias-01', ir: `${CONFIGURACION}/sincronizacion-licencias`, resaltar: 'Sincronizar todo' },
];
