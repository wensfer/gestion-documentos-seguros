<?php

namespace Tests\Unit;

use App\Models\Documento;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lógica pura del estado del documento (PRD RN-01, RF-06; HU-006).
 * Sin base de datos: solo fechas.
 */
class EstadoDocumentoTest extends TestCase
{
    public static function casosDeEstado(): array
    {
        return [
            'vence en 31 días: vigente' => [31, Documento::ESTADO_VIGENTE],
            'vence en 30 días: próximo a vencer (límite)' => [30, Documento::ESTADO_PROXIMO_A_VENCER],
            'vence en 15 días: próximo a vencer' => [15, Documento::ESTADO_PROXIMO_A_VENCER],
            'vence hoy: próximo a vencer (límite)' => [0, Documento::ESTADO_PROXIMO_A_VENCER],
            'venció ayer: vencido' => [-1, Documento::ESTADO_VENCIDO],
            'venció hace un año: vencido' => [-365, Documento::ESTADO_VENCIDO],
        ];
    }

    #[DataProvider('casosDeEstado')]
    public function test_calcula_el_estado_segun_los_dias_restantes(int $dias, string $esperado): void
    {
        $hoy = Carbon::parse('2026-12-01');

        $this->assertSame($esperado, Documento::calcularEstado($hoy->copy()->addDays($dias), $hoy));
    }

    public function test_los_dias_restantes_ignoran_la_hora_del_dia(): void
    {
        $hoy = Carbon::parse('2026-12-01 23:59:59');
        $vencimiento = Carbon::parse('2026-12-02 00:00:01');

        $this->assertSame(1, Documento::diasRestantes($vencimiento, $hoy));
    }

    public function test_los_dias_restantes_son_negativos_si_ya_vencio(): void
    {
        $this->assertSame(-10, Documento::diasRestantes(Carbon::parse('2026-11-21'), Carbon::parse('2026-12-01')));
    }

    public function test_calcular_no_modifica_las_fechas_recibidas(): void
    {
        $hoy = Carbon::parse('2026-12-01 10:30:00');
        $vencimiento = Carbon::parse('2026-12-20 08:00:00');

        Documento::calcularEstado($vencimiento, $hoy);

        $this->assertSame('2026-12-01 10:30:00', $hoy->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-20 08:00:00', $vencimiento->format('Y-m-d H:i:s'));
    }
}
