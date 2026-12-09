<?php

/**
 * Prepara datos para los escenarios BDD directamente en la base de pruebas.
 *
 *   php features/support/fixture.php reiniciar             (migrate:fresh y borra la fecha fija)
 *   php features/support/fixture.php hoy        < json     ({fecha: AAAA-MM-DD}) fija "hoy" (BDD_RELOJ)
 *   php features/support/fixture.php usuarios   < json     ([{nombre, correo, contraseña, rol, estado}])
 *   php features/support/fixture.php cliente    < json     ({nombre, correo?, estado?})
 *   php features/support/fixture.php tipos      < json     ([{tipo, requiere, estado}])
 *   php features/support/fixture.php documento  < json     ({codigo, responsable, ...}) escribe el id
 *   php features/support/fixture.php alerta     < json     ({codigo, umbral, ciclo, destinatario?, estado?})
 *   php features/support/fixture.php revision              (revisión diaria con la fecha fija)
 *   php features/support/fixture.php ids                   (JSON: ids de usuarios, clientes, tipos y documentos)
 *   php features/support/fixture.php contar     < json     ({tabla}) escribe el total de filas
 *
 * La base se toma de las variables de entorno (DB_DATABASE). Por seguridad se
 * niega a trabajar sobre la base de desarrollo "backend".
 */

use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\RevisionVencimientosService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

$backend = __DIR__ . '/../../BACKEND';
require $backend . '/vendor/autoload.php';
$app = require $backend . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$base = config('database.connections.' . config('database.default') . '.database');
if (in_array($base, ['backend', '', null], true)) {
    fwrite(STDERR, "Se niega a modificar la base \"{$base}\": use una base de pruebas (BDD_DB).\n");
    exit(2);
}

// Cualquier error debe terminar con código distinto de 0: si no, el paso de
// Cucumber "pasa" aunque los datos no se hayan creado.
set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "
");
    exit(1);
});

$accion = $argv[1] ?? '';
$datos = json_decode(stream_get_contents(STDIN) ?: 'null', true) ?? [];

/** Busca un usuario por correo; falla si no existe. */
function usuarioPorCorreo(string $correo): User
{
    return User::query()->where('email', mb_strtolower($correo))->firstOrFail();
}

/** Busca o crea (activo) un cliente por su nombre o razón social. */
function clientePorNombre(?string $nombre): Cliente
{
    $nombre = $nombre ?: 'Transportes Andes S.R.L.';
    $cliente = Cliente::query()->where('nombre_razon_social', $nombre)->first();
    if (! $cliente) {
        $cliente = (new Cliente())->forceFill([
            'tipo_cliente' => 'JURIDICO',
            'nombre_razon_social' => $nombre,
            'ci_nit' => (string) random_int(1000000000, 9999999999),
            'estado' => 'ACTIVO',
        ]);
        $cliente->save();
    }

    return $cliente;
}

switch ($accion) {
    case 'reiniciar':
        Artisan::call('migrate:fresh', ['--force' => true]);
        // Copias digitales de la ejecución anterior: solo si los escenarios usan
        // su propia carpeta (DOCUMENTOS_RUTA), nunca la de desarrollo.
        $raiz = config('filesystems.disks.documentos.root');
        if (env('DOCUMENTOS_RUTA') && $raiz !== storage_path('app/private/documentos')) {
            File::deleteDirectory($raiz);
        }
        // Sin fecha fija hasta que el escenario la indique.
        if (env('BDD_RELOJ') && is_file(env('BDD_RELOJ'))) {
            unlink(env('BDD_RELOJ'));
        }
        break;

    case 'hoy':
        // Lo leen la API (AppServiceProvider) y las siguientes llamadas a este script.
        File::ensureDirectoryExists(dirname(env('BDD_RELOJ')));
        file_put_contents(env('BDD_RELOJ'), $datos['fecha']);
        break;

    case 'documento':
        // {codigo, responsable, nombre?, tipo?, cliente?, numero_poliza?, vigencia?, vencimiento?, estado?}
        // estado: null = calculado con la fecha fija; "DESACTUALIZADO" = uno distinto
        // del calculado (para comprobar que el sistema lo recalcula); o un estado concreto.
        // Crea también el evento REGISTRO del historial, como el registro real.
        $responsable = usuarioPorCorreo($datos['responsable']);
        $cliente = clientePorNombre($datos['cliente'] ?? null);
        $tipo = TipoDocumento::query()->where('nombre', $datos['tipo'] ?? 'Certificado de seguro')->firstOrFail();
        $vencimiento = isset($datos['vencimiento'])
            ? Carbon::parse($datos['vencimiento'])->startOfDay()
            : now()->addDays(200)->startOfDay();
        $vigencia = isset($datos['vigencia'])
            ? Carbon::parse($datos['vigencia'])->startOfDay()
            : $vencimiento->copy()->subYear();
        $calculado = Documento::calcularEstado($vencimiento, now());
        $estado = match ($datos['estado'] ?? null) {
            null => $calculado,
            'DESACTUALIZADO' => $calculado === Documento::ESTADO_VIGENTE ? Documento::ESTADO_VENCIDO : Documento::ESTADO_VIGENTE,
            default => $datos['estado'],
        };

        $documento = DB::transaction(function () use ($datos, $responsable, $cliente, $tipo, $vigencia, $vencimiento, $estado) {
            $documento = (new Documento())->forceFill([
                'codigo' => $datos['codigo'],
                'nombre' => $datos['nombre'] ?? 'Documento ' . $datos['codigo'],
                'tipo_documento_id' => $tipo->id,
                'cliente_id' => $cliente->id,
                'numero_poliza' => $datos['numero_poliza'] ?? ($tipo->requiere_numero_poliza ? 'POL-' . $datos['codigo'] : null),
                'fecha_vigencia' => $vigencia->toDateString(),
                'fecha_vencimiento' => $vencimiento->toDateString(),
                'estado' => $estado,
                'responsable_id' => $responsable->id,
                'registrado_por_id' => $responsable->id,
            ]);
            $documento->save();

            HistorialDocumento::create([
                'documento_id' => $documento->id,
                'evento' => HistorialDocumento::EVENTO_REGISTRO,
                'estado_anterior' => null,
                'estado_nuevo' => $estado,
                'usuario_id' => $responsable->id,
            ]);

            return $documento;
        });
        echo $documento->id . "\n";
        exit(0);

    case 'alerta':
        // {codigo, umbral, ciclo?, destinatario?, estado?}: alerta ya generada.
        $documento = Documento::query()->where('codigo', $datos['codigo'])->firstOrFail();
        $alerta = (new Alerta())->forceFill([
            'documento_id' => $documento->id,
            'umbral' => (int) $datos['umbral'],
            'fecha_vencimiento_ciclo' => $datos['ciclo'] ?? $documento->fecha_vencimiento->toDateString(),
            'destinatario_id' => isset($datos['destinatario'])
                ? usuarioPorCorreo($datos['destinatario'])->id
                : $documento->responsable_id,
            'estado' => $datos['estado'] ?? Alerta::ESTADO_ACTIVA,
        ]);
        $alerta->save();
        echo $alerta->id . "\n";
        exit(0);

    case 'revision':
        // La misma revisión diaria que programa routes/console.php, con "hoy" fijo.
        echo json_encode(app(RevisionVencimientosService::class)->ejecutar(now())) . "\n";
        exit(0);

    case 'ids':
        echo json_encode([
            'usuarios' => User::query()->pluck('id', 'email'),
            'clientes' => Cliente::query()->pluck('id', 'nombre_razon_social'),
            'tipos' => TipoDocumento::query()->pluck('id', 'nombre'),
            'documentos' => Documento::query()->pluck('id', 'codigo'),
        ], JSON_UNESCAPED_UNICODE) . "\n";
        exit(0);

    case 'contar':
        $tablas = ['documentos', 'renovaciones', 'alertas', 'historial_documentos'];
        if (! in_array($datos['tabla'] ?? '', $tablas, true)) {
            fwrite(STDERR, "Tabla no permitida\n");
            exit(1);
        }
        echo DB::table($datos['tabla'])->count() . "\n";
        exit(0);

    case 'usuarios':
        // Idempotente por correo: los usuarios base pueden crearse más de una vez.
        foreach ($datos as $fila) {
            $correo = mb_strtolower($fila['correo']);
            [$nombres, $apellidos] = array_pad(explode(' ', trim($fila['nombre']), 2), 2, '-');
            $usuario = User::query()->firstOrNew(['email' => $correo]);
            $usuario->forceFill([
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'ci' => $usuario->ci ?? 'BDD' . substr(md5($correo), 0, 8),
                'email' => $correo,
                'password' => $fila['contraseña'],
                'rol' => strtoupper($fila['rol']),
                'estado' => mb_strtoupper($fila['estado'] ?? 'Activo') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
            ])->save();
        }
        break;

    case 'cliente':
        $cliente = clientePorNombre($datos['nombre']);
        $cliente->forceFill([
            'email' => $datos['correo'] ?? $cliente->email,
            'estado' => mb_strtoupper($datos['estado'] ?? 'Activo') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
        ])->save();
        break;

    case 'tipos':
        // [{tipo, requiere, estado}]: crea o ajusta los tipos del catálogo.
        foreach ($datos as $fila) {
            $tipo = TipoDocumento::query()->firstOrNew(['nombre' => $fila['tipo']]);
            $tipo->forceFill([
                'nombre' => $fila['tipo'],
                'requiere_numero_poliza' => (bool) $fila['requiere'],
                'estado' => mb_strtoupper($fila['estado'] ?? 'Activo') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
            ])->save();
        }
        break;

    default:
        fwrite(STDERR, "Acción desconocida: {$accion}\n");
        exit(1);
}

echo "ok\n";
