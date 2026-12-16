<?php

namespace Tests\Unit;

use App\Models\Alerta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Umbrales de alerta 30/15/7 (PRD RF-07, RN-04; HU-007, HU-008). */
class UmbralAlertaTest extends TestCase
{
    public static function casos(): array
    {
        return [
            'faltan 31 días: sin alerta' => [31, null],
            'faltan 30 días: umbral 30' => [30, 30],
            'faltan 16 días: umbral 30' => [16, 30],
            'faltan 15 días: umbral 15' => [15, 15],
            'faltan 8 días: umbral 15' => [8, 15],
            'faltan 7 días: umbral 7' => [7, 7],
            'vence hoy: umbral 7' => [0, 7],
            'ya venció: sin alerta' => [-1, null],
        ];
    }

    #[DataProvider('casos')]
    public function test_elige_el_umbral_mas_urgente_alcanzado(int $dias, ?int $esperado): void
    {
        $this->assertSame($esperado, Alerta::umbralMasUrgente($dias));
    }

    public function test_los_umbrales_son_30_15_y_7(): void
    {
        $this->assertSame([30, 15, 7], Alerta::UMBRALES);
    }
}
