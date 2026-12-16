<?php

namespace Tests\Integration\Api;

use App\Models\EventoSeguridad;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** HU-020 · RNF-09 · registro y consulta de eventos de seguridad. */
class EventosSeguridadApiTest extends ApiTestCase
{
    private function login(string $correo, string $contrasena): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/login', ['email' => $correo, 'password' => $contrasena]);
    }

    private function unicoEvento(): EventoSeguridad
    {
        $this->assertSame(1, EventoSeguridad::query()->count());

        return EventoSeguridad::query()->firstOrFail();
    }

    /** CA-01, RN-02. */
    public function test_el_inicio_de_sesion_exitoso_registra_usuario_ip_metodo_ruta_y_fecha(): void
    {
        $token = $this->login(strtoupper($this->ana->email), 'Secreta123')->assertOk()->json('token');

        $evento = $this->unicoEvento();
        $this->assertSame(EventoSeguridad::LOGIN_EXITOSO, $evento->tipo);
        $this->assertSame($this->ana->id, $evento->usuario_id);
        $this->assertSame($this->ana->email, $evento->correo);
        $this->assertSame('127.0.0.1', $evento->ip);
        $this->assertSame('POST', $evento->metodo);
        $this->assertSame('api/login', $evento->ruta);
        $this->assertSame('2026-12-01 10:00:00', $evento->created_at->format('Y-m-d H:i:s'));
        $this->assertStringNotContainsString($token, json_encode($evento->getAttributes(), JSON_UNESCAPED_SLASHES));
        $this->assertStringNotContainsString('Secreta123', json_encode($evento->getAttributes()));
    }

    /** CA-02. */
    public function test_el_inicio_de_sesion_fallido_registra_el_correo_sin_la_contrasena(): void
    {
        $this->login(strtoupper($this->ana->email), 'Equivocada99')->assertStatus(422);

        $evento = $this->unicoEvento();
        $this->assertSame(EventoSeguridad::LOGIN_FALLIDO, $evento->tipo);
        $this->assertSame($this->ana->email, $evento->correo);
        $this->assertSame($this->ana->id, $evento->usuario_id);
        $this->assertStringNotContainsString('Equivocada99', json_encode($evento->getAttributes()));
    }

    /** CA-02, RN-02: "usuario (si se conoce)". */
    public function test_el_intento_con_un_correo_desconocido_se_registra_sin_usuario(): void
    {
        $this->login('nadie@aseguradora.com', 'Equivocada99')->assertStatus(422);

        $evento = $this->unicoEvento();
        $this->assertSame(EventoSeguridad::LOGIN_FALLIDO, $evento->tipo);
        $this->assertNull($evento->usuario_id);
        $this->assertSame('nadie@aseguradora.com', $evento->correo);
    }

    /** CA-02: el rechazo de un usuario inactivo también es un inicio fallido. */
    public function test_el_intento_de_un_usuario_inactivo_se_registra_como_fallido(): void
    {
        $inactivo = $this->crearUsuario('Pedro', User::ROL_SEG, User::ESTADO_INACTIVO);

        $this->login($inactivo->email, 'Secreta123')->assertStatus(422);

        $evento = $this->unicoEvento();
        $this->assertSame(EventoSeguridad::LOGIN_FALLIDO, $evento->tipo);
        $this->assertSame($inactivo->id, $evento->usuario_id);
    }

    /** CA-03. */
    public function test_el_intento_durante_el_bloqueo_se_registra_como_bloqueado(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login($this->ana->email, 'Incorrecta1')->assertStatus(422);
        }
        $this->assertDatabaseMissing('eventos_seguridad', ['tipo' => EventoSeguridad::LOGIN_BLOQUEADO]);

        $this->login($this->ana->email, 'Secreta123')->assertStatus(429);

        $this->assertSame(5, EventoSeguridad::query()->where('tipo', EventoSeguridad::LOGIN_FALLIDO)->count());
        $this->assertDatabaseHas('eventos_seguridad', [
            'tipo' => EventoSeguridad::LOGIN_BLOQUEADO,
            'correo' => $this->ana->email,
            'usuario_id' => $this->ana->id,
        ]);
        $this->assertDatabaseMissing('eventos_seguridad', ['tipo' => EventoSeguridad::LOGIN_EXITOSO]);
    }

    /** CA-04: rechazo del middleware "rol". La ruta no incluye los parámetros de consulta. */
    public function test_un_403_por_rol_registra_usuario_metodo_y_ruta(): void
    {
        $this->como($this->ana)->postJson('/api/clientes?clave=valor', ['telefono' => '70000000'])->assertForbidden();

        $evento = $this->unicoEvento();
        $this->assertSame(EventoSeguridad::ACCESO_DENEGADO, $evento->tipo);
        $this->assertSame($this->ana->id, $evento->usuario_id);
        $this->assertSame('POST', $evento->metodo);
        $this->assertSame('api/clientes', $evento->ruta);
        $this->assertSame('127.0.0.1', $evento->ip);
        $this->assertNull($evento->correo);
    }

    /** CA-04, RN-01: también los 403 que decide DocumentoPolicy. */
    public function test_un_403_de_la_policy_tambien_se_registra(): void
    {
        $documento = $this->crearDocumento('DOC-0001', $this->luis, '2027-06-01');

        $this->como($this->ana)->getJson("/api/documentos/{$documento->id}")->assertForbidden();

        $evento = $this->unicoEvento();
        $this->assertSame(EventoSeguridad::ACCESO_DENEGADO, $evento->tipo);
        $this->assertSame("api/documentos/{$documento->id}", $evento->ruta);
    }

    public function test_las_respuestas_que_no_son_403_no_registran_acceso_denegado(): void
    {
        $this->getJson('/api/documentos')->assertUnauthorized();
        $this->como($this->admin)->getJson('/api/usuarios')->assertOk();
        $this->como($this->admin)->getJson('/api/usuarios/999999')->assertNotFound();

        $this->assertDatabaseCount('eventos_seguridad', 0);
    }

    /** Una ruta más larga que la columna no impide registrar el evento. */
    public function test_una_ruta_muy_larga_se_recorta(): void
    {
        $this->como($this->ana)->getJson('/api/reportes/'.str_repeat('a', 400))->assertForbidden();

        $this->assertSame(255, mb_strlen($this->unicoEvento()->ruta));
    }

    /** CA-05. */
    public function test_solo_el_administrador_consulta_los_eventos(): void
    {
        $this->getJson('/api/eventos-seguridad')->assertUnauthorized();
        foreach ([$this->ana, $this->carla] as $usuario) {
            $this->como($usuario)->getJson('/api/eventos-seguridad')
                ->assertForbidden()
                ->assertJsonPath('codigo', 'SIN_PERMISO');
        }

        $this->como($this->admin)->getJson('/api/eventos-seguridad')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo', EventoSeguridad::ACCESO_DENEGADO)
            ->assertJsonPath('data.0.usuario.email', $this->carla->email)
            ->assertJsonPath('data.0.ruta', 'api/eventos-seguridad');
    }

    /** RN-03: más recientes primero, filtro por tipo y paginación. */
    public function test_la_consulta_ordena_filtra_y_pagina(): void
    {
        $this->login($this->ana->email, 'Equivocada99');
        $this->travel(1)->minutes();
        $this->login($this->ana->email, 'Secreta123');
        $this->travel(1)->minutes();
        $this->login($this->luis->email, 'Equivocada99');
        $this->como($this->admin);

        $tipos = $this->getJson('/api/eventos-seguridad')->assertOk()->json('data.*.tipo');
        $this->assertSame(['LOGIN_FALLIDO', 'LOGIN_EXITOSO', 'LOGIN_FALLIDO'], $tipos);

        $correos = $this->getJson('/api/eventos-seguridad?tipo=LOGIN_FALLIDO')->assertOk()->json('data.*.correo');
        $this->assertSame([$this->luis->email, $this->ana->email], $correos);

        $this->getJson('/api/eventos-seguridad?por_pagina=2')
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/eventos-seguridad?tipo=OTRO')->assertStatus(422)->assertJsonValidationErrors('tipo');
    }

    /** RN-03: ni el Administrador modifica o borra eventos desde la API. */
    public function test_la_api_no_permite_modificar_ni_borrar_eventos(): void
    {
        $this->login($this->ana->email, 'Secreta123');
        $id = $this->unicoEvento()->id;
        $this->como($this->admin);

        $this->deleteJson('/api/eventos-seguridad')->assertStatus(405);
        $this->postJson('/api/eventos-seguridad', ['tipo' => 'LOGIN_EXITOSO'])->assertStatus(405);
        $this->putJson("/api/eventos-seguridad/{$id}", ['tipo' => 'LOGIN_FALLIDO'])->assertNotFound();
        $this->deleteJson("/api/eventos-seguridad/{$id}")->assertNotFound();

        $this->assertSame(EventoSeguridad::LOGIN_EXITOSO, $this->unicoEvento()->tipo);
    }

    /** Si el registro falla, la respuesta no cambia y el log no recibe datos personales. */
    public function test_un_fallo_al_registrar_no_cambia_la_respuesta(): void
    {
        Schema::drop('eventos_seguridad');
        $log = Log::spy();

        $this->como($this->ana)->getJson('/api/usuarios')->assertForbidden();
        $this->login($this->ana->email, 'Equivocada99')->assertStatus(422);

        // Laravel también reporta la excepción del 403: se cuentan solo las entradas del servicio.
        $log->shouldHaveReceived('error')->withArgs(
            fn (string $mensaje, array $contexto) => $mensaje === 'No se pudo registrar el evento de seguridad.'
                && array_keys($contexto) === ['tipo', 'error', 'codigo']
                && ! str_contains(json_encode($contexto), $this->ana->email),
        )->twice();
    }
}
