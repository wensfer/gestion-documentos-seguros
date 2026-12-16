<?php

namespace Tests\Integration;

use App\Exceptions\ReglaNegocioException;
use App\Models\Alerta;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\Renovacion;
use App\Models\User;
use App\Services\ModificacionDocumentoService;
use App\Services\RevisionVencimientosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/** HU-015 · HU-008 · PRD RN-02, RN-04, RN-12 (SOL-03). */
class ModificacionDocumentoTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    private User $luis;

    private Documento $documento;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-02 10:00:00');
        $this->luis = $this->crearUsuario('Luis');
        $this->documento = $this->crearDocumento('DOC-0002', $this->luis, '2027-06-01', ['fecha_vigencia' => '2026-06-01']);
    }

    private function modificar(array $datos, ?User $usuario = null): Documento
    {
        return app(ModificacionDocumentoService::class)->modificar($this->documento, $datos, $usuario ?? $this->luis);
    }

    /** BDD-015-10 · BDD-008-09 */
    public function test_corregir_el_vencimiento_invalida_las_pendientes_y_reinicia_las_alertas(): void
    {
        $pendiente = $this->crearAlerta($this->documento, 30);

        $this->modificar(['fecha_vencimiento' => '2027-06-05']);

        $this->assertSame(Alerta::ESTADO_INVALIDADA, $pendiente->fresh()->estado);
        $this->assertSame(0, Renovacion::count());
        $evento = HistorialDocumento::where('evento', HistorialDocumento::EVENTO_MODIFICACION)->sole();
        $this->assertEquals([['campo' => 'fecha_vencimiento', 'anterior' => '2027-06-01', 'nuevo' => '2027-06-05']], $evento->detalle['campos']);
        $this->assertSame([$pendiente->id], $evento->detalle['alertas_invalidadas']);

        Carbon::setTestNow('2027-05-06 01:00:00');
        app(RevisionVencimientosService::class)->ejecutar();

        $nueva = Alerta::activas()->where('documento_id', $this->documento->id)->sole();
        $this->assertSame('2027-06-05', $nueva->fecha_vencimiento_ciclo->format('Y-m-d'));
    }

    /** BDD-015-11 */
    public function test_guardar_la_misma_fecha_no_reinicia_las_alertas(): void
    {
        $pendiente = $this->crearAlerta($this->documento, 30);

        $this->modificar(['fecha_vencimiento' => '2027-06-01', 'observaciones' => 'Revisado']);

        $this->assertTrue($pendiente->fresh()->estaActiva());
        $evento = HistorialDocumento::sole();
        $this->assertArrayNotHasKey('alertas_invalidadas', $evento->detalle);
        $this->assertSame(['observaciones'], array_column($evento->detalle['campos'], 'campo'));
    }

    /** BDD-015-12: volver a una fecha ya corregida permite regenerar la alerta */
    public function test_volver_a_una_fecha_anterior_permite_regenerar_la_alerta(): void
    {
        $this->crearAlerta($this->documento, 30);
        $this->modificar(['fecha_vencimiento' => '2027-06-05']);
        $this->modificar(['fecha_vencimiento' => '2027-06-01']);

        app(RevisionVencimientosService::class)->ejecutar();

        $this->assertSame(1, Alerta::invalidadas()->count());
        $this->assertSame('2027-06-01', Alerta::activas()->sole()->fecha_vencimiento_ciclo->format('Y-m-d'));
    }

    /** BDD-015-02: corregir la fecha recalcula el estado */
    public function test_corregir_la_fecha_recalcula_el_estado(): void
    {
        $this->documento->forceFill(['fecha_vencimiento' => '2027-12-01', 'estado' => Documento::ESTADO_VIGENTE])->save();

        $this->modificar(['fecha_vencimiento' => '2027-05-12']);

        $this->assertSame(Documento::ESTADO_PROXIMO_A_VENCER, $this->documento->fresh()->estado);
    }

    /** BDD-015-04 */
    public function test_rechaza_fechas_incoherentes_sin_cambiar_nada(): void
    {
        $pendiente = $this->crearAlerta($this->documento, 30);

        try {
            $this->modificar(['fecha_vencimiento' => '2026-05-01']);
            $this->fail('Debió rechazar las fechas');
        } catch (ReglaNegocioException $e) {
            $this->assertSame(ReglaNegocioException::FECHAS_INCOHERENTES, $e->codigo);
        }

        $this->assertSame('2027-06-01', $this->documento->fresh()->fecha_vencimiento->format('Y-m-d'));
        $this->assertTrue($pendiente->fresh()->estaActiva());
        $this->assertSame(0, HistorialDocumento::count());
    }

    /** BDD-015-05 */
    public function test_exige_numero_de_poliza_si_el_tipo_lo_requiere(): void
    {
        $this->expectExceptionObject(new ReglaNegocioException(
            ReglaNegocioException::NUMERO_POLIZA_REQUERIDO,
            'El número de póliza es obligatorio para este tipo de documento.',
        ));

        $this->modificar(['tipo_documento_id' => $this->tipo('Póliza')->id]);
    }

    /** BDD-015-06 · BDD-006-04: estado y responsable no se modifican por esta vía */
    public function test_ignora_estado_y_responsable(): void
    {
        $otro = $this->crearUsuario('Ana');

        $this->modificar(['estado' => Documento::ESTADO_VENCIDO, 'responsable_id' => $otro->id, 'nombre' => 'Nuevo nombre']);

        $documento = $this->documento->fresh();
        $this->assertSame(Documento::ESTADO_PROXIMO_A_VENCER, $documento->estado);
        $this->assertSame($this->luis->id, $documento->responsable_id);
        $this->assertSame('Nuevo nombre', $documento->nombre);
    }

    /** BDD-015-07 · BDD-015-08 · BDD-015-09 */
    public function test_permisos_por_rol(): void
    {
        $denegados = [$this->crearUsuario('Ana'), $this->crearUsuario('Carla', User::ROL_SUPER)];
        foreach ($denegados as $usuario) {
            try {
                $this->modificar(['nombre' => 'X'], $usuario);
                $this->fail('Debió denegar a '.$usuario->nombres);
            } catch (ReglaNegocioException $e) {
                $this->assertSame(ReglaNegocioException::SIN_PERMISO, $e->codigo);
            }
        }

        $admin = $this->crearUsuario('Marta', User::ROL_ADM);
        $this->modificar(['observaciones' => 'Corrección administrativa'], $admin);

        $this->assertSame($admin->id, HistorialDocumento::sole()->usuario_id);
    }
}
