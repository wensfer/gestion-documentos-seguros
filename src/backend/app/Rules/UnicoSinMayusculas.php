<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Unicidad sin distinguir mayúsculas (H-11), coherente con los índices
 * uq_users_email_lower y uq_tipos_documento_nombre_lower de database/schema.sql.
 */
class UnicoSinMayusculas implements ValidationRule
{
    public function __construct(
        private string $tabla,
        private string $columna,
        private ?int $exceptoId = null,
        private string $mensaje = 'El valor de :attribute ya está registrado.',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existe = DB::table($this->tabla)
            ->whereRaw("LOWER({$this->columna}) = ?", [mb_strtolower(trim((string) $value))])
            ->when($this->exceptoId, fn ($q) => $q->where('id', '<>', $this->exceptoId))
            ->exists();

        if ($existe) {
            $fail($this->mensaje);
        }
    }
}
