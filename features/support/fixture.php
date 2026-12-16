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
 *   php features/support/fixture.php revision   < json     ({fallan?: [código]}) revisión diaria con la fecha fija
 *   php features/support/fixture.php historial  < json     ({codigo, responsable, vigencia, vencimiento, estado, eventos}) HU-010
 *   php features/support/fixture.php renovacion < json     ({codigo, anteriores, nuevas, usuario, fecha}) HU-011
 *   php features/support/fixture.php vencimiento < json    ({codigo, vencimiento}) cambia la fecha guardada sin historial
 *   php features/support/fixture.php clave      < json     ({correo}) escribe la contraseña tal como está almacenada
 *   php features/support/fixture.php ids                   (JSON: ids de usuarios, clientes, tipos y documentos)
 *   php features/support/fixture.php eventos-seguridad     (JSON: filas de eventos_seguridad) HU-020
 *   php features/support/fixture.php contar     < json    ({tabla}) escribe el total de filas
 *
 * La base se toma de las variables de entorno (DB_DATABASE). Por seguridad se
 * niega a trabajar sobre la base de desarrollo "backend".
 */

use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\Renovacion;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\RevisionVencimientosService;
use Illuminate\Contracts\Console\Kernel;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

$backend = __DIR__ . '/../../src/backend';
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
        // Varios documentos del escenario con el mismo tipo, cliente y vencimiento
        // (p. ej. "4 documentos asignados") chocarían con la unicidad de la base:
        // si el escenario no fijó la vigencia, se adelanta un día hasta que sea única.
        if (! isset($datos['vigencia'])) {
            while (Documento::existeDuplicado($tipo->id, $cliente->id, $vigencia, $vencimiento)) {
                $vigencia->subDay();
            }
        }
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
        // "fallan": documentos con datos inválidos (BDD-007-04). Se simula el error
        // igual que RevisionVencimientosTest: la revisión debe omitirlos y seguir.
        $fallan = Documento::query()->whereIn('codigo', $datos['fallan'] ?? [])->pluck('id')->all();
        $servicio = $fallan === []
            ? app(RevisionVencimientosService::class)
            : new class($fallan) extends RevisionVencimientosService
            {
                public function __construct(private array $fallan) {}

                public function revisarDocumento(Documento $documento, CarbonInterface $hoy): array
                {
                    if (in_array($documento->id, $this->fallan, true)) {
                        throw new RuntimeException('Datos inválidos (escenario BDD)');
                    }

                    return parent::revisarDocumento($documento, $hoy);
                }
            };
        $resumen = $servicio->ejecutar(now());
        $resumen['omitidos'] = Documento::query()->whereKey($resumen['errores'])->pluck('codigo')->all();
        echo json_encode($resumen) . "\n";
        exit(0);

    case 'historial':
        // HU-010: documento con una trayectoria ya ocurrida, con fecha y hora de cada evento.
        // eventos: [{fecha_hora, evento, estado_anterior?, estado_nuevo?, usuario? (correo; null = Sistema),
        //            renovacion?: {vigencia_anterior, vencimiento_anterior, vigencia_nueva, vencimiento_nueva},
        //            responsable_anterior?, responsable_nuevo? (correos)}]
        $responsable = usuarioPorCorreo($datos['responsable']);
        $cliente = clientePorNombre($datos['cliente'] ?? null);
        $tipo = TipoDocumento::query()->where('nombre', $datos['tipo'] ?? 'Certificado de seguro')->firstOrFail();

        $documento = DB::transaction(function () use ($datos, $responsable, $cliente, $tipo) {
            $primero = Carbon::parse($datos['eventos'][0]['fecha_hora']);
            $documento = (new Documento())->forceFill([
                'codigo' => $datos['codigo'],
                'nombre' => 'Documento ' . $datos['codigo'],
                'tipo_documento_id' => $tipo->id,
                'cliente_id' => $cliente->id,
                'fecha_vigencia' => $datos['vigencia'],
                'fecha_vencimiento' => $datos['vencimiento'],
                'estado' => $datos['estado'],
                'responsable_id' => $responsable->id,
                'registrado_por_id' => $responsable->id,
            ]);
            $documento->created_at = $primero;
            $documento->save();

            foreach ($datos['eventos'] as $ev) {
                $momento = Carbon::parse($ev['fecha_hora']);
                $usuarioId = isset($ev['usuario']) ? usuarioPorCorreo($ev['usuario'])->id : null;
                $renovacionId = null;
                if (isset($ev['renovacion'])) {
                    $r = $ev['renovacion'];
                    $renovacion = (new Renovacion())->forceFill([
                        'documento_id' => $documento->id,
                        'fecha_vigencia_anterior' => $r['vigencia_anterior'],
                        'fecha_vencimiento_anterior' => $r['vencimiento_anterior'],
                        'fecha_vigencia_nueva' => $r['vigencia_nueva'],
                        'fecha_vencimiento_nueva' => $r['vencimiento_nueva'],
                        'usuario_id' => $usuarioId,
                        'created_at' => $momento,
                    ]);
                    $renovacion->save();
                    $renovacionId = $renovacion->id;
                }
                $evento = new HistorialDocumento([
                    'documento_id' => $documento->id,
                    'evento' => $ev['evento'],
                    'estado_anterior' => $ev['estado_anterior'] ?? null,
                    'estado_nuevo' => $ev['estado_nuevo'] ?? null,
                    'renovacion_id' => $renovacionId,
                    'responsable_anterior_id' => isset($ev['responsable_anterior']) ? usuarioPorCorreo($ev['responsable_anterior'])->id : null,
                    'responsable_nuevo_id' => isset($ev['responsable_nuevo']) ? usuarioPorCorreo($ev['responsable_nuevo'])->id : null,
                    'usuario_id' => $usuarioId,
                ]);
                $evento->created_at = $momento;
                $evento->save();
            }

            return $documento;
        });
        echo $documento->id . "\n";
        exit(0);

    case 'renovacion':
        // HU-011: renovación ya registrada en una fecha dada. El documento queda con las nuevas fechas.
        $documento = Documento::query()->where('codigo', $datos['codigo'])->firstOrFail();
        $renovacion = (new Renovacion())->forceFill([
            'documento_id' => $documento->id,
            'fecha_vigencia_anterior' => $datos['anteriores'][0],
            'fecha_vencimiento_anterior' => $datos['anteriores'][1],
            'fecha_vigencia_nueva' => $datos['nuevas'][0],
            'fecha_vencimiento_nueva' => $datos['nuevas'][1],
            'usuario_id' => usuarioPorCorreo($datos['usuario'])->id,
            'created_at' => Carbon::parse($datos['fecha'] . ' 10:00:00'),
        ]);
        $renovacion->save();
        echo $renovacion->id . "\n";
        exit(0);

    case 'vencimiento':
        // Estado de partida de un escenario (BDD-015-12): la fecha ya estaba corregida.
        $documento = Documento::query()->where('codigo', $datos['codigo'])->firstOrFail();
        $documento->forceFill(['fecha_vencimiento' => $datos['vencimiento']])->save();
        break;

    case 'clave':
        // BDD-001-07: la contraseña tal como quedó en la base (debe ser un hash).
        echo DB::table('users')->where('email', mb_strtolower($datos['correo']))->value('password') . "\n";
        exit(0);

    case 'ids':
        echo json_encode([
            'usuarios' => User::query()->pluck('id', 'email'),
            'clientes' => Cliente::query()->pluck('id', 'nombre_razon_social'),
            'tipos' => TipoDocumento::query()->pluck('id', 'nombre'),
            'documentos' => Documento::query()->pluck('id', 'codigo'),
        ], JSON_UNESCAPED_UNICODE) . "\n";
        exit(0);

    case 'eventos-seguridad':
        // HU-020: filas completas (todas las columnas), para comprobar también lo que NO deben guardar.
        echo DB::table('eventos_seguridad')
            ->leftJoin('users', 'users.id', '=', 'eventos_seguridad.usuario_id')
            ->orderBy('eventos_seguridad.id')
            ->get(['eventos_seguridad.*', 'users.email as usuario'])
            ->toJson(JSON_UNESCAPED_UNICODE) . "\n";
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
                'ci' => $fila['ci'] ?? $usuario->ci ?? 'BDD' . substr(md5($correo), 0, 8),
                'email' => $correo,
                'password' => $fila['contraseña'],
                'rol' => strtoupper($fila['rol']),
                'estado' => mb_strtoupper($fila['estado'] ?? 'Activo') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
            ])->save();
        }
        break;

    case 'cliente':
        $cliente = clientePorNombre($datos['nombre']);
        if (isset($datos['ci_nit'])) {
            $cliente->ci_nit = $datos['ci_nit'];
        }
        if (isset($datos['tipo'])) {
            $cliente->tipo_cliente = $datos['tipo'];
        }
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
