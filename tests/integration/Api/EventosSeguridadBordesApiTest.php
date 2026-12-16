<?php

namespace Tests\Integration\Api;

use App\Models\EventoSeguridad;
use App\Models\User;

/** HU-020 · casos límite agregados por el agente de pruebas. */
class EventosSeguridadBordesApiTest extends ApiTestCase
{
    /** RN-01: solo los 403 son ACCESO_DENEGADO; el inactivo con sesión recibe 401 (RN-11). */
    public function test_el_401_de_un_usuario_inactivo_no_se_registra_como_acceso_denegado(): void
    {
        $inactivo = $this->crearUsuario('Pedro', User::ROL_SEG, User::ESTADO_INACTIVO);

        $this->como($inactivo)->getJson('/api/documentos')->assertUnauthorized();

        $this->assertDatabaseCount('eventos_seguridad', 0);
    }

    /** RN-02: un acceso denegado no guarda el token, el cuerpo ni los parámetros de consulta. */
    public function test_el_acceso_denegado_no_guarda_token_cuerpo_ni_consulta(): void
    {
        $token = $this->ana->createToken('spa')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/usuarios?secreto=ConsultaPrivada', ['password' => 'CuerpoPrivado99'])
            ->assertForbidden();

        $this->assertDatabaseCount('eventos_seguridad', 1);
        $fila = json_encode(EventoSeguridad::query()->firstOrFail()->getAttributes(), JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('api/usuarios', $fila);
        foreach ([$token, explode('|', $token)[1], 'CuerpoPrivado99', 'ConsultaPrivada'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $fila);
        }
    }

    /** CA-03, RN-02: el evento de bloqueo tampoco contiene la contraseña; correo desconocido sin usuario. */
    public function test_el_bloqueo_de_un_correo_desconocido_no_guarda_la_contrasena(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['email' => 'Nadie@Aseguradora.com', 'password' => 'ClavePrivada99']);
        }

        $evento = EventoSeguridad::query()->where('tipo', EventoSeguridad::LOGIN_BLOQUEADO)->sole();
        $this->assertNull($evento->usuario_id);
        $this->assertSame('nadie@aseguradora.com', $evento->correo);
        $this->assertSame('api/login', $evento->ruta);
        $this->assertSame('127.0.0.1', $evento->ip);
        $this->assertStringNotContainsString('ClavePrivada99', EventoSeguridad::query()->get()->toJson());
    }

    /** CA-05: el tamaño de página tiene límites y la respuesta trae solo los campos de RN-02. */
    public function test_la_consulta_limita_la_pagina_y_expone_solo_los_datos_del_evento(): void
    {
        $this->postJson('/api/login', ['email' => 'nadie@aseguradora.com', 'password' => 'ClavePrivada99']);
        $this->como($this->admin);

        $this->getJson('/api/eventos-seguridad?por_pagina=0')->assertStatus(422);
        $this->getJson('/api/eventos-seguridad?por_pagina=201')->assertStatus(422);

        $evento = $this->getJson('/api/eventos-seguridad?por_pagina=200')->assertOk()->json('data.0');
        $this->assertSame(
            ['id', 'tipo', 'usuario', 'correo', 'ip', 'metodo', 'ruta', 'created_at'],
            array_keys($evento),
        );
        $this->assertNull($evento['usuario']);
    }
}
