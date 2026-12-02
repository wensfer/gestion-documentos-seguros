<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * renovaciones: FR-009, PRD 6.4.5. Inmutable: sin updated_at (R-GEN-08, R-REN-01).
     */
    public function up(): void
    {
        Schema::create('renovaciones', function (Blueprint $table) {
            $table->comment('Registro inmutable de renovaciones: conserva las fechas anteriores y las nuevas (RN-10).');

            $table->id();
            $table->foreignId('documento_id')
                ->constrained('documentos', 'id', 'fk_renovaciones_documento_id')
                ->restrictOnDelete();
            $table->date('fecha_vigencia_anterior');
            $table->date('fecha_vencimiento_anterior');
            $table->date('fecha_vigencia_nueva');
            $table->date('fecha_vencimiento_nueva');
            $table->text('observaciones')->nullable();
            $table->timestamp('created_at')->useCurrent()->comment('Fecha de la renovación.');
            $table->foreignId('usuario_id')
                ->constrained('users', 'id', 'fk_renovaciones_usuario_id')
                ->restrictOnDelete()
                ->comment('Usuario (SEG responsable o ADM) que realizó la renovación.');

            $table->index('documento_id', 'idx_renovaciones_documento_id');
            $table->index('usuario_id', 'idx_renovaciones_usuario_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE renovaciones ADD CONSTRAINT ck_renovaciones_fechas_nuevas CHECK (fecha_vencimiento_nueva > fecha_vigencia_nueva)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('renovaciones');
    }
};
