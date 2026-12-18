const LISTADO = '/admin/equipos';
const RECIBOS = '/admin/recibo-equipos';
const SOPORTE_EXTERNO = '/admin/personal-externo-soporte-tecnicos';

export default [
    { archivo: 'ver-y-buscar-01', ir: LISTADO },
    {
        archivo: 'ver-y-buscar-02',
        ir: LISTADO,
        // Buscador de la tabla (.fi-ta-search-field), no el buscador global del panel.
        pasos: async (page, guia) => guia.escribir('.fi-ta-search-field input', 'ThinkPad'),
        resaltar: { selector: '.fi-ta-search-field' },
    },
    {
        archivo: 'ver-y-buscar-03',
        ir: LISTADO,
        pasos: async (page, guia) => guia.clic('Acciones'),
        resaltar: 'Ver',
    },
    { archivo: 'registrar-01', ir: LISTADO, resaltar: 'Nuevo equipo' },
    {
        archivo: 'registrar-02',
        ir: `${LISTADO}/create`,
        pasos: async (page, guia) => guia.escribir('input[id$="service_tag"]', 'DM7X4N9'),
        resaltar: 'Crear',
        completa: true,
    },
    {
        archivo: 'editar-y-estado-01',
        ir: LISTADO,
        pasos: async (page, guia) => guia.clic('Acciones'),
        resaltar: ['Editar', 'Cambiar estado'],
    },
    {
        archivo: 'editar-y-estado-02',
        pasos: async (page, guia) => {
            await guia.clic('Cambiar estado');
            await page.evaluate(() => {
                const modal = document.querySelector('.fi-modal');
                const btn = modal?.querySelector('button[aria-haspopup="listbox"], [role="combobox"], .fi-select-input-btn');
                if (btn) btn.click();
            });
            await guia.esperar();
            await page.evaluate(() => {
                const opciones = [...document.querySelectorAll('[role="option"], .fi-select-input-option')];
                const mant = opciones.find((el) => /En mantenimiento/i.test(el.textContent ?? ''));
                if (mant) mant.click();
            });
            await guia.esperar();
        },
        resaltar: 'Aceptar',
    },
    {
        archivo: 'eliminar-01',
        ir: LISTADO,
        pasos: async (page, guia) => guia.clic('Acciones'),
        resaltar: 'Eliminar',
    },
    { archivo: 'recibos-01', ir: RECIBOS },
    { archivo: 'recibos-02', ir: RECIBOS, resaltar: 'Nuevo recibo de equipo' },
    {
        archivo: 'recibos-03',
        ir: `${RECIBOS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    {
        archivo: 'catalogos-01',
        ir: `${LISTADO}/create`,
        resaltar: 'Hardware',
    },
    { archivo: 'soporte-externo-01', ir: SOPORTE_EXTERNO },
    { archivo: 'soporte-externo-02', ir: SOPORTE_EXTERNO, resaltar: 'Crear soporte externo' },
    {
        archivo: 'soporte-externo-03',
        ir: `${SOPORTE_EXTERNO}/create`,
        resaltar: 'Crear',
    },
];
