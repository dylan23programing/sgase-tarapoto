<?php

namespace App\Services\Auth;

use App\Models\LoginAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoginThrottle
{
    public const MAX_INTENTOS = 5;

    public const SEGUNDOS_BLOQUEO = 60;

    public function normalizarUsername(string $username): string
    {
        return Str::lower(trim($username));
    }

    public function estaBloqueado(string $username): bool
    {
        $intento = LoginAttempt::query()->find($this->normalizarUsername($username));

        return $intento?->locked_until?->isFuture() ?? false;
    }

    public function segundosRestantes(string $username): int
    {
        $intento = LoginAttempt::query()->find($this->normalizarUsername($username));

        if (! $intento?->locked_until?->isFuture()) {
            return 0;
        }

        return max(1, (int) now()->diffInSeconds($intento->locked_until, false));
    }

    public function registrarFallo(string $username): void
    {
        $username = $this->normalizarUsername($username);

        DB::transaction(function () use ($username): void {
            LoginAttempt::query()->insertOrIgnore([
                'username' => $username,
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $intento = LoginAttempt::query()
                ->whereKey($username)
                ->lockForUpdate()
                ->firstOrFail();

            if ($intento->locked_until?->isPast()) {
                $intento->attempts = 0;
                $intento->locked_until = null;
            }

            $intento->attempts++;
            $intento->last_attempt_at = now();

            if ($intento->attempts >= self::MAX_INTENTOS) {
                $intento->locked_until = now()->addSeconds(self::SEGUNDOS_BLOQUEO);
            }

            $intento->save();
        });
    }

    public function limpiar(string $username): void
    {
        LoginAttempt::query()
            ->whereKey($this->normalizarUsername($username))
            ->delete();
    }
}
