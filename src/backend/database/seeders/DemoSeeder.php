<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos de demostración para Docker, las pruebas E2E, de carga y el DAST.
 *
 * La contraseña de los usuarios de demostración NO está en el código: se lee de
 * DEMO_PASSWORD (variable de entorno). En el pipeline se genera al azar en cada
 * ejecución (Proyecto Final, regla 5: ningún secreto en el repositorio).
 *
 * Uso: DEMO_PASSWORD=... php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $clave = (string) config('app.demo.password');
        if (strlen($clave) < 8) {
            throw new RuntimeException('Defina DEMO_PASSWORD (mínimo 8 caracteres, letras y números) para cargar los datos de demostración.');
        }

        $adm = $this->usuario('Marta', 'Rojas', 'demo.adm@aseguradora.local', User::ROL_ADM, $clave);
        $ana = $this->usuario('Ana', 'Pérez', 'demo.seg@aseguradora.local', User::ROL_SEG, $clave);
        $luis = $this->usuario('Luis', 'Gómez', 'demo.seg2@aseguradora.local', User::ROL_SEG, $clave);
        $this->usuario('Carla', 'Vargas', 'demo.super@aseguradora.local', User::ROL_SUPER, $clave);

        $poliza = TipoDocumento::query()->where('requiere_numero_poliza', true)->orderBy('id')->firstOrFail();
        $otro = TipoDocumento::query()->where('requiere_numero_poliza', false)->orderBy('id')->first() ?? $poliza;

        $hoy = now()->startOfDay();
        $total = (int) config('app.demo.documentos', 60);

        for ($i = 1; $i <= $total; $i++) {
            $cliente = Cliente::query()->firstOrCreate(
                ['ci_nit' => sprintf('DEMO%05d', $i)],
                [
                    'tipo_cliente' => $i % 4 === 0 ? 'JURIDICO' : 'NATURAL',
                    'nombre_razon_social' => $i % 4 === 0 ? "Empresa Demo {$i} S.R.L." : "Cliente Demo {$i}",
                    'email' => "cliente{$i}@demo.local",
                    'estado' => 'ACTIVO',
                ],
            );

            // Reparte los vencimientos entre vencidos, próximos a vencer y vigentes.
            $vencimiento = $hoy->copy()->addDays(($i * 7) % 120 - 20);
            $tipo = $i % 3 === 0 ? $otro : $poliza;

            $documento = Documento::query()->firstOrNew(['codigo' => sprintf('DEMO-%05d', $i)]);
            $documento->fill([
                'nombre' => "{$tipo->nombre} demo {$i}",
                'tipo_documento_id' => $tipo->id,
                'cliente_id' => $cliente->id,
                'numero_poliza' => $tipo->requiere_numero_poliza ? sprintf('POL-DEMO-%05d', $i) : null,
                'fecha_vigencia' => $vencimiento->copy()->subYear(),
                'fecha_vencimiento' => $vencimiento,
            ]);
            $documento->forceFill([
                'estado' => Documento::calcularEstado($vencimiento, $hoy),
                'responsable_id' => $i % 2 === 0 ? $ana->id : $luis->id,
                'registrado_por_id' => $adm->id,
            ])->save();
        }
    }

    private function usuario(string $nombres, string $apellidos, string $email, string $rol, string $clave): User
    {
        $usuario = User::query()->firstOrNew(['email' => $email]);
        $usuario->fill([
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'ci' => substr(md5($email), 0, 8),
            'password' => $clave,
            'rol' => $rol,
        ]);
        $usuario->forceFill(['estado' => User::ESTADO_ACTIVO])->save();

        return $usuario;
    }
}
