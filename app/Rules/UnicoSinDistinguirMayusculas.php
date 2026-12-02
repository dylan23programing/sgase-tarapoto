<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class UnicoSinDistinguirMayusculas implements ValidationRule
{
    /**
     * @param  array<string, mixed>  $conditions
     */
    public function __construct(
        private readonly string $table,
        private readonly string $column = 'nombre',
        private readonly array $conditions = [],
        private readonly ?Model $ignore = null,
        private readonly string $message = 'El valor ya está registrado.',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $this->table) || ! preg_match('/^[a-zA-Z0-9_]+$/', $this->column)) {
            throw new InvalidArgumentException('Tabla o columna no válida para la regla de unicidad.');
        }

        $value = Str::squish((string) $value);

        $query = DB::table($this->table)
            ->useWritePdo()
            ->whereRaw('lower('.$this->column.') = ?', [Str::lower($value)]);

        foreach ($this->conditions as $conditionColumn => $conditionValue) {
            $query->where($conditionColumn, $conditionValue);
        }

        if ($this->ignore?->exists) {
            $query->where($this->ignore->getKeyName(), '!=', $this->ignore->getKey());
        }

        if ($query->exists()) {
            $fail($this->message);
        }
    }
}
