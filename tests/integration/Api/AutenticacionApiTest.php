<?php

namespace Tests\Integration\Api;

use App\Models\User;

/** HU-012 · PRD RF-12, RN-11 · SOL-05 (política de contraseñas y sesión). */
class AutenticacionApiTest extends ApiTestCase
{
    public function test_un_usuario_activo_inicia_sesion_y_recibe_un_token(): void
    {
        $respuesta = $this->postJson('/api/login', ['email' => strtoupper($this->ana->email), 'password' => 'Secreta123']);

        $respuesta->assertOk()
            ->assertJsonPath('usuario.rol', 'SEG')
            ->assertJsonMissingPath('usuario.password');
        $this->assertNotEmpty($respuesta->json('token'));
    }

    public function test_un_usuario_inactivo_no_inicia_sesion_y_el_mensaje_no_revela_el_motivo(): void
    {
        $inactivo = $this->crearUsuario('Pedro', User::ROL_SEG, User::ESTADO_INACTIVO);

        $this->postJson('/api/login', ['email' => $inactivo->email, 'password' => 'Secreta123'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Credenciales incorrectas o usuario sin acceso.');
    }

    public function test_cinco_intentos_fallidos_bloquean_el_acceso_temporalmente(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $this->ana->email, 'password' => 'Incorrecta1'])->assertStatus(422);
        }

        // Ni siquiera la contraseña correcta entra durante el bloqueo.
        $this->postJson('/api/login', ['email' => $this->ana->email, 'password' => 'Secreta123'])
            ->assertStatus(429)
            ->assertJsonPath('codigo', 'BLOQUEO_TEMPORAL');

        $this->travel(16)->minutes();
        $this->postJson('/api/login', ['email' => $this->ana->email, 'password' => 'Secreta123'])->assertOk();
    }

    public function test_sin_sesion_la_api_responde_401(): void
    {
        $this->getJson('/api/documentos')->assertUnauthorized()->assertJsonPath('codigo', 'NO_AUTENTICADO');
    }

    public function test_un_token_de_un_usuario_desactivado_deja_de_funcionar(): void
    {
        $token = $this->postJson('/api/login', ['email' => $this->ana->email, 'password' => 'Secreta123'])->json('token');
        $this->ana->forceFill(['estado' => User::ESTADO_INACTIVO])->save();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_el_token_expira_a_las_ocho_horas(): void
    {
        $token = $this->postJson('/api/login', ['email' => $this->ana->email, 'password' => 'Secreta123'])->json('token');

        $this->travel(8 * 60 + 1)->minutes();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_cambiar_la_propia_contrasena_exige_letras_numeros_y_minimo_ocho(): void
    {
        $this->como($this->ana)->putJson('/api/me/password', [
            'password_actual' => 'Secreta123',
            'password' => 'corta1',
            'password_confirmation' => 'corta1',
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        $this->como($this->ana)->putJson('/api/me/password', [
            'password_actual' => 'Secreta123',
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ])->assertOk();
    }
}
