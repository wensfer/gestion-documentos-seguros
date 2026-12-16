<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RNF-03 (PRD 7.3): el monitor de disponibilidad consulta GET /up cada minuto.
 * /up debe fallar también cuando la base de datos no responde.
 */
class SaludTest extends TestCase
{
    public function test_up_responde_200_con_la_base_disponible(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_up_responde_500_si_la_base_no_responde(): void
    {
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => 1, // puerto cerrado: la conexión falla
            'database.connections.pgsql.connect_timeout' => 1,
        ]);
        DB::purge('pgsql');

        $this->get('/up')->assertStatus(500);
    }
}
