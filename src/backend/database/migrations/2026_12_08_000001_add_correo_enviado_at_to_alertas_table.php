<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * alertas.correo_enviado_at: aviso por correo de la alerta (RF-18, HU-018, SOL-17).
     *
     * NULL = el correo aún no se envió. La revisión diaria envía el aviso de las
     * alertas pendientes con NULL y guarda la fecha y hora del envío: así cada
     * alerta se avisa una sola vez y, si el servidor de correo falla, se
     * reintenta en la siguiente revisión.
     */
    public function up(): void
    {
        Schema::table('alertas', function (Blueprint $table) {
            $table->timestamp('correo_enviado_at')->nullable()
                ->comment('Fecha y hora del aviso por correo al destinatario (RF-18). NULL = pendiente de envío.');
        });
    }

    public function down(): void
    {
        Schema::table('alertas', function (Blueprint $table) {
            $table->dropColumn('correo_enviado_at');
        });
    }
};
