<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\UnicoSinMayusculas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Alta (HU-001) y edición (HU-016) de usuarios. Al editar, la contraseña es
 * opcional: si se envía, el Administrador la restablece (SOL-05).
 */
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El rol se controla con el middleware rol:ADM.
    }

    /** Política de contraseñas (SOL-05, H-10): mínimo 8, con letras y números. */
    public static function reglaContrasena(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usuario = $this->route('usuario');
        $id = $usuario instanceof User ? $usuario->id : null;
        $creando = $id === null;

        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'ci' => ['required', 'string', 'max:20', Rule::unique('users', 'ci')->ignore($id)],
            'email' => ['required', 'email', 'max:255', new UnicoSinMayusculas('users', 'email', $id)],
            'password' => [$creando ? 'required' : 'nullable', 'string', self::reglaContrasena()],
            'rol' => ['required', Rule::in(User::ROLES)],
            'telefono' => ['nullable', 'string', 'max:20'],
        ];
    }
}
