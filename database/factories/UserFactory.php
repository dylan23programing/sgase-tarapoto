<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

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
            'dni' => fake()->unique()->numerify('########'),
            'apellido_paterno' => fake()->lastName(),
            'apellido_materno' => fake()->lastName(),
            'nombres' => fake()->firstName(),
            'username' => 'usuario'.fake()->unique()->numerify('######'),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
            'session_version' => 1,
            'remember_token' => Str::random(10),
        ];
    }

    public function administrador(): static
    {
        return $this->conRol(Rol::AdministradorDelSistema);
    }

    public function secretarioAcademico(): static
    {
        return $this->conRol(Rol::SecretarioAcademico);
    }

    public function docente(): static
    {
        return $this->conRol(Rol::Docente);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function debeCambiarPassword(): static
    {
        return $this->state(fn (array $attributes): array => [
            'must_change_password' => true,
        ]);
    }

    private function conRol(Rol $rol): static
    {
        return $this->afterCreating(function (User $user) use ($rol): void {
            Role::findOrCreate($rol->value, 'web');

            $user->syncRoles([$rol->value]);
        });
    }
}
