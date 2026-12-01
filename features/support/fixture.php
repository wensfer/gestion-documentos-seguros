<?php

/**
 * Prepara datos para los escenarios BDD directamente en la base de pruebas.
 *
 *   php features/support/fixture.php reiniciar            (migrate:fresh)
 *   php features/support/fixture.php usuarios  < json     ([{nombre, correo, contraseña, rol, estado}])
 *   php features/support/fixture.php cliente   < json     ({nombre, correo})
 *
 * La base se toma de las variables de entorno (DB_DATABASE). Por seguridad se
 * niega a trabajar sobre la base de desarrollo "backend".
 */

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

$backend = __DIR__ . '/../../BACKEND';
require $backend . '/vendor/autoload.php';
$app = require $backend . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$base = config('database.connections.' . config('database.default') . '.database');
if (in_array($base, ['backend', '', null], true)) {
    fwrite(STDERR, "Se niega a modificar la base \"{$base}\": use una base de pruebas (BDD_DB).\n");
    exit(2);
}

$accion = $argv[1] ?? '';
$datos = json_decode(stream_get_contents(STDIN) ?: 'null', true) ?? [];

switch ($accion) {
    case 'reiniciar':
        Artisan::call('migrate:fresh', ['--force' => true]);
        // Copias digitales de la ejecución anterior: solo si los escenarios usan
        // su propia carpeta (DOCUMENTOS_RUTA), nunca la de desarrollo.
        $raiz = config('filesystems.disks.documentos.root');
        if (env('DOCUMENTOS_RUTA') && $raiz !== storage_path('app/private/documentos')) {
            File::deleteDirectory($raiz);
        }
        break;

    case 'documento':
        // {codigo, responsable}: crea un documento vigente y escribe su id.
        $responsable = User::query()->where('email', mb_strtolower($datos['responsable']))->firstOrFail();
        $cliente = Cliente::query()->first();
        if (! $cliente) {
            $cliente = (new Cliente())->forceFill([
                'tipo_cliente' => 'JURIDICO',
                'nombre_razon_social' => 'Transportes Andes S.R.L.',
                'ci_nit' => '1020304025',
                'estado' => 'ACTIVO',
            ]);
            $cliente->save();
        }
        $vencimiento = now()->addDays(200)->startOfDay();
        $documento = (new Documento())->forceFill([
            'codigo' => $datos['codigo'],
            'nombre' => 'Documento ' . $datos['codigo'],
            'tipo_documento_id' => TipoDocumento::query()->where('nombre', 'Certificado de seguro')->value('id'),
            'cliente_id' => $cliente->id,
            'fecha_vigencia' => now()->subDays(165)->toDateString(),
            'fecha_vencimiento' => $vencimiento->toDateString(),
            'estado' => Documento::calcularEstado($vencimiento, now()),
            'responsable_id' => $responsable->id,
            'registrado_por_id' => $responsable->id,
        ]);
        $documento->save();
        echo $documento->id . "\n";
        exit(0);

    case 'usuarios':
        foreach ($datos as $i => $fila) {
            [$nombres, $apellidos] = array_pad(explode(' ', trim($fila['nombre']), 2), 2, '-');
            (new User())->forceFill([
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'ci' => 'BDD' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'email' => mb_strtolower($fila['correo']),
                'password' => $fila['contraseña'],
                'rol' => strtoupper($fila['rol']),
                'estado' => mb_strtoupper($fila['estado'] ?? 'Activo') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
            ])->save();
        }
        break;

    case 'cliente':
        (new Cliente())->forceFill([
            'tipo_cliente' => 'JURIDICO',
            'nombre_razon_social' => $datos['nombre'],
            'ci_nit' => (string) random_int(1000000000, 9999999999),
            'email' => $datos['correo'] ?? null,
            'estado' => 'ACTIVO',
        ])->save();
        break;

    default:
        fwrite(STDERR, "Acción desconocida: {$accion}\n");
        exit(1);
}

echo "ok\n";
