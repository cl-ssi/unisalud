@php
    $run = $this->getRun();
    $running = ($run['status'] ?? null) === 'running';
@endphp

<x-filament-widgets::widget>
    {{-- Polls only while the run is going. --}}
    <div @if ($running) wire:poll.3s="tick" @endif>
        @if ($run)
            @php
                $total = max((int) $run['total'], 0);
                $checked = min((int) $run['checked'], $total);
                $percent = $total > 0 ? (int) floor($checked * 100 / $total) : 100;
                $fmt = fn ($n) => number_format((int) $n, 0, ',', '.');

                $pass = (int) ($run['pass'] ?? 1);
                $pending = count($run['pending_ids'] ?? []);

                $eta = null;
                if ($running && $checked > 0 && $pass === 1) {
                    $elapsed = max(now()->diffInSeconds(\Illuminate\Support\Carbon::parse($run['started_at']), true), 1);
                    $seconds = (int) round(($total - $checked) * $elapsed / $checked);
                    $eta = $seconds >= 60 ? 'quedan ~' . ceil($seconds / 60) . ' min' : 'queda menos de 1 min';
                }

                $title = match ($run['status']) {
                    'running' => $pass > 1
                        ? 'Reintentando consultas con error (pasada ' . $pass . ', quedan ' . number_format($pending, 0, ',', '.') . ')'
                        : 'Verificando defunciones (API Personas MINSAL)',
                    'stopped' => 'Verificación de defunciones detenida',
                    default => 'Verificación de defunciones finalizada',
                };
            @endphp

            <x-filament::section>
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 text-sm">
                    <span class="font-medium text-gray-950 dark:text-white">{{ $title }}</span>
                    <span class="tabular-nums text-gray-500 dark:text-gray-400">
                        {{ $fmt($checked) }} / {{ $fmt($total) }} pacientes ({{ $percent }}%)@if ($eta) · {{ $eta }}@endif
                    </span>
                </div>

                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-white/10"
                     role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                    <div @class([
                            'h-full rounded-full transition-all duration-500',
                            'bg-primary-600' => $running,
                            'bg-success-600' => ! $running && ! $run['errors'],
                            'bg-warning-500' => ! $running && $run['errors'],
                         ])
                         style="width: {{ $percent }}%"></div>
                </div>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $fmt($run['alive']) }} sin fecha de defunción
                        · <span @class(['font-medium text-warning-600 dark:text-warning-400' => $run['deceased']])>{{ $fmt($run['deceased']) }} fallecidos</span>
                        ({{ $fmt($run['cases']) }} casos marcados Fallecido)
                        · {{ $fmt($run['errors']) }} con error
                        @if ($run['errors'] && $run['last_error'])
                            <span class="text-gray-400 dark:text-gray-500">(último: {{ \Illuminate\Support\Str::limit($run['last_error'], 120) }})</span>
                        @endif
                    </p>

                    <div class="flex gap-2">
                        @if ($running && $this::canManage())
                            <x-filament::button size="xs" color="danger" outlined wire:click="stop">Detener</x-filament::button>
                        @elseif (! $running)
                            <x-filament::button size="xs" color="gray" outlined wire:click="dismiss">Cerrar</x-filament::button>
                        @endif
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-widgets::widget>
