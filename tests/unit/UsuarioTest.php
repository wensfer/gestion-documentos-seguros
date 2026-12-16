<?php

namespace Tests\Unit;

use App\Exceptions\ReglaNegocioException;
use App\Http\Middleware\EnsureRol;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

/** Reglas del usuario y del middleware de roles (RF-12, RNF-02, RN-11). */
class UsuarioTest extends TestCase
{
    private function usuario(string $rol, string $estado = User::ESTADO_ACTIVO): User
    {
        $usuario = new User;
        $usuario->forceFill(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'rol' => $rol, 'estado' => $estado]);

        return $usuario;
    }

    public function test_es_rol_compara_con_uno_o_varios_roles(): void
    {
        $seg = $this->usuario(User::ROL_SEG);

        $this->assertTrue($seg->esRol(User::ROL_SEG));
        $this->assertTrue($seg->esRol(User::ROL_ADM, User::ROL_SEG));
        $this->assertFalse($seg->esRol(User::ROL_ADM, User::ROL_SUPER));
    }

    public function test_solo_el_estado_activo_permite_trabajar(): void
    {
        $this->assertTrue($this->usuario(User::ROL_SEG)->estaActivo());
        $this->assertFalse($this->usuario(User::ROL_SEG, User::ESTADO_INACTIVO)->estaActivo());
    }

    public function test_nombre_completo(): void
    {
        $this->assertSame('Ana Pérez', $this->usuario(User::ROL_SEG)->nombreCompleto());
    }

    public function test_el_middleware_deja_pasar_al_rol_permitido(): void
    {
        $request = Request::create('/api/usuarios');
        $request->setUserResolver(fn () => $this->usuario(User::ROL_ADM));

        $respuesta = (new EnsureRol)->handle($request, fn () => new Response('ok'), User::ROL_ADM);

        $this->assertSame('ok', $respuesta->getContent());
    }

    public function test_el_middleware_rechaza_otro_rol_con_403(): void
    {
        $request = Request::create('/api/usuarios');
        $request->setUserResolver(fn () => $this->usuario(User::ROL_SEG));

        try {
            (new EnsureRol)->handle($request, fn () => new Response('ok'), User::ROL_ADM, User::ROL_SUPER);
            $this->fail('Se esperaba ReglaNegocioException');
        } catch (ReglaNegocioException $e) {
            $this->assertSame(ReglaNegocioException::SIN_PERMISO, $e->codigo);
            $this->assertSame(403, $e->estadoHttp());
        }
    }

    public function test_el_middleware_rechaza_sin_usuario(): void
    {
        $this->expectException(ReglaNegocioException::class);

        (new EnsureRol)->handle(Request::create('/api/usuarios'), fn () => new Response('ok'), User::ROL_ADM);
    }

    public function test_las_demas_reglas_de_negocio_responden_422(): void
    {
        $e = new ReglaNegocioException(ReglaNegocioException::FECHAS_INCOHERENTES, 'x');

        $this->assertSame(422, $e->estadoHttp());
    }
}
