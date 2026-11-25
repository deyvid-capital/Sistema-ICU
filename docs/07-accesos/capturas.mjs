const AZURE = '/admin/accesos/azure-ads';
const DAZA = '/admin/accesos/acceso-dazas';
const SHAREPOINT = '/admin/accesos/acceso-sharepoints';
const SISTEMAS = '/admin/accesos/acceso-sistemas';
const WIFI = '/admin/accesos/acceso-internets';
const VIRTUALES = '/admin/accesos/acceso-virtuals';
const UNIDADES = '/admin/accesos/acc-ud-compartidas';

export default [
    { archivo: 'azure-ad-01', ir: AZURE },
    { archivo: 'azure-ad-02', ir: AZURE, resaltar: 'Nueva cuenta Azure AD' },
    {
        archivo: 'azure-ad-03',
        ir: `${AZURE}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-daza-01', ir: DAZA },
    {
        archivo: 'accesos-daza-02',
        ir: `${DAZA}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-sharepoint-01', ir: SHAREPOINT },
    {
        archivo: 'accesos-sharepoint-02',
        ir: `${SHAREPOINT}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-sistemas-01', ir: SISTEMAS },
    {
        archivo: 'accesos-sistemas-02',
        ir: `${SISTEMAS}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-wifi-01', ir: WIFI },
    {
        archivo: 'accesos-wifi-02',
        ir: `${WIFI}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'accesos-virtuales-01', ir: VIRTUALES },
    {
        archivo: 'accesos-virtuales-02',
        ir: `${VIRTUALES}/create`,
        completa: true,
        resaltar: 'Crear',
    },
    { archivo: 'unidades-compartidas-01', ir: UNIDADES },
    {
        archivo: 'unidades-compartidas-02',
        ir: `${UNIDADES}/create`,
        completa: true,
        resaltar: 'Crear',
    },
];
