const INFORMES = '/admin/informes';

export default [
    { archivo: 'panel-de-control-01', ir: `${INFORMES}/panel-de-control`, completa: true },
    { archivo: 'leer-un-informe-01', ir: `${INFORMES}/personal`, resaltar: { selector: '.fi-informe-cabecera' } },
    { archivo: 'personal-01', ir: `${INFORMES}/personal` },
    { archivo: 'altas-y-bajas-01', ir: `${INFORMES}/altas-y-bajas` },
    { archivo: 'matriz-de-perfiles-01', ir: `${INFORMES}/matriz-de-perfiles`, resaltar: ['Descargar Excel', 'Descargar PDF'] },
    { archivo: 'accesos-01', ir: `${INFORMES}/accesos?pestana=internet` },
    { archivo: 'software-y-licencias-01', ir: `${INFORMES}/software-y-licencias?pestana=licencias` },
    { archivo: 'equipos-01', ir: `${INFORMES}/equipos` },
    { archivo: 'celulares-01', ir: `${INFORMES}/celulares` },
    { archivo: 'descargar-01', ir: `${INFORMES}/personal`, resaltar: 'Descargar CSV' },
    {
        archivo: 'descargar-02',
        pasos: async (page, guia) => guia.clic('Descargar CSV'),
        resaltar: 'Descargar',
    },
    { archivo: 'descargar-03', ir: `${INFORMES}/personal`, resaltar: 'Descargar PDF' },
    {
        archivo: 'descargar-04',
        pasos: async (page, guia) => guia.clic('Descargar PDF'),
        resaltar: 'Descargar',
    },
];
