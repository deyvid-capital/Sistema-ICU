<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Firma digital (Docs/firma-digital/06-notificaciones.md). El servicio `scheduler`
| de compose.yaml corre `schedule:work`.
*/
Schedule::command('firmas:enviar-recordatorios')->hourly()->withoutOverlapping();
Schedule::command('firmas:avisar-vencimientos')->dailyAt('08:00')->timezone('America/La_Paz')->withoutOverlapping();

/*
| Usuarios externos: aviso por correo a los administradores cuando su
| acceso llega a su fecha fin. Corre cada hora en horario de oficina para que
| también cubra los accesos registrados el mismo día de su fecha fin.
*/
Schedule::command('usuarios-externos:recordar-fin')->hourly()->between('08:00', '18:00')->timezone('America/La_Paz')->withoutOverlapping();

/*
| Excepciones de software: aviso a los administradores (campana y correo) cuando una
| excepción aprobada llega a su fecha de fin. Misma ventana que el aviso de
| usuarios externos.
*/
Schedule::command('excepciones-software:avisar-fin')->hourly()->between('08:00', '18:00')->timezone('America/La_Paz')->withoutOverlapping();

/*
| Microsoft 365: lectura diaria de licencias, fuera de horario. Si la integración
| está desactivada el comando no hace nada. Ver
| Docs/Integracion-MicrosoftTenant/plan-integracion-microsoft-tenant.md.
*/
Schedule::command('microsoft:sincronizar-licencias')->dailyAt('02:30')->timezone('America/La_Paz')->withoutOverlapping();
