<?php

namespace Tests\Integration\Api;

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use RuntimeException;

/** HU-021 — casos límite agregados por el agente de pruebas (roles, preflight, 500, login). */
class CabecerasSeguridadCasosLimiteApiTest extends ApiTestCase
{
    private function assertCabeceras(TestResponse $respuesta): void
    {
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->assertHeaderMissing('X-Powered-By');
        $this->assertStringContainsString('no-store', (string) $respuesta->headers->get('Cache-Control'));
    }

    /** CA-01, CA-03: todos los roles. */
    public function test_cada_rol_recibe_las_cabeceras(): void
    {
        foreach ([$this->admin, $this->ana, $this->carla] as $usuario) {
            $this->assertCabeceras($this->como($usuario)->getJson('/api/documentos')->assertOk());
        }
    }

    /** CA-01: el preflight CORS lo responde un middleware antes del controlador. */
    public function test_el_preflight_cors_lleva_las_cabeceras(): void
    {
        $this->assertCabeceras($this->call('OPTIONS', '/api/documentos', server: [
            'HTTP_ORIGIN' => 'http://localhost:9000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertNoContent());
    }

    /** CA-01: un error interno tampoco pierde las cabeceras. */
    public function test_un_error_interno_lleva_las_cabeceras(): void
    {
        Route::get('/api/prueba-error', fn () => throw new RuntimeException('fallo de prueba'));

        $this->assertCabeceras($this->getJson('/api/prueba-error')->assertStatus(500));
    }

    /** CA-03, RN-02: la respuesta que entrega el token no se guarda en caché. */
    public function test_el_inicio_de_sesion_no_se_guarda_en_cache(): void
    {
        $this->ana->forceFill(['password' => 'Secreta123'])->save();

        $this->assertCabeceras($this->postJson('/api/login', [
            'email' => $this->ana->email,
            'password' => 'Secreta123',
        ])->assertOk());
    }

    /** RN-03: sin sesión, la vista previa no admite marcos. */
    public function test_la_vista_previa_sin_sesion_no_admite_marcos(): void
    {
        $this->assertCabeceras($this->getJson('/api/archivos/1/vista')->assertUnauthorized());
    }
}
