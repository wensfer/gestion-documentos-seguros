<?php

namespace Tests\Integration\Api;

use App\Models\Alerta;
use App\Models\Documento;
use App\Models\HistorialDocumento;

/**
 * HU-003, 004, 005, 006, 009, 010, 013, 015 a través de la API.
 * SOL-01 (visibilidad del SEG), SOL-07 (renovación posterior), SOL-08 (autor
 * "Sistema"), SOL-11 (alertas al renovar), SOL-13 (reasignación masiva).
 */
class DocumentosApiTest extends ApiTestCase
{
    private function datosDocumento(array $extra = []): array
    {
        return array_merge([
            'codigo' => 'DOC-0001',
            'nombre' => 'Póliza automotor',
            'tipo_documento_id' => $this->tipo('Póliza')->id,
            'cliente_id' => $this->cliente()->id,
            'numero_poliza' => '55-001',
            'fecha_vigencia' => '2026-12-01',
            'fecha_vencimiento' => '2027-06-19', // 200 días
        ], $extra);
    }

    public function test_el_seg_registra_un_documento_y_queda_como_responsable_con_estado_calculado(): void
    {
        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento())
            ->assertCreated()
            ->assertJsonPath('data.responsable.id', $this->ana->id)
            ->assertJsonPath('data.estado', 'VIGENTE');

        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento([
            'codigo' => 'DOC-0002', 'fecha_vencimiento' => '2026-12-21',
        ]))->assertCreated()->assertJsonPath('data.estado', 'PROXIMO_A_VENCER');

        $this->assertSame(2, HistorialDocumento::query()->where('evento', 'REGISTRO')->count());
    }

    public function test_el_administrador_debe_elegir_un_seg_activo_como_responsable(): void
    {
        $this->como($this->admin)->postJson('/api/documentos', $this->datosDocumento())
            ->assertStatus(422)->assertJsonPath('codigo', 'RESPONSABLE_INVALIDO');

        $this->como($this->admin)->postJson('/api/documentos', $this->datosDocumento(['responsable_id' => $this->carla->id]))
            ->assertStatus(422)->assertJsonPath('codigo', 'RESPONSABLE_INVALIDO');

        $this->como($this->admin)->postJson('/api/documentos', $this->datosDocumento(['responsable_id' => $this->luis->id]))
            ->assertCreated()->assertJsonPath('data.responsable.id', $this->luis->id);
    }

    public function test_validaciones_de_registro(): void
    {
        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento(['numero_poliza' => null]))
            ->assertStatus(422)->assertJsonPath('codigo', 'NUMERO_POLIZA_REQUERIDO');

        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento(['fecha_vencimiento' => '2026-12-01']))
            ->assertStatus(422)->assertJsonValidationErrors('fecha_vencimiento');

        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento())->assertCreated();

        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento())
            ->assertStatus(422)->assertJsonValidationErrors('codigo');

        $this->como($this->ana)->postJson('/api/documentos', $this->datosDocumento(['codigo' => 'DOC-0009']))
            ->assertStatus(422)->assertJsonPath('codigo', 'DOCUMENTO_DUPLICADO');
    }

    public function test_el_supervisor_no_registra_modifica_renueva_ni_reasigna(): void
    {
        $doc = $this->crearDocumento('DOC-0100', $this->ana, '2027-06-01');

        $this->como($this->carla)->postJson('/api/documentos', $this->datosDocumento())->assertForbidden();
        $this->como($this->carla)->putJson("/api/documentos/{$doc->id}", ['nombre' => 'X'])->assertForbidden();
        $this->como($this->carla)->postJson("/api/documentos/{$doc->id}/renovaciones", [
            'fecha_vigencia' => '2027-06-01', 'fecha_vencimiento' => '2028-06-01',
        ])->assertForbidden();
        $this->como($this->carla)->patchJson("/api/documentos/{$doc->id}/responsable", ['responsable_id' => $this->luis->id])
            ->assertForbidden();
    }

    public function test_el_seg_solo_ve_y_abre_sus_documentos(): void
    {
        $this->crearDocumento('DOC-A1', $this->ana, '2027-06-01');
        $this->crearDocumento('DOC-A2', $this->ana, '2027-07-01');
        $ajeno = $this->crearDocumento('DOC-L1', $this->luis, '2027-06-01');

        $this->como($this->ana)->getJson('/api/documentos')->assertOk()->assertJsonCount(2, 'data');
        $this->como($this->ana)->getJson("/api/documentos/{$ajeno->id}")->assertForbidden();
        $this->como($this->ana)->getJson("/api/documentos/{$ajeno->id}/historial")->assertForbidden();
        $this->como($this->carla)->getJson('/api/documentos')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_filtros_combinados_y_rango_invalido(): void
    {
        $this->crearDocumento('DOC-1', $this->ana, '2026-12-20');
        $this->crearDocumento('DOC-2', $this->luis, '2026-12-20');
        $this->crearDocumento('DOC-3', $this->luis, '2027-06-01');

        $this->como($this->carla)->getJson("/api/documentos?estado=PROXIMO_A_VENCER&responsable_id={$this->luis->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'DOC-2');

        $this->como($this->carla)->getJson('/api/documentos?desde=2027-01-01&hasta=2026-01-01')
            ->assertStatus(422)->assertJsonValidationErrors('hasta');
    }

    public function test_al_consultar_se_actualiza_el_estado_con_autor_sistema(): void
    {
        $doc = $this->crearDocumento('DOC-0200', $this->ana, '2026-12-31', ['estado' => 'VIGENTE']);

        $this->como($this->ana)->getJson("/api/documentos/{$doc->id}")
            ->assertOk()->assertJsonPath('data.estado', 'PROXIMO_A_VENCER');

        $this->como($this->ana)->getJson("/api/documentos/{$doc->id}/historial")
            ->assertOk()
            ->assertJsonPath('data.0.evento', 'CAMBIO_ESTADO')
            ->assertJsonPath('data.0.usuario', 'Sistema');
    }

    public function test_renovacion_por_el_responsable(): void
    {
        $doc = $this->crearDocumento('DOC-0500', $this->ana, '2026-12-16');
        $alerta = $this->crearAlerta($doc, 30);

        $this->como($this->ana)->postJson("/api/documentos/{$doc->id}/renovaciones", [
            'fecha_vigencia' => '2026-12-16', 'fecha_vencimiento' => '2027-12-16', 'observaciones' => 'Renovación anual',
        ])->assertCreated()
            ->assertJsonPath('renovacion.fecha_vencimiento_anterior', '2026-12-16')
            ->assertJsonPath('documento.estado', 'VIGENTE');

        // SOL-11: la alerta del ciclo cerrado queda como histórico invalidado.
        $this->assertSame(Alerta::ESTADO_INVALIDADA, $alerta->refresh()->estado);
        $this->assertDatabaseHas('historial_documentos', [
            'documento_id' => $doc->id, 'evento' => 'RENOVACION',
            'estado_anterior' => 'PROXIMO_A_VENCER', 'estado_nuevo' => 'VIGENTE',
        ]);
    }

    public function test_renovacion_con_vencimiento_no_posterior_al_anterior_se_rechaza(): void
    {
        $doc = $this->crearDocumento('DOC-0500', $this->ana, '2026-12-16');

        $this->como($this->ana)->postJson("/api/documentos/{$doc->id}/renovaciones", [
            'fecha_vigencia' => '2026-01-01', 'fecha_vencimiento' => '2026-06-01',
        ])->assertStatus(422)->assertJsonPath('codigo', 'VENCIMIENTO_NO_POSTERIOR');

        $this->assertDatabaseCount('renovaciones', 0);
    }

    public function test_el_seg_no_renueva_ni_modifica_documentos_ajenos(): void
    {
        $doc = $this->crearDocumento('DOC-0502', $this->luis, '2026-12-31');

        $this->como($this->ana)->postJson("/api/documentos/{$doc->id}/renovaciones", [
            'fecha_vigencia' => '2026-12-31', 'fecha_vencimiento' => '2027-12-31',
        ])->assertForbidden();
        $this->como($this->ana)->putJson("/api/documentos/{$doc->id}", ['nombre' => 'Cambio'])->assertForbidden();
    }

    public function test_modificacion_registra_campos_y_no_cambia_el_responsable(): void
    {
        $doc = $this->crearDocumento('DOC-0600', $this->ana, '2027-06-01');

        $this->como($this->ana)->putJson("/api/documentos/{$doc->id}", [
            'nombre' => 'Nombre corregido', 'responsable_id' => $this->luis->id,
        ])->assertOk()
            ->assertJsonPath('data.nombre', 'Nombre corregido')
            ->assertJsonPath('data.responsable.id', $this->ana->id);

        $this->assertDatabaseHas('historial_documentos', ['documento_id' => $doc->id, 'evento' => 'MODIFICACION']);
    }

    public function test_reasignacion_cambia_la_visibilidad_del_historial_y_las_alertas(): void
    {
        $doc = $this->crearDocumento('DOC-0700', $this->ana, '2026-12-20');
        $this->crearAlerta($doc, 30);

        $this->como($this->admin)->patchJson("/api/documentos/{$doc->id}/responsable", [
            'responsable_id' => $this->luis->id, 'motivo' => 'Cambio de cartera',
        ])->assertOk()->assertJsonPath('data.responsable.id', $this->luis->id);

        // SOL-01: el nuevo responsable ve el historial completo; la anterior pierde acceso.
        $this->como($this->luis)->getJson("/api/documentos/{$doc->id}/historial")->assertOk();
        $this->como($this->ana)->getJson("/api/documentos/{$doc->id}")->assertForbidden();

        // SOL-02 / SOL-12: la alerta pendiente pasa a Luis y Ana deja de verla.
        $this->como($this->luis)->getJson('/api/alertas')->assertJsonCount(1, 'data');
        $this->como($this->ana)->getJson('/api/alertas')->assertJsonCount(0, 'data');
    }

    public function test_reasignacion_masiva_permite_luego_desactivar_al_seg(): void
    {
        $this->crearDocumento('DOC-1', $this->ana, '2027-06-01');
        $this->crearDocumento('DOC-2', $this->ana, '2027-07-01');

        $this->como($this->admin)->postJson('/api/documentos/reasignacion-masiva', [
            'origen_id' => $this->ana->id, 'responsable_id' => $this->luis->id,
        ])->assertOk()->assertJsonPath('reasignados', 2);

        $this->assertSame(2, Documento::query()->where('responsable_id', $this->luis->id)->count());
        $this->como($this->admin)->patchJson("/api/usuarios/{$this->ana->id}/desactivar")->assertOk();
    }

    public function test_reasignacion_masiva_hacia_un_usuario_que_no_es_seg_no_reasigna_ninguno(): void
    {
        $this->crearDocumento('DOC-1', $this->ana, '2027-06-01');

        $this->como($this->admin)->postJson('/api/documentos/reasignacion-masiva', [
            'origen_id' => $this->ana->id, 'responsable_id' => $this->carla->id,
        ])->assertStatus(422)->assertJsonPath('codigo', 'RESPONSABLE_INVALIDO');

        $this->assertSame(1, Documento::query()->where('responsable_id', $this->ana->id)->count());
    }
}
