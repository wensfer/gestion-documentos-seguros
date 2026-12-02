<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Digitalización de documentos (RF-17, HU-017, SOL-16): copias digitales
 * (PDF, JPG, PNG) que respaldan cada documento. Se conservan siempre: no se
 * eliminan ni se reemplazan. El archivo vive en el disco privado de Laravel;
 * aquí se guardan sus metadatos y el hash para verificar la integridad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_documento', function (Blueprint $table) {
            $table->comment('Copias digitales de los documentos (RF-17). Inmutables: no se eliminan ni modifican.');
            $table->id();
            $table->foreignId('documento_id')->constrained('documentos')->restrictOnDelete();
            $table->string('nombre_original', 255)->comment('Nombre del archivo tal como lo subió el usuario.');
            $table->string('ruta', 500)->unique('uq_archivos_documento_ruta')->comment('Ruta en el disco privado (no pública).');
            $table->string('tipo_mime', 100)->comment('application/pdf, image/jpeg o image/png.');
            $table->unsignedBigInteger('tamano_bytes')->comment('Tamaño en bytes; máximo 10 MB.');
            $table->char('hash_sha256', 64)->comment('Huella SHA-256 del contenido: integridad del respaldo y control de duplicados.');
            $table->string('descripcion', 255)->nullable()->comment('Descripción opcional (p. ej. "Póliza firmada").');
            $table->timestamp('created_at')->useCurrent()->comment('Fecha de digitalización.');
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete()->comment('Usuario que subió el archivo.');

            $table->unique(['documento_id', 'hash_sha256'], 'uq_archivos_documento_documento_hash');
            $table->index('usuario_id', 'idx_archivos_documento_usuario_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE archivos_documento ADD CONSTRAINT ck_archivos_documento_tipo_mime CHECK (tipo_mime IN ('application/pdf', 'image/jpeg', 'image/png'))");
            DB::statement('ALTER TABLE archivos_documento ADD CONSTRAINT ck_archivos_documento_tamano CHECK (tamano_bytes > 0 AND tamano_bytes <= 10485760)');

            // Nuevo evento DIGITALIZACION en el historial (RF-10, RF-17).
            DB::statement('ALTER TABLE historial_documentos DROP CONSTRAINT ck_historial_documentos_evento');
            DB::statement("ALTER TABLE historial_documentos ADD CONSTRAINT ck_historial_documentos_evento CHECK (evento IN ('REGISTRO', 'CAMBIO_ESTADO', 'RENOVACION', 'REASIGNACION', 'MODIFICACION', 'DIGITALIZACION'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE historial_documentos DROP CONSTRAINT ck_historial_documentos_evento');
            DB::statement("ALTER TABLE historial_documentos ADD CONSTRAINT ck_historial_documentos_evento CHECK (evento IN ('REGISTRO', 'CAMBIO_ESTADO', 'RENOVACION', 'REASIGNACION', 'MODIFICACION'))");
        }
        Schema::dropIfExists('archivos_documento');
    }
};
