<?php

namespace Tests\Integration\Api;

use App\Models\Cliente;
use App\Models\User;

/** HU-001, HU-002, HU-014, HU-016 · SOL-06 (último ADM) · matriz RBAC 3.2. */
class UsuariosClientesTiposApiTest extends ApiTestCase
{
    private function datosUsuario(array $extra = []): array
    {
        return array_merge([
            'nombres' => 'Jorge',
            'apellidos' => 'Salinas',
            'ci' => '7654321',
            'email' => 'jorge@aseguradora.com',
            'password' => 'Clave2026',
            'rol' => 'SEG',
        ], $extra);
    }

    public function test_el_administrador_registra_un_usuario_activo_sin_exponer_la_contrasena(): void
    {
        $this->como($this->admin)->postJson('/api/usuarios', $this->datosUsuario())
            ->assertCreated()
            ->assertJsonPath('data.estado', 'ACTIVO')
            ->assertJsonMissingPath('data.password');
    }

    public function test_el_correo_es_unico_sin_distinguir_mayusculas(): void
    {
        $this->como($this->admin)->postJson('/api/usuarios', $this->datosUsuario(['email' => strtoupper($this->ana->email)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_la_contrasena_debe_cumplir_la_politica(): void
    {
        $this->como($this->admin)->postJson('/api/usuarios', $this->datosUsuario(['password' => 'solotexto']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_el_personal_de_seguros_y_el_supervisor_no_gestionan_usuarios_clientes_ni_tipos(): void
    {
        foreach ([$this->ana, $this->carla] as $usuario) {
            $this->como($usuario)->postJson('/api/usuarios', $this->datosUsuario())->assertForbidden();
            $this->como($usuario)->getJson('/api/clientes')->assertForbidden();
            $this->como($usuario)->postJson('/api/tipos-documento', ['nombre' => 'Otro', 'requiere_numero_poliza' => false])->assertForbidden();
        }
    }

    public function test_no_se_desactiva_un_seg_con_documentos_asignados(): void
    {
        $this->crearDocumento('DOC-0001', $this->luis, '2027-06-01');

        $this->como($this->admin)->patchJson("/api/usuarios/{$this->luis->id}/desactivar")
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'DOCUMENTOS_ASIGNADOS')
            ->assertJsonPath('contexto.documentos_asignados', 1);
    }

    public function test_el_administrador_no_se_desactiva_a_si_mismo_ni_deja_el_sistema_sin_administrador(): void
    {
        $this->como($this->admin)->patchJson("/api/usuarios/{$this->admin->id}/desactivar")
            ->assertStatus(422)->assertJsonPath('codigo', 'AUTODESACTIVACION');

        $this->como($this->admin)->putJson("/api/usuarios/{$this->admin->id}", [
            'nombres' => 'Marta', 'apellidos' => 'Prueba', 'ci' => $this->admin->ci,
            'email' => $this->admin->email, 'rol' => 'SUPER',
        ])->assertStatus(422)->assertJsonPath('codigo', 'ULTIMO_ADMINISTRADOR');

        $otro = $this->crearUsuario('Raul', User::ROL_ADM);
        $this->como($this->admin)->patchJson("/api/usuarios/{$otro->id}/desactivar")
            ->assertOk()->assertJsonPath('data.estado', 'INACTIVO');
    }

    public function test_no_se_cambia_el_rol_de_un_seg_con_documentos(): void
    {
        $this->crearDocumento('DOC-0001', $this->luis, '2027-06-01');

        $this->como($this->admin)->putJson("/api/usuarios/{$this->luis->id}", [
            'nombres' => 'Luis', 'apellidos' => 'Prueba', 'ci' => $this->luis->ci,
            'email' => $this->luis->email, 'rol' => 'SUPER',
        ])->assertStatus(422)->assertJsonPath('codigo', 'DOCUMENTOS_ASIGNADOS');
    }

    public function test_el_administrador_registra_un_cliente_y_el_ci_nit_es_unico(): void
    {
        $datos = ['tipo_cliente' => 'NATURAL', 'nombre_razon_social' => 'Rosa Quispe', 'ci_nit' => '5544332'];

        $this->como($this->admin)->postJson('/api/clientes', $datos)
            ->assertCreated()->assertJsonPath('data.estado', 'ACTIVO');
        $this->como($this->admin)->postJson('/api/clientes', $datos)
            ->assertStatus(422)->assertJsonValidationErrors('ci_nit');
    }

    public function test_un_cliente_inactivo_no_se_ofrece_al_personal_de_seguros(): void
    {
        $cliente = Cliente::query()->create(['tipo_cliente' => 'NATURAL', 'nombre_razon_social' => 'Inactivo', 'ci_nit' => '1', 'estado' => 'ACTIVO']);
        $this->como($this->admin)->patchJson("/api/clientes/{$cliente->id}/desactivar")->assertOk();

        $ids = collect($this->como($this->ana)->getJson('/api/catalogos')->json('clientes'))->pluck('id');
        $this->assertNotContains($cliente->id, $ids);
    }

    public function test_tipos_de_documento_con_nombre_unico_sin_distinguir_mayusculas(): void
    {
        $this->como($this->admin)->postJson('/api/tipos-documento', ['nombre' => 'póliza', 'requiere_numero_poliza' => true])
            ->assertStatus(422)->assertJsonValidationErrors('nombre');

        $id = $this->como($this->admin)->postJson('/api/tipos-documento', ['nombre' => 'Endoso', 'requiere_numero_poliza' => true])
            ->assertCreated()->json('data.id');

        $this->como($this->admin)->patchJson("/api/tipos-documento/{$id}/desactivar")
            ->assertOk()->assertJsonPath('data.estado', 'INACTIVO');
    }
}
