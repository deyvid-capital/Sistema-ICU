const CARGADORES = '/admin/cargadors';
const ASIG_CARG = '/admin/asignacion-cargadors';
const ENTREGAS = '/admin/entrega-equipos';
const RECEPCIONES = '/admin/recepcion-equipos';
const NOTAS_SALIDA = '/admin/nota-salida-equipos';
const NOTAS_RECEPCION = '/admin/nota-recepcion-equipos';
const MANTENIMIENTOS = '/admin/mantenimiento-equipos';

export default [
    { archivo: 'cargadores-01', ir: CARGADORES },
    { archivo: 'asignar-cargador-01', ir: ASIG_CARG, resaltar: 'Nueva asignación de cargador' },
    { archivo: 'registrar-entrega-01', ir: ENTREGAS, resaltar: 'Crear entrega de equipo' },
    {
        archivo: 'registrar-entrega-02',
        ir: `${ENTREGAS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'registrar-recepcion-01', ir: RECEPCIONES, resaltar: 'Crear recepción de equipo' },
    {
        archivo: 'registrar-recepcion-02',
        ir: `${RECEPCIONES}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'notas-de-salida-01', ir: NOTAS_SALIDA, resaltar: 'Crear nota de salida' },
    { archivo: 'notas-de-recepcion-01', ir: NOTAS_RECEPCION, resaltar: 'Crear nota de recepción' },
    {
        archivo: 'mantenimiento-01',
        ir: `${MANTENIMIENTOS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
];
