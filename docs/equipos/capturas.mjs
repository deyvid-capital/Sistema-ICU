const LISTADO = '/admin/equipos/equipos';

export default [
    { archivo: 'ver-y-buscar-01', ir: LISTADO },
    {
        archivo: 'ver-y-buscar-02',
        ir: LISTADO,
        pasos: async (page, guia) => guia.escribir('input[type="search"]', 'ThinkPad'),
        resaltar: { selector: 'input[type="search"]' },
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
        pasos: async (page, guia) => guia.clic('Cambiar estado'),
        resaltar: 'Aceptar',
    },
    {
        archivo: 'eliminar-01',
        ir: LISTADO,
        pasos: async (page, guia) => guia.clic('Acciones'),
        resaltar: 'Eliminar',
    },
];
