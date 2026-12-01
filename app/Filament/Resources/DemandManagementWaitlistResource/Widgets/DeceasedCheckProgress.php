<?php

namespace App\Filament\Resources\DemandManagementWaitlistResource\Widgets;

use App\Services\DeceasedCheckRun;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

/**
 * Progress of the "Verificar defunciones" run (DeceasedCheckRun). Polls while
 * the run is going; each poll also restarts the chain if it stalled and, on the
 * sync queue (local development), checks the next chunk itself.
 */
class DeceasedCheckProgress extends Widget
{
    protected static string $view = 'filament.resources.demand-management-waitlist-resource.widgets.deceased-check-progress';

    protected int | string | array $columnSpan = 'full';

    public static function hasRunToShow(): bool
    {
        return DeceasedCheckRun::state() !== null;
    }

    #[On('deceased-check-started')]
    public function refreshProgress(): void
    {
        // Re-renders the widget, which picks up the new run.
    }

    public function tick(): void
    {
        if (! DeceasedCheckRun::isRunning()) {
            return;
        }
        if (config('queue.default') === 'sync') {
            DeceasedCheckRun::processChunk(DeceasedCheckRun::state()['token'], 5);
        } elseif (DeceasedCheckRun::isStalled()) {
            DeceasedCheckRun::resume();
        }
    }

    public function stop(): void
    {
        abort_unless(static::canManage(), 403);
        DeceasedCheckRun::stop();
    }

    public function dismiss(): void
    {
        DeceasedCheckRun::dismiss();
        $this->dispatch('deceased-check-dismissed');
    }

    public function getRun(): ?array
    {
        return DeceasedCheckRun::state();
    }

    public static function canManage(): bool
    {
        return (bool) auth()->user()?->can('DemandManagementWaitlist: Edit');
    }
}
