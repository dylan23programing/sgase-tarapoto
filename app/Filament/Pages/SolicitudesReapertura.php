<?php

namespace App\Filament\Pages;

use App\Models\SolicitudReapertura;
use App\Services\Academico\ReaperturaCursoService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SolicitudesReapertura extends Page implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

    public static function canAccess(): bool
    {
        return auth()->user()?->esAdministrador() ?? false;
    }

    protected static ?string $title = 'Solicitudes de reapertura';

    protected static ?string $navigationLabel = 'Reaperturas';

    protected static string|\UnitEnum|null $navigationGroup = 'Administración';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    public static function getNavigationBadge(): ?string
    {
        $pendientes = SolicitudReapertura::query()->where('estado', 'pendiente')->count();

        return $pendientes > 0 ? (string) $pendientes : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(SolicitudReapertura::query()->with([
                'cursoProgramado.curso',
                'cursoProgramado.seccion.plan.programa',
                'cursoProgramado.seccion.periodo',
                'solicitadoPor',
                'resueltoPor',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('cursoProgramado.curso.nombre')
                    ->label('Curso')
                    ->icon('heroicon-o-book-open')
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('cursoProgramado.seccion.denominacion')
                    ->label('Sección')
                    ->icon('heroicon-o-tag')
                    ->formatStateUsing(fn ($state): string => $state?->value ?? '—'),
                Tables\Columns\TextColumn::make('cursoProgramado.seccion.periodo.identificador')
                    ->label('Periodo')
                    ->icon('heroicon-o-calendar-days')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('cursoProgramado.seccion.plan.programa.nombre')
                    ->label('Programa')
                    ->icon('heroicon-o-building-library')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('solicitadoPor.nombre_completo')
                    ->label('Solicitado por')
                    ->getStateUsing(fn (SolicitudReapertura $record): string => $record->solicitadoPor?->nombreCompleto() ?? '—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('solicitadoPor', fn (Builder $q): Builder => $q
                        ->where('nombres', 'ilike', "%{$search}%")
                        ->orWhere('apellido_paterno', 'ilike', "%{$search}%")
                        ->orWhere('apellido_materno', 'ilike', "%{$search}%"))),
                Tables\Columns\TextColumn::make('solicitado_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pendiente' => 'Pendiente',
                        'aprobada' => 'Aprobada',
                        'rechazada' => 'Rechazada',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente' => 'warning',
                        'aprobada' => 'success',
                        'rechazada' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('resolucion')
                    ->label('Resolución')
                    ->getStateUsing(fn (SolicitudReapertura $record): string => $record->resueltoPor
                        ? $record->resueltoPor->nombreCompleto().' · '.$record->resuelto_at?->format('d/m/Y H:i')
                        : '—')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'aprobada' => 'Aprobada',
                        'rechazada' => 'Rechazada',
                    ])
                    ->default('pendiente'),
            ])
            ->defaultSort('solicitado_at', 'desc')
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon('heroicon-o-arrow-path')
            ->emptyStateHeading('No hay solicitudes de reapertura')
            ->emptyStateDescription('Las solicitudes aparecerán aquí cuando un docente las envíe.')
            ->recordActions([
                Action::make('aprobar')
                    ->label('Aprobar')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->iconButton()
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aprobar reapertura')
                    ->modalDescription(fn (SolicitudReapertura $record): string => '¿Confirmas la aprobación de la reapertura de «'.$record->cursoProgramado?->curso?->nombre.'»?')
                    ->visible(fn (SolicitudReapertura $record): bool => $record->estado === 'pendiente')
                    ->action(function (SolicitudReapertura $record): void {
                        try {
                            app(ReaperturaCursoService::class)->aprobar($record, Auth::user());
                            Notification::make()->success()->title('Solicitud aprobada')->send();
                        } catch (\Throwable $e) {
                            Notification::make()->danger()->title('No se pudo aprobar')->body($e->getMessage())->send();
                        }
                    }),
                Action::make('rechazar')
                    ->label('Rechazar')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->iconButton()
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Rechazar reapertura')
                    ->modalDescription(fn (SolicitudReapertura $record): string => '¿Confirmas el rechazo de la reapertura de «'.$record->cursoProgramado?->curso?->nombre.'»?')
                    ->visible(fn (SolicitudReapertura $record): bool => $record->estado === 'pendiente')
                    ->action(function (SolicitudReapertura $record): void {
                        try {
                            app(ReaperturaCursoService::class)->rechazar($record, Auth::user());
                            Notification::make()->success()->title('Solicitud rechazada')->send();
                        } catch (\Throwable $e) {
                            Notification::make()->danger()->title('No se pudo rechazar')->body($e->getMessage())->send();
                        }
                    }),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
