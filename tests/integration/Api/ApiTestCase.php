<?php

namespace Tests\Integration\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
}
