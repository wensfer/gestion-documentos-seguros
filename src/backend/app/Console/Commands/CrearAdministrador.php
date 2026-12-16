<?php

namespace App\Console\Commands;

use App\Http\Requests\UsuarioRequest;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crea el primer Administrador del sistema. Sin él nadie puede iniciar sesión,
 * porque el alta de usuarios es exclusiva del ADM (HU-001) y el seeder no crea
 * usuarios (R-GEN-10).
 */
class CrearAdministrador extends Command
{
    protected $signature = 'sistema:crear-administrador';

    protected $description = 'Crea un usuario Administrador (ADM) activo';

    public function handle(): int
    {
        $datos = [
            'nombres' => $this->ask('Nombres'),
            'apellidos' => $this->ask('Apellidos'),
            'ci' => $this->ask('Cédula de identidad'),
            'email' => mb_strtolower(trim((string) $this->ask('Correo electrónico'))),
            'password' => $this->secret('Contraseña (mín. 8 caracteres, letras y números)'),
        ];

        $validador = Validator::make($datos, [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'ci' => ['required', 'string', 'max:20', 'unique:users,ci'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', UsuarioRequest::reglaContrasena()],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $usuario = User::create($datos + ['rol' => User::ROL_ADM]);
        $this->info("Administrador creado: {$usuario->email}");

        return self::SUCCESS;
    }
}
