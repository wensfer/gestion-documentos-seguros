<?php

namespace Tests\Unit;

use App\Models\Documento;
use App\Models\User;
use App\Policies\DocumentoPolicy;
use PHPUnit\Framework\TestCase;

/**
 * Matriz RBAC 3.2 del PRD aplicada a un documento (RF-12, RNF-02; SOL-01).
 * Modelos en memoria, sin base de datos.
 */
class DocumentoPolicyTest extends TestCase
{
    private DocumentoPolicy $politica;

    protected function setUp(): void
    {
        parent::setUp();
        $this->politica = new DocumentoPolicy;
    }

    private function usuario(int $id, string $rol): User
    {
        $usuario = new User;
        $usuario->forceFill(['id' => $id, 'rol' => $rol, 'estado' => User::ESTADO_ACTIVO]);

        return $usuario;
    }

    private function documentoDe(int $responsableId): Documento
    {
        $documento = new Documento;
        $documento->forceFill(['id' => 99, 'responsable_id' => $responsableId]);

        return $documento;
    }

    public function test_el_administrador_puede_todo(): void
    {
        $adm = $this->usuario(1, User::ROL_ADM);
        $doc = $this->documentoDe(2);

        $this->assertTrue($this->politica->view($adm, $doc));
        $this->assertTrue($this->politica->create($adm));
        $this->assertTrue($this->politica->update($adm, $doc));
        $this->assertTrue($this->politica->renovar($adm, $doc));
        $this->assertTrue($this->politica->digitalizar($adm, $doc));
        $this->assertTrue($this->politica->reasignar($adm, $doc));
    }

    public function test_el_supervisor_solo_consulta(): void
    {
        $super = $this->usuario(3, User::ROL_SUPER);
        $doc = $this->documentoDe(2);

        $this->assertTrue($this->politica->view($super, $doc));
        $this->assertFalse($this->politica->create($super));
        $this->assertFalse($this->politica->update($super, $doc));
        $this->assertFalse($this->politica->renovar($super, $doc));
        $this->assertFalse($this->politica->digitalizar($super, $doc));
        $this->assertFalse($this->politica->reasignar($super, $doc));
    }

    public function test_el_personal_de_seguros_trabaja_sobre_sus_documentos(): void
    {
        $seg = $this->usuario(2, User::ROL_SEG);
        $suyo = $this->documentoDe(2);

        $this->assertTrue($this->politica->view($seg, $suyo));
        $this->assertTrue($this->politica->create($seg));
        $this->assertTrue($this->politica->update($seg, $suyo));
        $this->assertTrue($this->politica->renovar($seg, $suyo));
        $this->assertTrue($this->politica->digitalizar($seg, $suyo));
        $this->assertFalse($this->politica->reasignar($seg, $suyo));
    }

    public function test_el_personal_de_seguros_no_accede_a_documentos_ajenos(): void
    {
        $seg = $this->usuario(2, User::ROL_SEG);
        $ajeno = $this->documentoDe(5);

        $this->assertFalse($this->politica->view($seg, $ajeno));
        $this->assertFalse($this->politica->update($seg, $ajeno));
        $this->assertFalse($this->politica->renovar($seg, $ajeno));
        $this->assertFalse($this->politica->digitalizar($seg, $ajeno));
    }
}
