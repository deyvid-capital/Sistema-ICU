const MODELOS = '/admin/inventario-componentes/modelo-laptops';
const MICROS = '/admin/inventario-componentes/microprocesadors';
const RAMS = '/admin/inventario-componentes/memoria-rams';
const GPUS = '/admin/inventario-componentes/tarjeta-videos';

export default [
    { archivo: 'modelos-de-laptop-01', ir: MODELOS },
    { archivo: 'registrar-modelo-01', ir: MODELOS, resaltar: 'Nuevo modelo' },
    {
        archivo: 'registrar-modelo-02',
        ir: MODELOS,
        pasos: async (page, guia) => {
            await guia.clic('Nuevo modelo');
            await page.waitForSelector('[role="dialog"] input[type="text"]', { visible: true, timeout: 10000 });
            await guia.escribir('[role="dialog"] input[type="text"]', 'Latitude 5540');
        },
        resaltar: 'Crear',
    },
    { archivo: 'microprocesadores-01', ir: MICROS },
    { archivo: 'memorias-ram-01', ir: RAMS },
    { archivo: 'tarjetas-de-video-01', ir: GPUS },
];
