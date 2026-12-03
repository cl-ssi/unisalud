<?php

namespace App\Filament\Pages\ApiPersonas;

use App\Services\ApiPersonasService;
use App\Services\FonasaService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Looks a person up by RUN in MINSAL API Personas ("Datos Básicos por RUN")
 * and shows every field it returns, plus the raw response.
 */
class ConsultaApiPersonas extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationGroup = 'API Personas';
    protected static ?string $navigationLabel = 'Consulta por RUT';
    protected static ?string $navigationIcon = 'heroicon-o-identification';
    protected static ?string $title = 'API Personas MINSAL';
    protected static ?string $slug = 'api-personas';
    protected static string $view = 'filament.pages.api-personas.consulta-api-personas';

    public ?array $data = [];

    /** Last lookup: run, fields (label => value), raw response, error. */
    public ?array $result = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('API Personas: consultar')
            || auth()->user()?->can('be god');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('run')
                    ->label('RUT')
                    ->placeholder('12.345.678-9')
                    ->required()
                    ->maxLength(15)
                    ->autofocus()
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if (! self::parseRun((string) $value)) {
                            $fail('RUT inválido (revise el dígito verificador).');
                        }
                    }),
            ])
            ->statePath('data');
    }

    public function search(): void
    {
        abort_unless(static::canAccess(), 403);
        $run = self::parseRun((string) $this->form->getState()['run']);

        if (! ApiPersonasService::isConfigured()) {
            $this->result = ['run' => null, 'error' => 'API Personas no está configurada (API_PERSONAS_*).', 'fields' => [], 'raw' => null];

            return;
        }

        [$number, $dv] = $run;
        $service = new ApiPersonasService();
        $person = $service->find($number, $dv);

        Log::info('API Personas lookup from page', ['by' => auth()->id(), 'run' => $number]);

        $this->result = [
            'run' => number_format($number, 0, ',', '.') . '-' . $dv,
            'error' => $person['error'] ?? null,
            'death' => isset($person['error']) ? null : ApiPersonasService::deathDate($person),
            'fields' => isset($person['error']) ? [] : self::flatten($person),
            'raw' => $service->lastResponse
                ? json_encode($service->lastResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null,
        ];
    }

    public function clear(): void
    {
        $this->result = null;
        $this->form->fill();
    }

    /** [run, dv] from "12.345.678-9", "12345678-9" or "123456789"; null when the DV is wrong. */
    public static function parseRun(string $value): ?array
    {
        $clean = strtoupper(preg_replace('/[^0-9kK]/', '', $value));
        if (strlen($clean) < 2) {
            return null;
        }
        $number = (int) substr($clean, 0, -1);
        $dv = substr($clean, -1);

        return ($number > 0 && FonasaService::dv($number) === $dv) ? [$number, $dv] : null;
    }

    /**
     * Every field of the answer as label => value, nested objects and lists
     * flattened ("Domicilio · Comuna", "Telefonos 1 · Numero").
     */
    private static function flatten(array $data, string $prefix = ''): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $label = is_int($key) ? (string) ($key + 1) : Str::ucfirst(Str::lower(Str::snake((string) $key, ' ')));
            $label = $prefix === '' ? $label : "{$prefix} · {$label}";

            if (is_array($value) && $value !== []) {
                $out += self::flatten($value, $label);
            } else {
                $out[$label] = match (true) {
                    is_bool($value) => $value ? 'Sí' : 'No',
                    $value === null, $value === '', $value === [] => null,
                    default => (string) $value,
                };
            }
        }

        return $out;
    }
}
