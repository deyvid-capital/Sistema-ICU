const CELULARES = '/admin/celulares-formularios/celulares/celulars';
const ASIG = '/admin/celulares-formularios/asig-celulars';
const CARGADORES = '/admin/celulares-formularios/cargador-cels';
const ASIG_CARG = '/admin/celulares-formularios/asig-cargador-cels';
const ENTREGAS = '/admin/celulares-formularios/entrega-celulars';
const RECEPCIONES = '/admin/celulares-formularios/recepcion-celulars';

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
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'cargadores-01', ir: CARGADORES },
    { archivo: 'asignar-cargador-01', ir: ASIG_CARG, resaltar: 'Nueva asignación de cargador' },
    {
        archivo: 'asignar-cargador-02',
        ir: `${ASIG_CARG}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'registrar-entrega-01', ir: ENTREGAS, resaltar: 'Crear entrega de celular' },
    {
        archivo: 'registrar-entrega-02',
        ir: `${ENTREGAS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'registrar-recepcion-01', ir: RECEPCIONES, resaltar: 'Crear recepción de celular' },
];
