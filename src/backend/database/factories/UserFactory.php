<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'ci' => (string) fake()->unique()->numberBetween(1000000, 99999999),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => User::ROL_SEG,
            'telefono' => null,
            'remember_token' => Str::random(10),
            'estado' => User::ESTADO_ACTIVO,
        ];
    }

    public function administrador(): static
    {
        return $this->state(fn () => ['rol' => User::ROL_ADM]);
    }

    public function supervisor(): static
    {
        return $this->state(fn () => ['rol' => User::ROL_SUPER]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => User::ESTADO_INACTIVO]);
    }
}
