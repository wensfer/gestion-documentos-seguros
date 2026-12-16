<?php

namespace Tests\Integration;

use App\Exceptions\ReglaNegocioException;
use App\Models\User;
use App\Services\EstadoUsuarioService;
use App\Services\ReasignacionResponsableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/** HU-016 · PRD RN-11 (SOL-02). */
class EstadoUsuarioTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    private User $admin;

    private User $luis;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->admin = $this->crearUsuario('Marta', User::ROL_ADM);
        $this->luis = $this->crearUsuario('Luis');
    }

    private function servicio(): EstadoUsuarioService
    {
        return app(EstadoUsuarioService::class);
    }

    /** BDD-016-07 */
    public function test_no_desactiva_a_un_seg_con_documentos_asignados(): void
    {
        foreach (['DOC-1', 'DOC-2', 'DOC-3', 'DOC-4'] as $codigo) {
            $this->crearDocumento($codigo, $this->luis, '2027-06-01');
        }

        try {
            $this->servicio()->desactivar($this->luis, $this->admin);
            $this->fail('Debió impedir la desactivación');
        } catch (ReglaNegocioException $e) {
            $this->assertSame(ReglaNegocioException::DOCUMENTOS_ASIGNADOS, $e->codigo);
            $this->assertSame(4, $e->contexto['documentos_asignados']);
        }

        $this->assertTrue($this->luis->fresh()->estaActivo());
    }

    /** BDD-016-13 */
    public function test_desactiva_despues_de_reasignar_y_conserva_el_historial(): void
    {
        $ana = $this->crearUsuario('Ana');
        $documento = $this->crearDocumento('DOC-1', $this->luis, '2027-06-01');
        app(ReasignacionResponsableService::class)->reasignar($documento, $ana, $this->admin);

        $this->servicio()->desactivar($this->luis, $this->admin);

        $this->assertSame(User::ESTADO_INACTIVO, $this->luis->fresh()->estado);
        $this->assertSame($this->luis->id, $documento->historial()->sole()->responsable_anterior_id);
    }

    /** BDD-016-06 · BDD-016-08 */
    public function test_desactiva_y_reactiva_a_un_seg_sin_documentos(): void
    {
        $this->servicio()->desactivar($this->luis, $this->admin);
        $this->assertFalse($this->luis->fresh()->estaActivo());

        $this->servicio()->activar($this->luis, $this->admin);
        $this->assertTrue($this->luis->fresh()->estaActivo());
    }

    /** BDD-016-11 */
    public function test_solo_el_administrador_cambia_el_estado(): void
    {
        $carla = $this->crearUsuario('Carla', User::ROL_SUPER);

        $this->expectExceptionObject(ReglaNegocioException::sinPermiso('Solo el Administrador puede activar o desactivar usuarios.'));
        $this->servicio()->desactivar($this->luis, $carla);
    }
}
