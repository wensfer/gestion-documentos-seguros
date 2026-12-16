<?php

namespace Tests\Integration\Api;

use App\Models\ArchivoDocumento;
use App\Services\DigitalizacionDocumentoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/** HU-021 — Cabeceras de seguridad en la API (RNF-10). Escenarios BDD-021-xx. */
class CabecerasSeguridadApiTest extends ApiTestCase
{
    private const CSP_RESTRICTIVA = "default-src 'none'; frame-ancestors 'none'";

    private function assertCabecerasRestrictivas(TestResponse $respuesta): void
    {
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', self::CSP_RESTRICTIVA);
        $this->assertStringContainsString('no-store', (string) $respuesta->headers->get('Cache-Control'));
    }

    private function urlVistaPrevia(): string
    {
        Storage::fake(DigitalizacionDocumentoService::DISCO);
        $documento = $this->crearDocumento('DOC-1', $this->ana, '2027-06-01');
        $this->como($this->ana)->post("/api/documentos/{$documento->id}/archivos", [
            'archivo' => UploadedFile::fake()->createWithContent('poliza.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertCreated();

        return '/api/archivos/'.ArchivoDocumento::query()->sole()->id.'/vista';
    }

    /** BDD-021-01, CA-01: también en los errores, que no pasan por el controlador. */
    public function test_las_respuestas_de_error_llevan_las_cabeceras(): void
    {
        $this->assertCabecerasRestrictivas($this->getJson('/api/documentos')->assertUnauthorized());
        $this->assertCabecerasRestrictivas($this->getJson('/api/login')->assertStatus(405));
        $this->assertCabecerasRestrictivas($this->getJson('/api/no-existe')->assertNotFound());
        $this->assertCabecerasRestrictivas($this->postJson('/api/login')->assertUnprocessable());
        $this->assertCabecerasRestrictivas($this->como($this->ana)->getJson('/api/usuarios')->assertForbidden());
    }

    /** BDD-021-01, BDD-021-03, CA-01, CA-03 */
    public function test_los_datos_autenticados_llevan_las_cabeceras_y_no_se_guardan_en_cache(): void
    {
        $this->assertCabecerasRestrictivas($this->como($this->ana)->getJson('/api/documentos')->assertOk());
    }

    /** BDD-021-02, CA-02 */
    public function test_la_api_no_revela_la_tecnologia_del_servidor(): void
    {
        Route::get('/api/prueba-cabeceras', fn () => response()->json()->header('X-Powered-By', 'PHP/8.2'));

        $this->getJson('/api/prueba-cabeceras')->assertOk()->assertHeaderMissing('X-Powered-By');
    }

    /** BDD-021-04, CA-04: solo el propio sitio y el origen de FRONTEND_URL, sin su ruta. */
    public function test_la_vista_previa_solo_admite_marcos_del_sitio_y_de_la_spa(): void
    {
        $url = $this->urlVistaPrevia();
        config(['app.frontend_url' => 'https://spa.example:8443/app/']);

        $respuesta = $this->get($url)->assertOk()
            ->assertHeaderMissing('X-Frame-Options')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'self' https://spa.example:8443");
        $this->assertStringContainsString('no-store', (string) $respuesta->headers->get('Cache-Control'));
    }

    /** RN-03: un FRONTEND_URL mal configurado no abre la vista previa a otros sitios. */
    public function test_un_frontend_url_invalido_no_amplia_los_marcos_permitidos(): void
    {
        $url = $this->urlVistaPrevia();

        foreach (['', '*', 'https://*', 'https://spa.example; script-src *', 'https://spa.example https://otro.example'] as $valor) {
            config(['app.frontend_url' => $valor]);
            $this->get($url)->assertOk()
                ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'self'");
        }
    }

    /** RN-03: la excepción es solo para el archivo; su error y la descarga no admiten marcos. */
    public function test_la_descarga_y_los_errores_de_la_vista_previa_no_admiten_marcos(): void
    {
        $url = $this->urlVistaPrevia();

        $this->assertCabecerasRestrictivas($this->get(str_replace('/vista', '/descarga', $url))->assertOk());
        $this->assertCabecerasRestrictivas($this->como($this->luis)->getJson($url)->assertForbidden());
    }
}
