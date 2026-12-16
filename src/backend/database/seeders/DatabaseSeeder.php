<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Los tipos de documento iniciales se cargan en su migración (R-TIP-05).
     * No se crean usuarios ni datos de prueba (R-GEN-10).
     */
    public function run(): void
    {
        //
    }
}
