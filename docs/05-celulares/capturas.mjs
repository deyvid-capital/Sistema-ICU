const CELULARES = '/admin/celulares-formularios/celulares/celulars';
const ASIG = '/admin/celulares-formularios/asig-celulars';
const CARGADORES = '/admin/celulares-formularios/cargador-cels';
const ASIG_CARG = '/admin/celulares-formularios/asig-cargador-cels';
const ENTREGAS = '/admin/celulares-formularios/entrega-celulars';
const RECEPCIONES = '/admin/celulares-formularios/recepcion-celulars';

/** Fecha fija de la base demo (evita capturas distintas cada día). */
const FECHA = '15/06/2026';

async function fijarFecha(guia, sufijoId) {
    await guia.escribir(`input[id$="${sufijoId}"]`, FECHA);
}

export default [
    { archivo: 'ver-celulares-01', ir: CELULARES },
    { archivo: 'registrar-celular-01', ir: CELULARES, resaltar: 'Nuevo celular' },
    {
        archivo: 'registrar-celular-02',
        ir: `${CELULARES}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'asignar-celular-01', ir: ASIG, resaltar: 'Nueva asignación de celular' },
    {
        archivo: 'asignar-celular-02',
        ir: `${ASIG}/create`,
        pasos: async (page, guia) => fijarFecha(guia, 'fecha_ini'),
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'cargadores-01', ir: CARGADORES },
    { archivo: 'asignar-cargador-01', ir: ASIG_CARG, resaltar: 'Nueva asignación de cargador' },
    { archivo: 'registrar-entrega-01', ir: ENTREGAS, resaltar: 'Crear entrega de celular' },
    {
        archivo: 'registrar-entrega-02',
        ir: `${ENTREGAS}/create`,
        pasos: async (page, guia) => fijarFecha(guia, 'fecha'),
        completa: true,
        resaltar: 'Crear',
    },
    {
        archivo: 'registrar-recepcion-01',
        ir: RECEPCIONES,
        resaltar: 'Crear recepción de celular',
    },
];
