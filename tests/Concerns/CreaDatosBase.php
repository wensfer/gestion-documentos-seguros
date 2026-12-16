<?php

namespace Tests\Concerns;

use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\User;

/**
 * Datos de referencia de BDD/README (Antecedentes de los .feature).
 * Los modelos se crean con Eloquent para que las fechas se guarden con el
 * mismo formato en SQLite (pruebas) y PostgreSQL.
 */
trait CreaDatosBase
{
    private int $secuenciaCi = 1000000;

    /** Desplaza la vigencia para no violar la UNIQUE (tipo, cliente, fechas) de RN-09. */
    private int $secuenciaDocumento = 0;

    protected function crearUsuario(string $nombre, string $rol = User::ROL_SEG, string $estado = User::ESTADO_ACTIVO): User
    {
        $ci = (string) $this->secuenciaCi++;

        return User::forceCreate([
            'nombres' => $nombre,
            'apellidos' => 'Prueba',
            'ci' => $ci,
            'email' => strtolower($nombre).$ci.'@aseguradora.com',
            'password' => 'Secreta123',
            'rol' => $rol,
            'estado' => $estado,
        ]);
    }

    protected function cliente(): Cliente
    {
        return Cliente::query()->firstOrCreate(['ci_nit' => '102030'], [
            'tipo_cliente' => 'JURIDICO',
            'nombre_razon_social' => 'Transportes Andes S.R.L.',
            'estado' => 'ACTIVO',
        ]);
    }

    protected function tipo(string $nombre = 'Certificado de seguro'): TipoDocumento
    {
        return TipoDocumento::query()->where('nombre', $nombre)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function crearDocumento(string $codigo, User $responsable, string $vencimiento, array $extra = []): Documento
    {
        return Documento::forceCreate(array_merge([
            'codigo' => $codigo,
            'nombre' => 'Documento '.$codigo,
            'tipo_documento_id' => $this->tipo()->id,
            'cliente_id' => $this->cliente()->id,
            'fecha_vigencia' => now()->parse($vencimiento)->subYear()->subDays($this->secuenciaDocumento++)->format('Y-m-d'),
            'fecha_vencimiento' => $vencimiento,
            'estado' => Documento::calcularEstado(now()->parse($vencimiento), now()),
            'responsable_id' => $responsable->id,
            'registrado_por_id' => $responsable->id,
        ], $extra));
    }

    protected function crearAlerta(Documento $documento, int $umbral, ?string $ciclo = null, ?User $destinatario = null): Alerta
    {
        return Alerta::create([
            'documento_id' => $documento->id,
            'umbral' => $umbral,
            'fecha_vencimiento_ciclo' => $ciclo ?? $documento->fecha_vencimiento,
            'destinatario_id' => ($destinatario ?? $documento->responsable)->id,
        ]);
    }
}
