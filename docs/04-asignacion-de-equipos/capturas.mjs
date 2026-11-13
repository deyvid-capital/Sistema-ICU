const ASIG = '/admin/asignacion-formularios/asignacion-equipos';
const CARGADORES = '/admin/equipos/cargadors';
const ASIG_CARG = '/admin/asignacion-formularios/asignacion-cargadors';
const ENTREGAS = '/admin/asignacion-formularios/entrega-equipos';
const RECEPCIONES = '/admin/asignacion-formularios/recepcion-equipos';
const NOTAS_SALIDA = '/admin/equipos/nota-salida-equipos';
const NOTAS_RECEPCION = '/admin/equipos/nota-recepcion-equipos';
const MANTENIMIENTOS = '/admin/asignacion-formularios/mantenimiento-equipos';

/** Fecha fija de la base demo (evita capturas distintas cada día). */
const FECHA = '15/06/2026';

async function fijarFecha(guia, sufijoId) {
    await guia.escribir(`input[id$="${sufijoId}"]`, FECHA);
}

export default [
    { archivo: 'ver-asignaciones-01', ir: ASIG },
    { archivo: 'asignar-un-equipo-01', ir: ASIG, resaltar: 'Nueva asignación de equipo' },
    {
        archivo: 'asignar-un-equipo-02',
        ir: `${ASIG}/create`,
        pasos: async (page, guia) => fijarFecha(guia, 'fecha_inicio'),
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'cargadores-01', ir: CARGADORES },
    { archivo: 'asignar-cargador-01', ir: ASIG_CARG, resaltar: 'Nueva asignación de cargador' },
    { archivo: 'registrar-entrega-01', ir: ENTREGAS, resaltar: 'Crear entrega de equipo' },
    {
        archivo: 'registrar-entrega-02',
        ir: `${ENTREGAS}/create`,
        pasos: async (page, guia) => fijarFecha(guia, 'fecha'),
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'registrar-recepcion-01', ir: RECEPCIONES, resaltar: 'Crear recepción de equipo' },
    { archivo: 'notas-de-salida-01', ir: NOTAS_SALIDA, resaltar: 'Crear nota de salida' },
    { archivo: 'notas-de-recepcion-01', ir: NOTAS_RECEPCION, resaltar: 'Crear nota de recepción' },
    { archivo: 'mantenimiento-01', ir: MANTENIMIENTOS },
];
