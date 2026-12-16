<?php

namespace Tests\Integration\Api;

use App\Models\User;
use Illuminate\Testing\TestResponse;

/** HU-022 · PRD RNF-11 · ASVS 3.3.3 (cerrar las demás sesiones). Usa tokens reales, no actingAs. */
class CerrarSesionesApiTest extends ApiTestCase
{
    /** CA-01 / RN-01 */
    public function test_cambiar_la_contrasena_cierra_las_otras_sesiones_y_conserva_la_actual(): void
    {
        $oficina = $this->abrirSesion($this->ana);
        $casa = $this->abrirSesion($this->ana);
        $deLuis = $this->abrirSesion($this->luis);

        $this->cambiarContrasena($oficina, 'Secreta123')->assertOk();

        $this->con($casa, 'GET', '/api/me')->assertUnauthorized();
        $this->con($oficina, 'GET', '/api/me')->assertOk();
        $this->con($deLuis, 'GET', '/api/me')->assertOk();
    }

    /** RN-01: si el cambio se rechaza, no se cierra ninguna sesión. */
    public function test_un_cambio_de_contrasena_rechazado_no_cierra_sesiones(): void
    {
        $oficina = $this->abrirSesion($this->ana);
        $casa = $this->abrirSesion($this->ana);

        $this->cambiarContrasena($oficina, 'Incorrecta1')
            ->assertStatus(422)->assertJsonValidationErrors('password_actual');

        $this->con($casa, 'GET', '/api/me')->assertOk();
        $this->con($oficina, 'GET', '/api/me')->assertOk();
    }

    /** CA-02 / RN-02 y CA-03 */
    public function test_cerrar_todas_revoca_todas_las_sesiones_propias_y_ninguna_ajena(): void
    {
        $oficina = $this->abrirSesion($this->ana);
        $casa = $this->abrirSesion($this->ana);
        $deLuis = $this->abrirSesion($this->luis);

        $this->con($oficina, 'POST', '/api/logout/todas')->assertOk();

        $this->con($oficina, 'GET', '/api/me')->assertUnauthorized();
        $this->con($casa, 'GET', '/api/me')->assertUnauthorized();
        $this->con($deLuis, 'GET', '/api/me')->assertOk();
        $this->assertSame(0, $this->ana->tokens()->count());
    }

    public function test_cerrar_todas_exige_sesion(): void
    {
        $this->postJson('/api/logout/todas')->assertUnauthorized()->assertJsonPath('codigo', 'NO_AUTENTICADO');
    }

    private function abrirSesion(User $usuario): string
    {
        return $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'Secreta123'])
            ->assertOk()->json('token');
    }

    private function cambiarContrasena(string $token, string $actual): TestResponse
    {
        return $this->con($token, 'PUT', '/api/me/password', [
            'password_actual' => $actual,
            'password' => 'NuevaClave456',
            'password_confirmation' => 'NuevaClave456',
        ]);
    }

    /** Petición con el token dado; olvida el usuario que el guard recuerda de la petición anterior. */
    private function con(string $token, string $metodo, string $ruta, array $datos = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->json($metodo, $ruta, $datos);
    }
}
