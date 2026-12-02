<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * historial_documentos: FR-010, PRD 6.4.7. Inmutable: sin updated_at (R-HIS-03).
     */
    public function up(): void
    {
        Schema::create('historial_documentos', function (Blueprint $table) {
            $table->comment('Historial inmutable de eventos del documento (FR-010, RN-10).');

            $table->id();
            $table->foreignId('documento_id')
                ->constrained('documentos', 'id', 'fk_historial_documentos_documento_id')
                ->restrictOnDelete();
            $table->string('evento', 15);
            $table->string('estado_anterior', 16)->nullable();
            $table->string('estado_nuevo', 16)->nullable();
            $table->foreignId('renovacion_id')->nullable()
                ->constrained('renovaciones', 'id', 'fk_historial_documentos_renovacion_id')
                ->restrictOnDelete();
            $table->foreignId('responsable_anterior_id')->nullable()
                ->constrained('users', 'id', 'fk_historial_documentos_responsable_anterior_id')
                ->restrictOnDelete();
            $table->foreignId('responsable_nuevo_id')->nullable()
                ->constrained('users', 'id', 'fk_historial_documentos_responsable_nuevo_id')
                ->restrictOnDelete();
            $table->jsonb('detalle')->nullable()
                ->comment('Campos modificados (valor anterior y nuevo) en eventos MODIFICACION (HU-015 RN-04).');
            $table->timestamp('created_at')->useCurrent();
            $table->foreignId('usuario_id')->nullable()
                ->constrained('users', 'id', 'fk_historial_documentos_usuario_id')
                ->restrictOnDelete()
                ->comment('NULL solo para CAMBIO_ESTADO producido por la revisión diaria ("Sistema").');

            $table->index(['documento_id', 'created_at'], 'idx_historial_documentos_documento_id_created_at');
            $table->index('renovacion_id', 'idx_historial_documentos_renovacion_id');
            $table->index('responsable_anterior_id', 'idx_historial_documentos_responsable_anterior_id');
            $table->index('responsable_nuevo_id', 'idx_historial_documentos_responsable_nuevo_id');
            $table->index('usuario_id', 'idx_historial_documentos_usuario_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            $estados = "('VIGENTE', 'PROXIMO_A_VENCER', 'VENCIDO')";
            foreach ([
                'ck_historial_documentos_evento' => "evento IN ('REGISTRO', 'CAMBIO_ESTADO', 'RENOVACION', 'REASIGNACION', 'MODIFICACION')",
                'ck_historial_documentos_estado_anterior' => "estado_anterior IS NULL OR estado_anterior IN $estados",
                'ck_historial_documentos_estado_nuevo' => "estado_nuevo IS NULL OR estado_nuevo IN $estados",
                'ck_historial_documentos_registro' => "evento <> 'REGISTRO' OR (estado_anterior IS NULL AND estado_nuevo IS NOT NULL)",
                'ck_historial_documentos_cambio_estado' => "evento <> 'CAMBIO_ESTADO' OR (estado_nuevo IS NOT NULL AND estado_anterior IS DISTINCT FROM estado_nuevo)",
                'ck_historial_documentos_renovacion' => "evento <> 'RENOVACION' OR renovacion_id IS NOT NULL",
                'ck_historial_documentos_reasignacion' => "evento <> 'REASIGNACION' OR (responsable_anterior_id IS NOT NULL AND responsable_nuevo_id IS NOT NULL AND responsable_anterior_id <> responsable_nuevo_id)",
                'ck_historial_documentos_usuario' => "evento = 'CAMBIO_ESTADO' OR usuario_id IS NOT NULL",
            ] as $nombre => $condicion) {
                DB::statement("ALTER TABLE historial_documentos ADD CONSTRAINT $nombre CHECK ($condicion)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_documentos');
    }
};
