<?php

namespace Tests\Integration\Api;

/** HU-008 (panel de alertas) y HU-011 (reportes) · matriz RBAC 3.2. */
class AlertasReportesApiTest extends ApiTestCase
{
    public function test_el_seg_ve_solo_sus_alertas_y_el_supervisor_todas(): void
    {
        $this->crearAlerta($this->crearDocumento('DOC-A', $this->ana, '2026-12-20'), 30);
        $this->crearAlerta($this->crearDocumento('DOC-L', $this->luis, '2026-12-08'), 7);

        $this->como($this->ana)->getJson('/api/alertas')->assertOk()->assertJsonCount(1, 'data');
        $this->como($this->carla)->getJson('/api/alertas')->assertOk()->assertJsonCount(2, 'data');
        $this->como($this->admin)->getJson('/api/alertas?umbral=7')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_solo_supervisor_y_administrador_generan_reportes(): void
    {
        $this->como($this->ana)->getJson('/api/reportes/general')->assertForbidden();
        $this->como($this->carla)->getJson('/api/reportes/general')->assertOk();
        $this->como($this->admin)->getJson('/api/reportes/inexistente')->assertNotFound();
    }

    public function test_reporte_por_responsable_agrupa_con_su_estado(): void
    {
        $this->crearDocumento('DOC-A1', $this->ana, '2027-06-01');
        $this->crearDocumento('DOC-A2', $this->ana, '2026-11-20');
        $this->crearDocumento('DOC-L1', $this->luis, '2026-12-20');

        $respuesta = $this->como($this->carla)->getJson('/api/reportes/por_responsable')->assertOk();

        $respuesta->assertJsonPath('total', 3)->assertJsonCount(2, 'grupos');
        $ana = collect($respuesta->json('grupos'))->firstWhere('id', $this->ana->id);
        $this->assertSame(2, $ana['total']);
        $this->assertSame(1, $ana['por_estado']['VENCIDO']);
    }

    public function test_reporte_de_vencidos_y_de_renovaciones(): void
    {
        $this->crearDocumento('DOC-V', $this->ana, '2026-11-20');
        $doc = $this->crearDocumento('DOC-P', $this->ana, '2026-12-20');
        $this->como($this->ana)->postJson("/api/documentos/{$doc->id}/renovaciones", [
            'fecha_vigencia' => '2026-12-20', 'fecha_vencimiento' => '2027-12-20',
        ])->assertCreated();

        $this->como($this->admin)->getJson('/api/reportes/vencidos')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('documentos.0.codigo', 'DOC-V');
        $this->como($this->admin)->getJson('/api/reportes/renovaciones')
            ->assertOk()->assertJsonPath('total', 1);
    }

    public function test_resumen_del_panel_segun_el_rol(): void
    {
        $this->crearDocumento('DOC-A', $this->ana, '2027-06-01');
        $this->crearDocumento('DOC-L', $this->luis, '2026-11-20');

        $this->como($this->ana)->getJson('/api/resumen')->assertOk()->assertJsonPath('documentos.total', 1);
        $this->como($this->carla)->getJson('/api/resumen')->assertOk()
            ->assertJsonPath('documentos.total', 2)
            ->assertJsonPath('documentos.VENCIDO', 1);
    }
}
