<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * alertas: FR-007, FR-008, PRD 6.4.6. Inmutable: sin updated_at (R-ALE-04).
     * Una alerta por documento, umbral y ciclo (RN-04): la revisión diaria
     * debe usar insertOrIgnore / ON CONFLICT DO NOTHING.
     */
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->comment('Alertas de vencimiento a 30, 15 y 7 días. No son estados (RN-03). Una por documento, umbral y ciclo (RN-04).');

            $table->id();
            $table->foreignId('documento_id')
                ->constrained('documentos', 'id', 'fk_alertas_documento_id')
                ->restrictOnDelete();
            $table->smallInteger('umbral');
            $table->date('fecha_vencimiento_ciclo')
                ->comment('Fecha de vencimiento del ciclo alertado. Una renovación cambia el ciclo.');
            $table->timestamp('created_at')->useCurrent()->comment('Fecha de generación de la alerta.');
            $table->foreignId('destinatario_id')
                ->constrained('users', 'id', 'fk_alertas_destinatario_id')
                ->restrictOnDelete()
                ->comment('Responsable al generar la alerta; no cambia con una reasignación posterior (HU-013).');

            $table->unique(['documento_id', 'umbral', 'fecha_vencimiento_ciclo'], 'uq_alertas_documento_umbral_ciclo');
            $table->index(['destinatario_id', 'created_at'], 'idx_alertas_destinatario_id_created_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE alertas ADD CONSTRAINT ck_alertas_umbral CHECK (umbral IN (30, 15, 7))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
