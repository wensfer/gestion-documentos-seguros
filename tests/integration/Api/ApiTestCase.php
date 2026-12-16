<?php

namespace Tests\Integration\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/** Base de las pruebas de la API REST interna. "Hoy" es 01/12/2026 (BDD/README). */
abstract class ApiTestCase extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    protected User $admin;

    protected User $ana;

    protected User $luis;

    protected User $carla;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->admin = $this->crearUsuario('Marta', User::ROL_ADM);
        $this->ana = $this->crearUsuario('Ana');
        $this->luis = $this->crearUsuario('Luis');
        $this->carla = $this->crearUsuario('Carla', User::ROL_SUPER);
    }

    protected function como(User $usuario): static
    {
        Sanctum::actingAs($usuario);

        return $this;
    }

    /** HU-021 RN-01 y RN-02: cabeceras de toda respuesta de /api, salvo la vista previa (RN-03). */
    protected function assertCabecerasRestrictivas(TestResponse $respuesta): void
    {
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->assertHeaderMissing('X-Powered-By');
        $this->assertStringContainsString('no-store', (string) $respuesta->headers->get('Cache-Control'));
    }
}
