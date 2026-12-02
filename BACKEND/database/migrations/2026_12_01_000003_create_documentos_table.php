<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * documentos: FR-003, FR-004, FR-006, FR-013, FR-015, PRD 6.4.4.
     * Todas las FK: ON DELETE RESTRICT (R-GEN-03, R-REL-01).
     */
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->comment('Documentos de seguros con fechas de vigencia y vencimiento, cliente, tipo y responsable.');

            $table->id();
            $table->string('codigo', 50)->unique('uq_documentos_codigo');
            $table->string('nombre', 200);
            $table->foreignId('tipo_documento_id')
                ->constrained('tipos_documento', 'id', 'fk_documentos_tipo_documento_id')
                ->restrictOnDelete();
            $table->foreignId('cliente_id')
                ->constrained('clientes', 'id', 'fk_documentos_cliente_id')
                ->restrictOnDelete();
            $table->string('numero_poliza', 50)->nullable()
                ->comment('Obligatorio cuando tipos_documento.requiere_numero_poliza = TRUE (HU-003 RN-02). Validado en Laravel.');
            $table->date('fecha_vigencia');
            $table->date('fecha_vencimiento');
            $table->text('observaciones')->nullable();
            $table->timestamps();
            // Sin DEFAULT: Laravel calcula el estado antes de insertar (R-DOC-02).
            $table->string('estado', 16)
                ->comment('Calculado: VIGENTE (> 30 días), PROXIMO_A_VENCER (0..30), VENCIDO (< 0). No editable (RN-01, RN-02).');
            $table->foreignId('responsable_id')
                ->constrained('users', 'id', 'fk_documentos_responsable_id')
                ->restrictOnDelete()
                ->comment('Usuario SEG ACTIVO responsable; recibe las alertas. Solo el ADM reasigna (RN-07, RN-11).');
            $table->foreignId('registrado_por_id')
                ->constrained('users', 'id', 'fk_documentos_registrado_por_id')
                ->restrictOnDelete()
                ->comment('Usuario (ADM o SEG) que registró el documento. No se modifica (HU-015 RN-02).');

            $table->unique(
                ['tipo_documento_id', 'cliente_id', 'fecha_vigencia', 'fecha_vencimiento'],
                'uq_documentos_tipo_cliente_fechas'
            );
            $table->index('fecha_vencimiento', 'idx_documentos_fecha_vencimiento');
            $table->index('estado', 'idx_documentos_estado');
            $table->index('responsable_id', 'idx_documentos_responsable_id');
            $table->index('cliente_id', 'idx_documentos_cliente_id');
            $table->index('registrado_por_id', 'idx_documentos_registrado_por_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE documentos ADD CONSTRAINT ck_documentos_fechas CHECK (fecha_vencimiento > fecha_vigencia)');
            DB::statement("ALTER TABLE documentos ADD CONSTRAINT ck_documentos_estado CHECK (estado IN ('VIGENTE', 'PROXIMO_A_VENCER', 'VENCIDO'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};
