<?php

namespace Tests\Integration;

use App\Exceptions\ReglaNegocioException;
use App\Models\Alerta;
use App\Models\HistorialDocumento;
use App\Models\User;
use App\Services\ReasignacionResponsableService;
use App\Services\RevisionVencimientosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/** HU-013 · HU-008 · PRD RN-05, RN-07 (SOL-02). */
class ReasignacionResponsableTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    private User $admin;

    private User $ana;

    private User $luis;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->admin = $this->crearUsuario('Marta', User::ROL_ADM);
        $this->ana = $this->crearUsuario('Ana');
        $this->luis = $this->crearUsuario('Luis');
    }

    private function reasignar($documento, User $nuevo, ?User $quien = null): void
    {
        app(ReasignacionResponsableService::class)->reasignar($documento, $nuevo, $quien ?? $this->admin, 'Cambio de cartera');
    }

    /** BDD-008-08 · BDD-013-06 · BDD-013-05 */
    public function test_transfiere_las_pendientes_conserva_las_de_ciclos_anteriores_y_registra_el_historial(): void
    {
        $documento = $this->crearDocumento('DOC-0407', $this->ana, '2026-12-31');
        $pendiente = $this->crearAlerta($documento, 30);
        $anterior = $this->crearAlerta($documento, 7, '2025-12-31');

        $this->reasignar($documento, $this->luis);

        $this->assertSame($this->luis->id, $documento->fresh()->responsable_id);
        $this->assertSame($this->luis->id, $pendiente->fresh()->destinatario_id);
        $this->assertSame($this->ana->id, $anterior->fresh()->destinatario_id);

        $evento = HistorialDocumento::where('evento', HistorialDocumento::EVENTO_REASIGNACION)->sole();
        $this->assertSame($this->ana->id, $evento->responsable_anterior_id);
        $this->assertSame($this->luis->id, $evento->responsable_nuevo_id);
        $this->assertSame($this->admin->id, $evento->usuario_id);
        $this->assertSame([$pendiente->id], $evento->detalle['alertas_transferidas']);
        $this->assertSame('Cambio de cartera', $evento->detalle['motivo']);
    }

    /** BDD-008-05: la siguiente alerta se dirige al nuevo responsable */
    public function test_la_siguiente_alerta_va_al_nuevo_responsable(): void
    {
        $documento = $this->crearDocumento('DOC-0404', $this->ana, '2026-12-16');
        $this->reasignar($documento, $this->luis);

        app(RevisionVencimientosService::class)->ejecutar();

        $this->assertSame($this->luis->id, Alerta::where('umbral', 15)->sole()->destinatario_id);
    }

    /** BDD-013-02: solo SEG activos */
    public function test_rechaza_responsables_inactivos_o_sin_rol_seg(): void
    {
        $documento = $this->crearDocumento('DOC-0001', $this->ana, '2026-12-31');
        $invalidos = [
            $this->crearUsuario('Pedro', User::ROL_SEG, User::ESTADO_INACTIVO),
            $this->crearUsuario('Carla', User::ROL_SUPER),
        ];

        foreach ($invalidos as $usuario) {
            try {
                $this->reasignar($documento, $usuario);
                $this->fail('Debió rechazar a '.$usuario->nombres);
            } catch (ReglaNegocioException $e) {
                $this->assertSame(ReglaNegocioException::RESPONSABLE_INVALIDO, $e->codigo);
            }
        }

        $this->assertSame($this->ana->id, $documento->fresh()->responsable_id);
        $this->assertSame(0, HistorialDocumento::count());
    }

    /** BDD-013-03 */
    public function test_rechaza_reasignar_al_mismo_responsable(): void
    {
        $documento = $this->crearDocumento('DOC-0001', $this->ana, '2026-12-31');

        $this->expectExceptionObject(new ReglaNegocioException(ReglaNegocioException::MISMO_RESPONSABLE, 'El documento ya está asignado a ese responsable.'));
        $this->reasignar($documento, $this->ana);
    }

    /** BDD-013-04 */
    public function test_solo_el_administrador_reasigna(): void
    {
        $documento = $this->crearDocumento('DOC-0001', $this->ana, '2026-12-31');

        foreach ([$this->ana, $this->crearUsuario('Carla', User::ROL_SUPER)] as $usuario) {
            try {
                $this->reasignar($documento, $this->luis, $usuario);
                $this->fail('Debió denegar a '.$usuario->nombres);
            } catch (ReglaNegocioException $e) {
                $this->assertSame(ReglaNegocioException::SIN_PERMISO, $e->codigo);
            }
        }

        $this->assertSame($this->ana->id, $documento->fresh()->responsable_id);
    }
}
