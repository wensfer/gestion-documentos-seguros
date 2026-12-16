<?php

namespace Tests\Integration\Api;

use App\Mail\AlertaVencimientoMail;
use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\User;
use App\Services\DigitalizacionDocumentoService;
use App\Services\RevisionVencimientosService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Mejoras sugeridas en la revisión del Segundo Parcial (2026-12-08):
 * búsqueda rápida (HU-005 CA-09), panel de inicio (HU-019), vista previa de la
 * copia digital (HU-017 CA-09) y avisos por correo (HU-018, RF-18, SOL-17).
 * "Hoy" es 01/12/2026.
 */
class MejorasRevisionApiTest extends ApiTestCase
{
    private function revisar(): array
    {
        return app(RevisionVencimientosService::class)->ejecutar();
    }

    // --- HU-005 CA-09: búsqueda rápida -------------------------------------

    /** BDD-005-12 */
    public function test_la_busqueda_rapida_encuentra_por_nombre_o_ci_nit_del_cliente(): void
    {
        $mamani = Cliente::forceCreate(['tipo_cliente' => 'NATURAL', 'nombre_razon_social' => 'Juan Mamani Choque', 'ci_nit' => '4455667', 'estado' => 'ACTIVO']);
        $this->crearDocumento('DOC-1', $this->ana, '2027-06-01');
        $this->crearDocumento('DOC-2', $this->ana, '2027-06-02', ['cliente_id' => $mamani->id]);

        foreach (['mamani', 'MAMANI', '44556'] as $texto) {
            $this->como($this->ana)->getJson('/api/documentos?buscar='.$texto)->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.codigo', 'DOC-2');
        }
    }

    /** BDD-005-13: la búsqueda no amplía lo que el SEG puede ver (SOL-01). */
    public function test_la_busqueda_por_cliente_respeta_los_documentos_asignados(): void
    {
        $this->crearDocumento('DOC-1', $this->ana, '2027-06-01');
        $this->crearDocumento('DOC-2', $this->luis, '2027-06-02');

        $this->como($this->ana)->getJson('/api/documentos?buscar=andes')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'DOC-1');
    }

    // --- HU-019: panel de inicio -------------------------------------------

    /** BDD-019-01, BDD-019-02 */
    public function test_el_panel_lista_los_documentos_que_vencen_en_los_proximos_7_dias(): void
    {
        $this->crearDocumento('DOC-HOY', $this->ana, '2026-12-01');   // 0 días
        $this->crearDocumento('DOC-7', $this->ana, '2026-12-08');     // 7 días
        $this->crearDocumento('DOC-8', $this->ana, '2026-12-09');     // 8 días: fuera
        $this->crearDocumento('DOC-VENC', $this->ana, '2026-11-30');  // vencido: fuera
        $this->crearDocumento('DOC-LUIS', $this->luis, '2026-12-05'); // de otro SEG

        $this->como($this->ana)->getJson('/api/resumen')->assertOk()
            ->assertJsonCount(2, 'vencen_esta_semana')
            ->assertJsonPath('vencen_esta_semana.0.codigo', 'DOC-HOY')
            ->assertJsonPath('vencen_esta_semana.0.dias_restantes', 0)
            ->assertJsonPath('vencen_esta_semana.1.codigo', 'DOC-7')
            ->assertJsonPath('documentos.VENCIDO', 1);

        $this->como($this->carla)->getJson('/api/resumen')->assertOk()
            ->assertJsonCount(3, 'vencen_esta_semana')
            ->assertJsonPath('vencen_esta_semana.1.codigo', 'DOC-LUIS')
            ->assertJsonPath('vencen_esta_semana.1.responsable', 'Luis Prueba');
    }

    // --- HU-017 CA-09: vista previa ----------------------------------------

    /** BDD-017-09 */
    public function test_la_vista_previa_entrega_el_archivo_inline_con_los_permisos_de_la_descarga(): void
    {
        Storage::fake(DigitalizacionDocumentoService::DISCO);
        $documento = $this->crearDocumento('DOC-1', $this->ana, '2027-06-01');
        $this->como($this->ana)->post("/api/documentos/{$documento->id}/archivos", [
            'archivo' => UploadedFile::fake()->createWithContent('poliza.pdf', "%PDF-1.4\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertCreated();
        $id = $documento->archivos()->value('id');

        $respuesta = $this->como($this->carla)->get("/api/archivos/{$id}/vista");
        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', $respuesta->headers->get('Content-Disposition'));

        $this->como($this->luis)->getJson("/api/archivos/{$id}/vista")->assertForbidden();
    }

    // --- HU-018: avisos por correo -----------------------------------------

    /** BDD-018-01 */
    public function test_la_revision_diaria_envia_un_correo_al_responsable_por_cada_alerta_nueva(): void
    {
        Mail::fake();
        $documento = $this->crearDocumento('DOC-1', $this->ana, '2026-12-16', ['nombre' => 'Póliza automotor']);

        $resumen = $this->revisar();

        $this->assertSame(1, $resumen['correos_enviados']);
        Mail::assertSent(AlertaVencimientoMail::class, function (AlertaVencimientoMail $correo) use ($documento) {
            $correo->assertSeeInHtml('DOC-1');
            $correo->assertSeeInHtml('Transportes Andes S.R.L.');
            $correo->assertSeeInHtml('16/12/2026');
            $correo->assertSeeInHtml('15 días restantes');
            $correo->assertSeeInHtml("/documentos/{$documento->id}");

            return $correo->hasTo($this->ana->email)
                && $correo->envelope()->subject === 'Alerta de 15 días: DOC-1 vence el 16/12/2026';
        });
        $this->assertNotNull(Alerta::query()->sole()->correo_enviado_at);
    }

    /** BDD-018-02: cada alerta se avisa una sola vez. */
    public function test_no_reenvia_el_correo_si_la_revision_se_repite(): void
    {
        Mail::fake();
        $this->crearDocumento('DOC-1', $this->ana, '2026-12-16');

        $this->revisar();
        $segunda = $this->revisar();

        $this->assertSame(0, $segunda['correos_enviados']);
        Mail::assertSentCount(1);
    }

    /** BDD-018-03: un fallo del servidor de correo no detiene la revisión y se reintenta. */
    public function test_si_el_correo_falla_la_alerta_se_genera_igual_y_se_reintenta_al_dia_siguiente(): void
    {
        $this->crearDocumento('DOC-1', $this->ana, '2026-12-16');
        // Servidor SMTP inalcanzable (puerto cerrado): el envío lanza una excepción real.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 1,
        ]);

        $resumen = $this->revisar();

        $this->assertSame(1, $resumen['alertas_generadas']);
        $this->assertSame(1, $resumen['correos_fallidos']);
        $this->assertNull(Alerta::query()->sole()->correo_enviado_at);

        // Al día siguiente el servidor de correo vuelve a funcionar.
        Mail::fake();
        $this->assertSame(1, $this->revisar()['correos_enviados']);
        Mail::assertSent(AlertaVencimientoMail::class, 1);
    }

    /** BDD-018-04: no se avisa a un destinatario inactivo ni por alertas invalidadas. */
    public function test_no_envia_correo_a_destinatarios_inactivos_ni_por_alertas_invalidadas(): void
    {
        Mail::fake();
        $pedro = $this->crearUsuario('Pedro', User::ROL_SEG, User::ESTADO_INACTIVO);
        $inactivo = $this->crearDocumento('DOC-1', $pedro, '2026-12-16');
        $this->crearAlerta($inactivo, 15);
        $otro = $this->crearDocumento('DOC-2', $this->ana, '2026-12-16');
        $this->crearAlerta($otro, 15)->invalidar();

        app(RevisionVencimientosService::class)->enviarAvisosPorCorreo();

        Mail::assertNothingSent();
    }

    /** La alerta expone cuándo se avisó por correo. */
    public function test_la_alerta_muestra_si_se_aviso_por_correo(): void
    {
        Mail::fake();
        $this->crearDocumento('DOC-1', $this->ana, '2026-12-16');
        $this->revisar();

        $this->como($this->ana)->getJson('/api/alertas')->assertOk()
            ->assertJsonPath('data.0.correo_enviado_at', now()->toIso8601String());
    }
}
