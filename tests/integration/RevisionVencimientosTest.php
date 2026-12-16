<?php

namespace Tests\Integration;

use App\Models\Alerta;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\User;
use App\Services\RevisionVencimientosService;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\CreaDatosBase;
use Tests\TestCase;

/** HU-006, HU-007, HU-008 · PRD RN-01, RN-04, RN-06 (SOL-04). */
class RevisionVencimientosTest extends TestCase
{
    use CreaDatosBase;
    use RefreshDatabase;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 01:00:00');
        $this->ana = $this->crearUsuario('Ana');
    }

    private function revisar(): array
    {
        return app(RevisionVencimientosService::class)->ejecutar();
    }

    public static function limitesDeEstado(): array
    {
        return [
            '31 días' => ['2027-01-01', Documento::ESTADO_VIGENTE],
            '30 días' => ['2026-12-31', Documento::ESTADO_PROXIMO_A_VENCER],
            '0 días' => ['2026-12-01', Documento::ESTADO_PROXIMO_A_VENCER],
            '-1 día' => ['2026-11-30', Documento::ESTADO_VENCIDO],
        ];
    }

    /** BDD-006-01 */
    #[DataProvider('limitesDeEstado')]
    public function test_calcula_el_estado_en_los_valores_limite(string $vencimiento, string $estado): void
    {
        $this->assertSame($estado, Documento::calcularEstado(Carbon::parse($vencimiento), now()));
    }

    public static function umbralesExactos(): array
    {
        return ['30' => ['2026-12-31', 30], '15' => ['2026-12-16', 15], '7' => ['2026-12-08', 7]];
    }

    /** BDD-007-01 · BDD-008-01 */
    #[DataProvider('umbralesExactos')]
    public function test_genera_la_alerta_del_umbral_exacto_para_el_responsable(string $vencimiento, int $umbral): void
    {
        $documento = $this->crearDocumento('DOC-0300', $this->ana, $vencimiento);

        $this->revisar();

        $alerta = Alerta::where('documento_id', $documento->id)->sole();
        $this->assertSame($umbral, $alerta->umbral);
        $this->assertSame($this->ana->id, $alerta->destinatario_id);
        $this->assertTrue($alerta->estaActiva());
    }

    /** BDD-007-02: sin alerta nueva si el umbral más urgente alcanzado ya tiene alerta */
    public function test_no_genera_alertas_si_el_umbral_mas_urgente_ya_existe(): void
    {
        $lejano = $this->crearDocumento('DOC-0301', $this->ana, '2027-01-01'); // 31 días
        $veinte = $this->crearDocumento('DOC-0302', $this->ana, '2026-12-21'); // 20 días
        $this->crearAlerta($veinte, 30);

        $this->revisar();

        $this->assertSame(0, $lejano->alertas()->count());
        $this->assertSame(1, $veinte->alertas()->count());
    }

    /** BDD-007-05 · BDD-008-03: recupera ALERT-15 omitida, una sola vez */
    public function test_recupera_el_umbral_omitido_de_forma_idempotente(): void
    {
        $documento = $this->crearDocumento('DOC-0305', $this->ana, '2026-12-15'); // 14 días
        $this->crearAlerta($documento, 30);

        $this->revisar();
        $this->revisar();

        $this->assertSame([15, 30], $documento->alertas()->orderBy('umbral')->pluck('umbral')->all());
    }

    /** BDD-007-06: no genera alertas obsoletas */
    public function test_al_recuperar_no_genera_umbrales_menos_urgentes(): void
    {
        $documento = $this->crearDocumento('DOC-0306', $this->ana, '2026-12-13'); // 12 días

        $this->revisar();

        $this->assertSame([15], $documento->alertas()->pluck('umbral')->all());
    }

    /** BDD-007-03 · BDD-007-07 · BDD-006-02 */
    public function test_un_documento_vencido_cambia_de_estado_con_autor_sistema_y_sin_alertas(): void
    {
        $documento = $this->crearDocumento('DOC-0307', $this->ana, '2026-11-30', ['estado' => Documento::ESTADO_PROXIMO_A_VENCER]);

        $this->revisar();

        $this->assertSame(Documento::ESTADO_VENCIDO, $documento->fresh()->estado);
        $this->assertSame(0, $documento->alertas()->count());
        $evento = HistorialDocumento::where('documento_id', $documento->id)->sole();
        $this->assertSame(HistorialDocumento::EVENTO_CAMBIO_ESTADO, $evento->evento);
        $this->assertSame(Documento::ESTADO_PROXIMO_A_VENCER, $evento->estado_anterior);
        $this->assertSame(Documento::ESTADO_VENCIDO, $evento->estado_nuevo);
        $this->assertNull($evento->usuario_id);
    }

    /** BDD-006-03 */
    public function test_sin_cambio_de_estado_no_se_crea_historial(): void
    {
        $this->crearDocumento('DOC-0308', $this->ana, '2027-06-19');

        $resumen = $this->revisar();

        $this->assertSame(0, $resumen['cambios_estado']);
        $this->assertSame(0, HistorialDocumento::count());
    }

    /** BDD-008-04: la renovación abre un ciclo nuevo y conserva las alertas del anterior */
    public function test_una_renovacion_permite_alertas_del_nuevo_ciclo(): void
    {
        $documento = $this->crearDocumento('DOC-0403', $this->ana, '2026-12-31');
        $this->revisar(); // ALERT-30 del ciclo 2026-12-31
        $documento->forceFill(['fecha_vigencia' => '2026-12-31', 'fecha_vencimiento' => '2027-12-31'])->save();

        Carbon::setTestNow('2027-12-01 01:00:00');
        $this->revisar();

        $ciclos = $documento->alertas()->where('umbral', 30)->get()
            ->map(fn (Alerta $a) => $a->fecha_vencimiento_ciclo->format('Y-m-d'))->sort()->values()->all();
        $this->assertSame(['2026-12-31', '2027-12-31'], $ciclos);
    }

    /** BDD-007-04 */
    public function test_un_documento_con_error_se_omite_sin_detener_la_revision(): void
    {
        $falla = $this->crearDocumento('DOC-0303', $this->ana, '2026-12-31');
        $sano = $this->crearDocumento('DOC-0304', $this->ana, '2026-12-31');

        $servicio = new class($falla->id) extends RevisionVencimientosService
        {
            public function __construct(private int $idQueFalla) {}

            public function revisarDocumento(Documento $documento, CarbonInterface $hoy): array
            {
                if ($documento->id === $this->idQueFalla) {
                    throw new RuntimeException('datos inválidos');
                }

                return parent::revisarDocumento($documento, $hoy);
            }
        };

        $resumen = $servicio->ejecutar();

        $this->assertSame([$falla->id], $resumen['errores']);
        $this->assertSame(0, $falla->alertas()->count());
        $this->assertSame(1, $sano->alertas()->count());
    }

    public function test_el_comando_acepta_una_fecha_de_referencia(): void
    {
        $documento = $this->crearDocumento('DOC-0309', $this->ana, '2026-12-31');

        $this->artisan('documentos:revisar-vencimientos', ['--fecha' => '2026-12-16'])
            ->expectsOutputToContain('alertas generadas: 1')
            ->assertSuccessful();

        $this->assertSame([15], $documento->alertas()->pluck('umbral')->all());
    }
}
