<?php

namespace App\Exceptions\MicrosoftGraph;

/**
 * Una solicitud falló tras los reintentos (429/503/504 agotados, otro error
 * HTTP o tiempo máximo). La corrida sigue con lo que pueda.
 */
class GraphSolicitudException extends GraphException {}
