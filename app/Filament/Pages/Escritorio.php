<?php

namespace App\Filament\Pages;

use App\Models\CursoProgramado;
use App\Models\PeriodoAcademico;
use App\Models\User;
use App\Services\Docentes\ProgresoCursoService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class Escritorio extends Page
{
    protected static string $routePath = '/';

    protected static ?int $navigationSort = -2;

    protected static ?string $title = 'Escritorio';

    protected static ?string $pollingInterval = '60s';

    protected static ?string $navigationLabel = 'Escritorio';

    protected string $view = 'filament.pages.escritorio';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->esAdministrador() || $user->esSecretarioAcademico() || $user->esDocente());
    }

    public function getPeriodoActivo(): ?PeriodoAcademico
    {
        return PeriodoAcademico::query()->where('activo', true)->first();
    }

    public function getUsuario(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $progresoCache = [];

    /**
     * @return array<string, mixed>
     */
    public function progreso(CursoProgramado $curso): array
    {
        $key = $curso->getKey();

        if (! isset($this->progresoCache[$key])) {
            $this->progresoCache[$key] = app(ProgresoCursoService::class)->calcular($curso);
        }

        return $this->progresoCache[$key];
    }
}
