<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * alertas: PRD v0.6 (docs/agentes/04 solucion.md SOL-02, SOL-03, SOL-04).
     *
     * - estado ACTIVA / INVALIDADA: una corrección efectiva de la fecha de
     *   vencimiento invalida las alertas pendientes, que se conservan como
     *   histórico (RN-04, RN-12).
     * - updated_at: la tabla deja de ser inmutable; solo cambian estado
     *   (invalidación) y destinatario_id (transferencia de pendientes al
     *   reasignar, RN-05).
     * - La unicidad por documento, umbral y ciclo pasa a un índice único
     *   parcial WHERE estado = 'ACTIVA': las invalidadas no bloquean la
     *   regeneración y la revisión diaria sigue siendo idempotente (RN-06).
     *
     * Se crea como migración nueva porque 2026_12_01_000005 ya se ejecutó.
     */
    public function up(): void
    {
        Schema::table('alertas', function (Blueprint $table) {
            $table->timestamp('updated_at')->nullable()
                ->comment('Última transferencia de destinatario o invalidación.');
            $table->string('estado', 10)->default('ACTIVA')
                ->comment('ACTIVA o INVALIDADA (corrección efectiva del vencimiento, RN-04, SOL-03). Nunca vuelve a ACTIVA.');

            $table->dropUnique('uq_alertas_documento_umbral_ciclo');
            $table->index(['documento_id', 'fecha_vencimiento_ciclo'], 'idx_alertas_documento_id_ciclo');
        });

        // PostgreSQL y SQLite (pruebas) admiten índices parciales.
        DB::statement(
            'CREATE UNIQUE INDEX uq_alertas_documento_umbral_ciclo '
            ."ON alertas (documento_id, umbral, fecha_vencimiento_ciclo) WHERE estado = 'ACTIVA'"
        );

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE alertas ADD CONSTRAINT ck_alertas_estado CHECK (estado IN ('ACTIVA', 'INVALIDADA'))");
            DB::statement("COMMENT ON TABLE alertas IS 'Alertas de vencimiento a 30, 15 y 7 días. No son estados (RN-03). Una ACTIVA por documento, umbral y ciclo (RN-04). No se eliminan.'");
            DB::statement("COMMENT ON COLUMN alertas.destinatario_id IS 'Responsable del documento. Si la alerta está pendiente (ACTIVA del ciclo actual) pasa al nuevo responsable al reasignar; las de ciclos anteriores lo conservan (RN-05, SOL-02).'");
        }
    }

    /**
     * Restaura la UNIQUE completa. Falla si existen alertas INVALIDADAS que
     * repiten documento, umbral y ciclo con una ACTIVA: en ese caso hay que
     * resolver esos registros antes de revertir.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE alertas DROP CONSTRAINT IF EXISTS ck_alertas_estado');
            DB::statement("COMMENT ON COLUMN alertas.destinatario_id IS 'Responsable al generar la alerta; no cambia con una reasignación posterior (HU-013).'");
        }

        DB::statement('DROP INDEX IF EXISTS uq_alertas_documento_umbral_ciclo');

        Schema::table('alertas', function (Blueprint $table) {
            $table->dropIndex('idx_alertas_documento_id_ciclo');
            $table->unique(['documento_id', 'umbral', 'fecha_vencimiento_ciclo'], 'uq_alertas_documento_umbral_ciclo');
            $table->dropColumn(['updated_at', 'estado']);
        });
    }
};
