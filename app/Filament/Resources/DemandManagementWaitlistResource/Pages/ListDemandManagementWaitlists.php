<?php

namespace App\Filament\Resources\DemandManagementWaitlistResource\Pages;

use App\Filament\Resources\DemandManagementWaitlistResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Builder;

class ListDemandManagementWaitlists extends ListRecords
{
    protected static string $resource = DemandManagementWaitlistResource::class;

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        // Re-evaluated on every render, so the Import / Verificar defunciones actions' own request mounts them.
        $progress = DemandManagementWaitlistResource\Widgets\DemandManagementImportProgress::class;
        $deceased = DemandManagementWaitlistResource\Widgets\DeceasedCheckProgress::class;

        return array_values(array_filter([
            $progress::hasImportsToShow() ? $progress : null,
            $deceased::hasRunToShow() ? $deceased : null,
        ]));
    }

    /** "Cerrar" on the Verificar defunciones widget: re-render so the page drops it. */
    #[\Livewire\Attributes\On('deceased-check-dismissed')]
    public function refreshHeaderWidgets(): void
    {
    }

    public function getSubNavigation(): array
    {
        return static::getResource()::getSectionSubNavigation();
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'abiertos';
    }

    public function getTabs(): array
    {
        return [
            'todos'    => Tab::make('Todos'),
            // Egresado = F_SALIDA and C_SALIDA, except C_SALIDA 3 / 20
            // (DemandManagementWaitlist::scopeDischarged / scopeOpen).
            'abiertos' => Tab::make('Abiertos')
                ->modifyQueryUsing(fn (Builder $query) => $query->open()),
            'cerrados' => Tab::make('Cerrados')
                ->modifyQueryUsing(fn (Builder $query) => $query->discharged()),
        ];
    }
}
