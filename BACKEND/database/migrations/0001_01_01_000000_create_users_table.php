<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * users: tabla de Laravel ampliada (reglas D-02, R-USR-01, R-USR-02).
     * Se reemplaza "name" por nombres y apellidos y se omite email_verified_at.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->comment('Usuarios del sistema (ADM, SEG, SUPER). Los clientes no son usuarios (RN-08).');

            $table->id();
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('ci', 20)->unique('uq_users_ci');
            $table->string('email', 255);
            $table->string('password', 255)
                ->comment('Hash de la contraseña (cast hashed). Nunca texto plano (NFR-004).');
            $table->string('rol', 5);
            $table->string('telefono', 20)->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->string('estado', 8)->default('ACTIVO')
                ->comment('ACTIVO/INACTIVO. Un usuario INACTIVO no inicia sesión ni puede ser responsable (RN-11).');

            $table->index(['rol', 'estado'], 'idx_users_rol_estado');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT ck_users_rol CHECK (rol IN ('ADM', 'SEG', 'SUPER'))");
            DB::statement("ALTER TABLE users ADD CONSTRAINT ck_users_estado CHECK (estado IN ('ACTIVO', 'INACTIVO'))");
            DB::statement('CREATE UNIQUE INDEX uq_users_email_lower ON users (LOWER(email))');
        } else {
            Schema::table('users', fn (Blueprint $table) => $table->unique('email', 'uq_users_email'));
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
