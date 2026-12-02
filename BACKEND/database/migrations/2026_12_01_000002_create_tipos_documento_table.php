<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * tipos_documento: catálogo administrable por el ADM (FR-014, PRD 6.4.3).
     * Incluye los 4 tipos iniciales exigidos por HU-014 RN-01 (R-TIP-05).
     */
    public function up(): void
    {
        Schema::create('tipos_documento', function (Blueprint $table) {
            $table->comment('Catálogo de tipos de documento (FR-014). Un tipo INACTIVO no aparece para nuevos registros.');

            $table->id();
            $table->string('nombre', 100);
            $table->boolean('requiere_numero_poliza')->default(false)
                ->comment('Si es TRUE, documentos.numero_poliza es obligatorio (validado en Laravel).');
            $table->timestamps();
            $table->string('estado', 8)->default('ACTIVO');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE tipos_documento ADD CONSTRAINT ck_tipos_documento_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))");
            DB::statement('CREATE UNIQUE INDEX uq_tipos_documento_nombre_lower ON tipos_documento (LOWER(nombre))');
        } else {
            Schema::table('tipos_documento', fn (Blueprint $table) => $table->unique('nombre', 'uq_tipos_documento_nombre'));
        }

        // Datos de catálogo exigidos por requisito (PRD 6.4.3, HU-014 RN-01).
        // Solo "Póliza" requiere número de póliza (confirmado por el estudiante, 2026-12-01).
        $ahora = now();
        DB::table('tipos_documento')->insert([
            ['nombre' => 'Póliza',                    'requiere_numero_poliza' => true,  'created_at' => $ahora, 'updated_at' => $ahora, 'estado' => 'ACTIVO'],
            ['nombre' => 'Certificado de seguro',     'requiere_numero_poliza' => false, 'created_at' => $ahora, 'updated_at' => $ahora, 'estado' => 'ACTIVO'],
            ['nombre' => 'Documento del cliente',     'requiere_numero_poliza' => false, 'created_at' => $ahora, 'updated_at' => $ahora, 'estado' => 'ACTIVO'],
            ['nombre' => 'Documento para renovación', 'requiere_numero_poliza' => false, 'created_at' => $ahora, 'updated_at' => $ahora, 'estado' => 'ACTIVO'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_documento');
    }
};
