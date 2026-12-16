<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * eventos_seguridad: RNF-09, HU-020 RN-01 y RN-02. Solo se inserta: sin updated_at.
     * No hay columna para el cuerpo de la petición, la contraseña ni el token.
     */
    public function up(): void
    {
        Schema::create('eventos_seguridad', function (Blueprint $table) {
            $table->comment('Registro de eventos de seguridad, solo inserción (RNF-09, HU-020).');

            $table->id();
            $table->string('tipo', 20);
            $table->foreignId('usuario_id')->nullable()
                ->comment('NULL si el correo intentado no corresponde a ningún usuario.')
                ->constrained('users', 'id', 'fk_eventos_seguridad_usuario_id')
                ->restrictOnDelete();
            $table->string('correo')->nullable()
                ->comment('Correo intentado en el inicio de sesión, en minúsculas.');
            $table->string('ip', 45)->nullable();
            $table->string('metodo', 10);
            $table->string('ruta')->comment('Ruta sin parámetros de consulta.');
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at', 'idx_eventos_seguridad_created_at');
            $table->index(['tipo', 'created_at'], 'idx_eventos_seguridad_tipo_created_at');
            $table->index('usuario_id', 'idx_eventos_seguridad_usuario_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE eventos_seguridad ADD CONSTRAINT ck_eventos_seguridad_tipo CHECK (tipo IN ('LOGIN_EXITOSO', 'LOGIN_FALLIDO', 'LOGIN_BLOQUEADO', 'ACCESO_DENEGADO'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_seguridad');
    }
};
