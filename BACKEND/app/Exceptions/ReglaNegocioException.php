<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Operación rechazada por una regla de negocio del PRD. La capa HTTP la traduce
 * a 403 (SIN_PERMISO) o 422 (resto) en bootstrap/app.php, con el código en el
 * cuerpo para que el frontend no tenga que interpretar el mensaje.
 */
class ReglaNegocioException extends RuntimeException
{
    public const SIN_PERMISO = 'SIN_PERMISO';
    public const RESPONSABLE_INVALIDO = 'RESPONSABLE_INVALIDO';
    public const MISMO_RESPONSABLE = 'MISMO_RESPONSABLE';
    public const FECHAS_INCOHERENTES = 'FECHAS_INCOHERENTES';
    public const NUMERO_POLIZA_REQUERIDO = 'NUMERO_POLIZA_REQUERIDO';
    public const DOCUMENTOS_ASIGNADOS = 'DOCUMENTOS_ASIGNADOS';
    public const ULTIMO_ADMINISTRADOR = 'ULTIMO_ADMINISTRADOR';
    public const AUTODESACTIVACION = 'AUTODESACTIVACION';
    public const VENCIMIENTO_NO_POSTERIOR = 'VENCIMIENTO_NO_POSTERIOR';
    public const CLIENTE_INACTIVO = 'CLIENTE_INACTIVO';
    public const TIPO_INACTIVO = 'TIPO_INACTIVO';
    public const DOCUMENTO_DUPLICADO = 'DOCUMENTO_DUPLICADO';
    public const ARCHIVO_DUPLICADO = 'ARCHIVO_DUPLICADO';

    /**
     * @param  array<string, mixed>  $contexto
     */
    public function __construct(
        public readonly string $codigo,
        string $mensaje,
        public readonly array $contexto = [],
    ) {
        parent::__construct($mensaje);
    }

    public static function sinPermiso(string $mensaje = 'No tiene permiso para realizar esta operación.'): self
    {
        return new self(self::SIN_PERMISO, $mensaje);
    }

    public function estadoHttp(): int
    {
        return $this->codigo === self::SIN_PERMISO ? 403 : 422;
    }
}
