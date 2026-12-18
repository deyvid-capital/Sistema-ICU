const CELULARES = '/admin/celulares/celulars';
const ENTREGAS = '/admin/entrega-celulars';
const RECEPCIONES = '/admin/recepcion-celulars';

export default [
    { archivo: 'ver-celulares-01', ir: CELULARES },
    { archivo: 'registrar-celular-01', ir: CELULARES, resaltar: 'Nuevo celular' },
    {
        archivo: 'registrar-celular-02',
        ir: `${CELULARES}/create`,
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
    {
        archivo: 'registrar-recepcion-02',
        ir: `${RECEPCIONES}/create`,
        completa: true,
        resaltar: 'Crear',
    },
];
