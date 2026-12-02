<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * clientes: personas naturales o jurídicas dueñas de los documentos
     * (FR-002, FR-016, PRD 6.4.2). Sin credenciales ni acceso (RN-08).
     */
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->comment('Clientes naturales o jurídicos. Sin acceso al sistema (RN-08). Se desactivan, no se eliminan.');

            $table->id();
            $table->string('tipo_cliente', 8);
            $table->string('nombre_razon_social', 200);
            $table->string('ci_nit', 20)->unique('uq_clientes_ci_nit')
                ->comment('CI si tipo_cliente = NATURAL; NIT si tipo_cliente = JURIDICO. Único (RN-09).');
            $table->string('email', 255)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->timestamps();
            $table->string('estado', 8)->default('ACTIVO')
                ->comment('Un cliente INACTIVO no se ofrece para nuevos documentos (HU-016 RN-04).');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE clientes ADD CONSTRAINT ck_clientes_tipo_cliente CHECK (tipo_cliente IN ('NATURAL', 'JURIDICO'))");
            DB::statement("ALTER TABLE clientes ADD CONSTRAINT ck_clientes_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
