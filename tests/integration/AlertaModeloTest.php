<?php

namespace Tests\Integration;

use App\Models\Alerta;
use App\Models\Documento;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Migración 2026_12_01_000007 y modelo Alerta (PRD v0.6, SOL-02, SOL-03, SOL-04).
 */
class AlertaModeloTest extends TestCase
{
    use RefreshDatabase;

    private int $documentoId;

    private int $anaId;

    protected function setUp(): void
    {
        parent::setUp();

        $ahora = now();
        $this->anaId = DB::table('users')->insertGetId([
            'nombres' => 'Ana', 'apellidos' => 'Pérez', 'ci' => '1234567',
            'email' => 'ana@aseguradora.com', 'password' => bcrypt('Secreta123'),
            'rol' => 'SEG', 'estado' => 'ACTIVO', 'created_at' => $ahora, 'updated_at' => $ahora,
        ]);
        $clienteId = DB::table('clientes')->insertGetId([
            'tipo_cliente' => 'JURIDICO', 'nombre_razon_social' => 'Transportes Andes S.R.L.',
            'ci_nit' => '102030', 'estado' => 'ACTIVO', 'created_at' => $ahora, 'updated_at' => $ahora,
        ]);
        // Catálogo inicial insertado por la migración de tipos_documento (HU-014 RN-01).
        $tipoId = DB::table('tipos_documento')->where('nombre', 'Certificado de seguro')->value('id');
        // Por Eloquent (como la aplicación) para que las fechas se guarden con el
        // mismo formato que alertas.fecha_vencimiento_ciclo también en SQLite.
        $this->documentoId = Documento::forceCreate([
            'codigo' => 'DOC-0001', 'nombre' => 'Certificado', 'tipo_documento_id' => $tipoId,
            'cliente_id' => $clienteId, 'fecha_vigencia' => '2026-01-01', 'fecha_vencimiento' => '2026-12-31',
            'estado' => Documento::ESTADO_PROXIMO_A_VENCER, 'responsable_id' => $this->anaId,
            'registrado_por_id' => $this->anaId,
        ])->id;
    }

    private function crearAlerta(string $ciclo = '2026-12-31', int $umbral = 30): Alerta
    {
        return Alerta::create([
            'documento_id' => $this->documentoId,
            'umbral' => $umbral,
            'fecha_vencimiento_ciclo' => $ciclo,
            'destinatario_id' => $this->anaId,
        ]);
    }

    public function test_una_alerta_nueva_nace_activa_con_updated_at(): void
    {
        $alerta = $this->crearAlerta()->fresh();

        $this->assertSame(Alerta::ESTADO_ACTIVA, $alerta->estado);
        $this->assertNotNull($alerta->updated_at);
    }

    public function test_estado_no_es_asignable_masivamente(): void
    {
        $alerta = Alerta::create([
            'documento_id' => $this->documentoId, 'umbral' => 30,
            'fecha_vencimiento_ciclo' => '2026-12-31', 'destinatario_id' => $this->anaId,
            'estado' => Alerta::ESTADO_INVALIDADA,
        ]);

        $this->assertSame(Alerta::ESTADO_ACTIVA, $alerta->fresh()->estado);
    }

    public function test_no_se_permiten_dos_alertas_activas_del_mismo_umbral_y_ciclo(): void
    {
        $this->crearAlerta();

        $this->expectException(QueryException::class);
        $this->crearAlerta();
    }

    public function test_insert_or_ignore_es_idempotente(): void
    {
        $fila = [
            'documento_id' => $this->documentoId, 'umbral' => 15, 'fecha_vencimiento_ciclo' => '2026-12-31',
            'destinatario_id' => $this->anaId, 'estado' => Alerta::ESTADO_ACTIVA, 'created_at' => now(),
        ];

        Alerta::insertOrIgnore([$fila]);
        Alerta::insertOrIgnore([$fila]);

        $this->assertSame(1, Alerta::where('umbral', 15)->count());
    }

    public function test_una_alerta_invalidada_no_bloquea_regenerar_el_mismo_ciclo(): void
    {
        $this->crearAlerta()->invalidar();

        $nueva = $this->crearAlerta();

        $this->assertSame(1, Alerta::invalidadas()->count());
        $this->assertSame(1, Alerta::activas()->count());
        $this->assertTrue($nueva->estaActiva());
    }

    public function test_invalidar_no_reactiva_ni_cambia_una_alerta_ya_invalidada(): void
    {
        $alerta = $this->crearAlerta();
        $alerta->invalidar();
        $alerta->invalidar();

        $this->assertSame(Alerta::ESTADO_INVALIDADA, $alerta->fresh()->estado);
    }

    public function test_pendientes_solo_incluye_activas_del_ciclo_actual(): void
    {
        $actual = $this->crearAlerta('2026-12-31', 30);
        $this->crearAlerta('2025-12-31', 7);                // ciclo anterior (renovado)
        $this->crearAlerta('2026-12-31', 15)->invalidar(); // invalidada

        $pendientes = Alerta::pendientes()->pluck('id')->all();

        $this->assertSame([$actual->id], $pendientes);
    }

    public function test_el_destinatario_se_puede_transferir(): void
    {
        $luisId = DB::table('users')->insertGetId([
            'nombres' => 'Luis', 'apellidos' => 'Gómez', 'ci' => '7654321',
            'email' => 'luis@aseguradora.com', 'password' => bcrypt('Secreta123'),
            'rol' => 'SEG', 'estado' => 'ACTIVO', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $alerta = $this->crearAlerta();

        $alerta->update(['destinatario_id' => $luisId]);

        $this->assertSame($luisId, $alerta->fresh()->destinatario_id);
    }
}
