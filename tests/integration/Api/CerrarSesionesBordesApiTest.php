<?php

namespace Tests\Integration\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

/** HU-022: casos límite (roles, rechazos, sesión revocada y usuario inactivo). Usa tokens reales. */
class CerrarSesionesBordesApiTest extends ApiTestCase
{
    /** RN-01 para todos los roles del personal (ADM, SEG y SUPER). */
    public function test_el_cambio_de_contrasena_cierra_las_otras_sesiones_en_todos_los_roles(): void
    {
        foreach ([$this->admin, $this->ana, $this->carla] as $usuario) {
            $actual = $this->abrirSesion($usuario);
            $otra = $this->abrirSesion($usuario);

            $this->cambiarContrasena($actual, 'NuevaClave456', 'NuevaClave456')->assertOk();

            $this->con($otra, 'GET', '/api/me')->assertUnauthorized();
            $this->con($actual, 'GET', '/api/me')->assertOk();
            $this->assertSame(1, $usuario->tokens()->count());
        }
    }

    /** RN-02 para ADM y SUPER. */
    public function test_cerrar_todas_funciona_para_administrador_y_supervisor(): void
    {
        foreach ([$this->admin, $this->carla] as $usuario) {
            $una = $this->abrirSesion($usuario);
            $otra = $this->abrirSesion($usuario);

            $this->con($una, 'POST', '/api/logout/todas')->assertOk();

            $this->con($una, 'GET', '/api/me')->assertUnauthorized();
            $this->con($otra, 'GET', '/api/me')->assertUnauthorized();
        }
    }

    /** RN-01: una contraseña nueva inválida no cambia nada ni cierra sesiones. */
    public function test_una_contrasena_nueva_invalida_no_cierra_sesiones(): void
    {
        $actual = $this->abrirSesion($this->ana);
        $otra = $this->abrirSesion($this->ana);

        $this->cambiarContrasena($actual, 'corta', 'corta')
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->cambiarContrasena($actual, 'NuevaClave456', 'OtraClave789')
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->con($otra, 'GET', '/api/me')->assertOk();
        $this->assertSame(2, $this->ana->tokens()->count());
        $this->assertTrue(Hash::check('Secreta123', $this->ana->fresh()->password));
    }

    /** Una sesión ya revocada no puede cambiar la contraseña ni cerrar las sesiones nuevas. */
    public function test_una_sesion_revocada_no_puede_operar_sobre_las_nuevas(): void
    {
        $robada = $this->abrirSesion($this->ana);
        $this->con($robada, 'POST', '/api/logout/todas')->assertOk();
        $nueva = $this->abrirSesion($this->ana);

        $this->con($robada, 'POST', '/api/logout/todas')->assertUnauthorized();
        $this->cambiarContrasena($robada, 'NuevaClave456', 'NuevaClave456')->assertUnauthorized();

        $this->con($nueva, 'GET', '/api/me')->assertOk();
        $this->assertTrue(Hash::check('Secreta123', $this->ana->fresh()->password));
    }

    public function test_un_usuario_inactivo_no_puede_usar_cerrar_todas(): void
    {
        $token = $this->abrirSesion($this->ana);
        $this->ana->forceFill(['estado' => User::ESTADO_INACTIVO])->save();

        $this->con($token, 'POST', '/api/logout/todas')->assertUnauthorized();
    }

    private function abrirSesion(User $usuario): string
    {
        return $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'Secreta123'])
            ->assertOk()->json('token');
    }

    private function cambiarContrasena(string $token, string $nueva, string $confirmacion): TestResponse
    {
        return $this->con($token, 'PUT', '/api/me/password', [
            'password_actual' => 'Secreta123',
            'password' => $nueva,
            'password_confirmation' => $confirmacion,
        ]);
    }

    private function con(string $token, string $metodo, string $ruta, array $datos = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->json($metodo, $ruta, $datos);
    }
}
