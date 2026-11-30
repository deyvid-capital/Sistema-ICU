<?php

namespace App\Exceptions\MicrosoftGraph;

use InvalidArgumentException;

/**
 * El archivo subido no es un certificado con clave privada utilizable.
 */
class CertificadoGraphInvalidoException extends InvalidArgumentException {}
