<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Buscar por RUT</x-slot>
        <x-slot name="description">Datos básicos de la persona según la API Personas de MINSAL (Registro Civil).</x-slot>

        <form wire:submit="search" class="flex flex-wrap items-end gap-3">
            <div class="w-full max-w-xs">
                {{ $this->form }}
            </div>
            <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                <span wire:loading.remove wire:target="search">Consultar</span>
                <span wire:loading wire:target="search">Consultando…</span>
            </x-filament::button>
            @if ($result)
                <x-filament::button color="gray" outlined wire:click="clear" type="button">Limpiar</x-filament::button>
            @endif
        </form>
    </x-filament::section>

    @if ($result)
        @if ($result['error'])
            <div class="flex items-start gap-3 rounded-lg bg-danger-50 p-4 text-sm text-danger-700 dark:bg-danger-400/10 dark:text-danger-400">
                <x-filament::icon icon="heroicon-o-x-circle" class="h-5 w-5 flex-shrink-0" />
                <div>
                    <p class="font-medium">No se pudo obtener los datos{{ $result['run'] ? ' de ' . $result['run'] : '' }}</p>
                    <p>{{ $result['error'] }}</p>
                </div>
            </div>
        @else
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex flex-wrap items-center gap-2">
                        <span>RUT {{ $result['run'] }}</span>
                        @if ($result['death'])
                            <x-filament::badge color="danger">Fallecido {{ \Illuminate\Support\Carbon::parse($result['death'])->format('d-m-Y') }}</x-filament::badge>
                        @else
                            <x-filament::badge color="success">Sin fecha de defunción</x-filament::badge>
                        @endif
                    </div>
                </x-slot>
                <x-slot name="description">{{ count($result['fields']) }} campos entregados por la API</x-slot>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($result['fields'] as $label => $value)
                        <div class="border-b border-gray-100 pb-2 dark:border-white/5">
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words text-sm text-gray-950 dark:text-white">
                                @if ($value === null)
                                    <span class="text-gray-400 dark:text-gray-500">—</span>
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-filament::section>
        @endif

        @if ($result['raw'])
            <x-filament::section collapsible collapsed>
                <x-slot name="heading">Respuesta completa (JSON)</x-slot>
                <pre class="max-h-[32rem] overflow-auto rounded-lg bg-gray-50 p-4 text-xs text-gray-800 dark:bg-white/5 dark:text-gray-200">{{ $result['raw'] }}</pre>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
