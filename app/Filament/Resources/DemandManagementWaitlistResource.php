<?php

namespace App\Filament\Resources;

use App\Filament\Imports\DemandManagementWaitlistImporter;
use App\Jobs\ExportDemandManagementWaitlistJob;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use App\Filament\Resources\DemandManagementWaitlistResource\Pages;
use App\Filament\Resources\DemandManagementWaitlistResource\RelationManagers;
use App\Models\Cie10;
use App\Models\DemandManagementSpeciality;
use App\Models\DemandManagementWaitlist;
use App\Models\GesHealthProblem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Builder;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Enums\Sex;
use Filament\Actions\Action;
use Filament\Navigation\NavigationItem;
use Filament\Pages\SubNavigationPosition;
use Illuminate\Support\HtmlString;


class DemandManagementWaitlistResource extends Resource
{
    public const MUNICIPALITY_ROLE = 'Gestión Demanda Municipalidad';

    protected static ?string $model = DemandManagementWaitlist::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Lista De Espera'; // Grupo de navegación

    protected static ?string $navigationLabel = 'Gestión Demanda';

    protected static ?string $slug = 'gestion-demanda';

    protected static ?string $label = 'Lista de Espera Gestión Demanda';

    /** The section tabs (getSectionSubNavigation) are shown above the page. */
    protected static SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    /**
     * Gestión Demanda section tabs: the waitlist and the Código MAI catalog.
     *
     * @return array<NavigationItem>
     */
    public static function getSectionSubNavigation(): array
    {
        return [
            NavigationItem::make('Lista de Espera')
                ->icon('heroicon-o-rectangle-stack')
                ->url(static::getUrl('index'))
                ->isActiveWhen(fn () => request()->routeIs(static::getRouteBaseName() . '.index')),
            NavigationItem::make('Códigos Especialidad')
                ->icon('heroicon-o-queue-list')
                ->url(static::getUrl('codes'))
                ->isActiveWhen(fn () => request()->routeIs(static::getRouteBaseName() . '.codes'))
                ->visible(Pages\DemandManagementSpecialityCodes::canAccess()),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('run')
                    ->label('RUN')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->user && $record->user->officialIdentifier) {
                            $component->state($record->user->officialIdentifier->value);
                        }
                    }),
                Forms\Components\TextInput::make('dv')
                    ->label('DV')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->user && $record->user->officialIdentifier) {
                            $component->state($record->user->officialIdentifier->dv);
                        }
                    }),
                Forms\Components\TextInput::make('user_text')
                    ->label('Usuario')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->user) {
                            $component->state($record->user->text);
                        }
                    }),
                Forms\Components\TextInput::make('birthday')
                    ->label('Fecha de Nacimiento')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->user && $record->user->birthday) {
                            $component->state($record->user->birthday->format('d-m-Y'));
                        }
                    }),
                Forms\Components\TextInput::make('age')
                    ->label('Edad')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->user && $record->user->birthday) {
                            $birthday = \Carbon\Carbon::parse($record->user->birthday);
                            $age = $birthday->age;
                            $component->state($age);
                        }
                    }),
                Forms\Components\TextInput::make('sex')
                    ->label('Sexo')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->user?->sex?->getLabel());
                    }),
                Forms\Components\TextInput::make('healthcare_type')
                    ->label('Previsión')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->healthcareType?->text ?? null);
                    }),
                Forms\Components\TextInput::make('entryType')
                    ->label('Tipo Prestación')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->entryType?->text ?? null);
                    }),
                Forms\Components\TextInput::make('minsalSpecialty')
                    ->label('PRESTA_MIN · Especialidad MINSAL')
                    ->disabled()
                    ->visible(fn ($record) => ! $record?->sigteProcedure && blank($record?->waitlistSpecialty?->code))
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->minsalSpecialty?->text ?? null);
                    }),
                // PRESTA_MIN of TIPO_PREST = 4 rows (Código MAI).
                Forms\Components\TextInput::make('maiSpecialty')
                    ->label('PRESTA_MIN · Código MAI')
                    ->disabled()
                    ->visible(fn ($record) => filled($record?->waitlistSpecialty?->code))
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->waitlistSpecialty?->label());
                    }),
                // PRESTA_MIN of TIPO_PREST = 3 rows.
                Forms\Components\TextInput::make('sigteProcedure')
                    ->label('PRESTA_MIN · Procedimiento SIGTE')
                    ->disabled()
                    ->visible(fn ($record) => (bool) $record?->sigteProcedure)
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->sigteProcedure?->label());
                    }),
                Forms\Components\TextInput::make('plano')
                    ->label('Plano')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state) {
                        $component->state(DemandManagementWaitlist::PLANO_LABELS[$state] ?? $state);
                    }),
                Forms\Components\TextInput::make('extremity')
                    ->label('Extremidad')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state) {
                        $component->state(DemandManagementWaitlist::EXTREMITY_LABELS[$state] ?? $state);
                    }),
                Forms\Components\TextInput::make('establishmentHealthCareService')
                    ->label('Prestación Establecimiento')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->establishmentHealthCareService?->text ?? null);
                    }),
                Forms\Components\DatePicker::make('entry_date')
                    ->label('Fecha Entrada')
                    ->disabled(),
                Forms\Components\TextInput::make('origin_establishment')
                    ->label('Establecimiento Origen')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->originEstablishment->alias ?? null);
                    }),
                Forms\Components\TextInput::make('destiny_establishment')
                    ->label('Establecimiento Destino')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->destinyEstablishment->alias ?? null);
                    }),
                Forms\Components\DatePicker::make('exit_date')
                    ->label('Fecha Salida')
                    ->disabled(),
                Forms\Components\TextInput::make('referring_specialty')
                    ->label('E OTOR AT')
                    ->disabled(),
                Forms\Components\TextInput::make('exit_code')
                    ->label('Codigo Salida')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state) {
                        $component->state(DemandManagementWaitlist::EXIT_CODE_LABELS[$state] ?? $state);
                    }),
                Forms\Components\TextInput::make('minsalExitSpecialty')
                    ->label('PRESTA_MIN_SALIDA · Especialidad MINSAL')
                    ->disabled()
                    ->visible(fn ($record) => ! $record?->exitSigteProcedure && ! $record?->exitWaitlistSpecialty)
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->minsalExitSpecialty?->text ?? null);
                    }),
                // PRESTA_MIN_SALIDA of TIPO_PREST = 4 rows (Código MAI).
                Forms\Components\TextInput::make('exitMaiSpecialty')
                    ->label('PRESTA_MIN_SALIDA · Código MAI')
                    ->disabled()
                    ->visible(fn ($record) => (bool) $record?->exitWaitlistSpecialty)
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->exitWaitlistSpecialty?->label());
                    }),
                // PRESTA_MIN_SALIDA of TIPO_PREST = 3 rows.
                Forms\Components\TextInput::make('exitSigteProcedure')
                    ->label('PRESTA_MIN_SALIDA · Procedimiento SIGTE')
                    ->disabled()
                    ->visible(fn ($record) => (bool) $record?->exitSigteProcedure)
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->exitSigteProcedure?->label());
                    }),
                Forms\Components\TextInput::make('prais')
                    ->label('PRAIS')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state) {
                        if ($state == 1) {
                            $component->state('Si');
                        } elseif ($state == 2) {
                            $component->state('No');
                        } else {
                            $component->state(null);
                        }
                    }),
                Forms\Components\TextInput::make('region_id')
                    ->label('Región')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->region->name ?? null);
                    }),
                Forms\Components\TextInput::make('commune_id')
                    ->label('Comuna')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->commune->name ?? null);
                    }),
                Forms\Components\TextInput::make('suspected_diagnosis')
                    ->label('Sospecha Diagnostico')
                    ->disabled(),
                Forms\Components\TextInput::make('confirmed_diagnosis')
                    ->label('Confirmación Diagnostico')
                    ->disabled(),
                Forms\Components\Select::make('cie10_id')
                    ->label('Diagnóstico CIE-10')
                    ->placeholder('Buscar por código o nombre')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Cie10::query()
                        ->where('code', 'like', "{$search}%")
                        ->orWhere('code', 'like', GesHealthProblem::normalizeCode($search) . '%')
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orderBy('code')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Cie10 $cie10) => [$cie10->id => "{$cie10->code} - {$cie10->name}"]))
                    ->getOptionLabelUsing(fn ($value) => ($cie10 = Cie10::find($value)) ? "{$cie10->code} - {$cie10->name}" : null)
                    ->live(),
                Forms\Components\Placeholder::make('ges_problems')
                    ->label('Problemas de salud GES del diagnóstico')
                    ->content(fn (Get $get) => GesHealthProblem::forCie10Code(Cie10::find($get('cie10_id'))?->code)
                        ->map->label()->implode(' · ') ?: 'Ninguno'),
                Forms\Components\Toggle::make('ges')
                    ->label('GES')
                    ->helperText('Requiere un diagnóstico que pertenezca a un problema de salud GES, si se indica uno. Un diagnóstico GES no implica GES: también hay criterios de edad y clínicos.')
                    ->rules([
                        fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $cie10 = Cie10::find($get('cie10_id'));
                            if ($value && $cie10 && GesHealthProblem::forCie10Code($cie10->code)->isEmpty()) {
                                $fail("El diagnóstico {$cie10->code} no pertenece a ningún problema de salud GES.");
                            }
                        },
                    ]),
                Forms\Components\Radio::make('is_oncologic')
                    ->label('Oncológico')
                    ->boolean('Sí', 'No')
                    ->inline()
                    ->default(false)
                    ->required(),

                Forms\Components\TextInput::make('full_address')
                    ->label('Dirección Completa')
                    ->disabled() // Deshabilitar si no se debe editar
                    ->afterStateHydrated(function ($component, $state, $record) {
                        // Concatenar `address.text`, `address.line`, y `address.suburb` desde la relación `user.address`
                        if ($record && $record->user && $record->user->address) {
                            $addressText = optional($record->user->address)->text;
                            $addressLine = optional($record->user->address)->line;
                            $addressSuburb = optional($record->user->address)->suburb;

                            // Concatenar los valores en una dirección completa
                            $fullAddress = $addressText . ' ' . $addressLine . ' ' . $addressSuburb;
                            $component->state($fullAddress); // Asignar la dirección concatenada al campo
                        }
                    }),

                Forms\Components\TextInput::make('home_phone')
                    ->label('Teléfono Fijo')
                    ->tel()
                    ->disabled() // Deshabilitar si no se debe editar
                    ->afterStateHydrated(function ($component, $state, $record) {
                        // Cargar el valor del teléfono fijo desde la relación `homeContactPoint`
                        if ($record && $record->user && $record->user->homeContactPoint) {
                            $component->state($record->user->homeContactPoint->value);
                        }
                    }),
                Forms\Components\TextInput::make('mobile_phone')
                    ->label('Teléfono Móvil')
                    ->tel()
                    ->disabled() // Deshabilitar si no se debe editar
                    ->afterStateHydrated(function ($component, $state, $record) {
                        // Cargar el valor del teléfono móvil desde la relación `mobileContactPoint`
                        if ($record && $record->user && $record->user->mobileContactPoint) {
                            $component->state($record->user->mobileContactPoint->value);
                        }
                    }),
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->user && $record->user->emailContactPoint) {
                            $component->state($record->user->emailContactPoint->value);
                        }
                    }),
                Forms\Components\TextInput::make('local_id')
                    ->label('ID Local')
                    ->disabled(),
                Forms\Components\TextInput::make('result')
                    ->label('Resultado')
                    ->disabled(),
                Forms\Components\TextInput::make('sigte_id')
                    ->label('ID SIGTE')
                    ->disabled(),
                Forms\Components\TextInput::make('waitlistAge')
                    ->label('Edad al ingreso')
                    ->disabled()
                    ->afterStateHydrated(fn ($component, $record) => $component->state($record?->ageAtEntry())),
                Forms\Components\TextInput::make('waitlistYear')
                    ->label('Año de ingreso')
                    ->disabled()
                    ->afterStateHydrated(fn ($component, $record) => $component->state($record?->entryYear())),

                Forms\Components\TextInput::make('specialty_id')
                    ->label('Especialidad')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->waitlistSpecialty->text ?? null);
                    }),
                Forms\Components\TextInput::make('establishment_id')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('establishment_id')))
                    ->label('Establecimiento')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->establishment->alias ?? null);
                    }),
                Forms\Components\TextInput::make('pediatric')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('pediatric')))
                    ->label('Pediatrico')
                    ->disabled(),
                Forms\Components\TextInput::make('lb')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('lb')))
                    ->label('LB')
                    ->disabled(),

                Forms\Components\DatePicker::make('appointment_date')
                    ->label('Fecha Citación')
                    ->disabled(),
                Forms\Components\TextInput::make('requesting_professional_id')
                    ->label('RUN Profesional Solicitante')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->requestingProfessional && $record->requestingProfessional->officialIdentifier) {
                            $identifier = $record->requestingProfessional->officialIdentifier;
                            $component->state("{$identifier->value}-{$identifier->dv}");
                        }
                    }),
                Forms\Components\TextInput::make('resolving_professional_id')
                    ->label('RUN Profesional Resolutor')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record && $record->resolvingProfessional && $record->resolvingProfessional->officialIdentifier) {
                            $identifier = $record->resolvingProfessional->officialIdentifier;
                            $component->state("{$identifier->value}-{$identifier->dv}");
                        }
                    }),
                Forms\Components\TextInput::make('wait_medical_benefit_id')
                    ->label('Tipo de Prestación')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->medicalBenefit->text ?? null);
                    }),

                Forms\Components\TextInput::make('health_service_id')
                    ->label('Servicio de Salud')
                    ->disabled(),

                Forms\Components\TextInput::make('worker')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('worker')))
                    ->label('Funcionario')
                    ->disabled(),

                Forms\Components\TextInput::make('iqType')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('iqType')))
                    ->label('Tipo de IQ')
                    ->disabled(),

                Forms\Components\TextInput::make('oncologic')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('oncologic')))
                    ->label('Oncológico')
                    ->disabled(),

                Forms\Components\TextInput::make('origin_commune_id')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('origin_commune_id')))
                    ->label('Comuna de Origen')
                    ->disabled()
                    ->afterStateHydrated(function ($component, $state, $record) {
                        $component->state($record?->originCommune->name ?? null);
                    }),

                Forms\Components\TextInput::make('fonasa')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('fonasa')))
                    ->label('Fonasa')
                    ->disabled(),

                Forms\Components\TextInput::make('praisUser')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('praisUser')))
                    ->label('Usuario PRAIS')
                    ->disabled(),

                Forms\Components\TextInput::make('lbPrais')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('lbPrais')))
                    ->label('LB PRAIS')
                    ->disabled(),

                Forms\Components\TextInput::make('lbUrinary')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('lbUrinary')))
                    ->label('LB Incontinencia Urinaria')
                    ->disabled(),

                Forms\Components\TextInput::make('exitError')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('exitError')))
                    ->label('Error Egreso')
                    ->disabled(),

                Forms\Components\TextInput::make('lbIqOdonto')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('lbIqOdonto')))
                    ->label('LB IQ Odonto')
                    ->disabled(),

                Forms\Components\TextInput::make('procedureType')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('procedureType')))
                    ->label('Tipo de Procedimiento')
                    ->disabled(),

                Forms\Components\TextInput::make('sename')
                    // Old template only: the SIGTE file has no such column.
                    ->visible(fn ($record) => filled($record?->getRawOriginal('sename')))
                    ->label('SENAME')
                    ->disabled(),
                Forms\Components\TextInput::make('elapsed_days')
                    ->label('Días Pasados')
                    ->helperText('Desde la fecha de entrada hasta la de salida, o hasta hoy si el caso sigue abierto.')
                    ->disabled()
                    ->afterStateHydrated(fn ($component, $record) => $component->state($record?->elapsedDays())),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->headerActions([
                // CSV upload split into small queued chunks (see DemandManagementWaitlistImporter);
                // the DemandManagementImportProgress widget above the table shows its progress.
                Tables\Actions\ImportAction::make('importar')
                    ->importer(DemandManagementWaitlistImporter::class)
                    ->label('Importar Lista de Espera')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->modalHeading('Importar Lista de Espera (CSV)')
                    // Rules as modal content (a <details> block can't go in the description's <p>),
                    // pre-rendered: a View passed through Filament's modal component comes out escaped.
                    // No description: it would show the default (empty) example-file link.
                    ->modalDescription(null)
                    ->modalContent(fn () => new HtmlString(view('filament.resources.demand-management-waitlist-resource.import-rules')->render()))
                    ->modalWidth('3xl')
                    // 200 rows ≈ 10-15 s per queued job: well inside a Cloud Tasks
                    // request, and a 50,000 row file is 250 jobs.
                    ->chunkSize(200)
                    ->visible(fn() => ! auth()->user()->hasRole(self::MUNICIPALITY_ROLE))
                    ->after(fn($livewire) => $livewire->dispatch('demand-management-import-started')),
                // Checks every patient of the open cases against MINSAL API Personas in
                // queued chunks; the DeceasedCheckProgress widget above the table shows the bar.
                Tables\Actions\Action::make('checkDeceased')
                    ->label('Verificar defunciones')
                    ->icon('heroicon-o-identification')
                    ->color('gray')
                    ->visible(fn () => \App\Services\ApiPersonasService::isConfigured()
                        && ! auth()->user()->hasRole(self::MUNICIPALITY_ROLE)
                        && auth()->user()->can('DemandManagementWaitlist: Edit'))
                    ->disabled(fn () => \App\Services\DeceasedCheckRun::isRunning())
                    ->tooltip(fn () => \App\Services\DeceasedCheckRun::isRunning() ? 'Ya hay una verificación en curso' : null)
                    ->requiresConfirmation()
                    ->modalHeading('Verificar defunciones')
                    ->modalDescription(fn () => 'Se consultará a la API Personas de MINSAL la fecha de defunción de los '
                        . number_format(\App\Services\DeceasedCheckRun::patientsQuery()->count(), 0, ',', '.')
                        . ' pacientes con casos abiertos. A los fallecidos se les guarda la fecha y sus casos quedan como Fallecido. Corre en segundo plano: puedes cerrar la página.')
                    ->modalSubmitActionLabel('Verificar')
                    ->action(function ($livewire) {
                        if (\App\Services\DeceasedCheckRun::isRunning()) {
                            Notification::make()->warning()->title('Ya hay una verificación en curso')->send();

                            return;
                        }
                        \App\Services\DeceasedCheckRun::start(auth()->id());
                        $livewire->dispatch('deceased-check-started');
                    }),
                Tables\Actions\Action::make('export')
                    ->label('Exportar')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn() => ! auth()->user()->hasRole(self::MUNICIPALITY_ROLE))
                    // Built in the background (the whole list exceeds a web request);
                    // the file arrives as a database notification with a download button.
                    ->action(function ($livewire) {
                        ExportDemandManagementWaitlistJob::start($livewire->getFilteredSortedTableQuery(), auth()->id());

                        Notification::make()
                            ->title('Exportación en proceso')
                            ->body('Se está generando el archivo con los filtros actuales. Recibirás una notificación (campana) con el enlace de descarga.')
                            ->info()
                            ->send();
                    }),
                Tables\Actions\Action::make('stats')
                    ->label('Estadísticas')
                    ->icon('heroicon-o-chart-bar')
                    ->color('info')
                    ->url(fn() => DemandManagementWaitlistResource::getUrl('stats'))
                    ->openUrlInNewTab()
                    ->visible(fn() => ! auth()->user()->hasRole(self::MUNICIPALITY_ROLE)),
            ])
            ->columns([
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Estado')
                    ->default('pendiente')
                    // NO DERIVADO - DERIVADO - CITADO - ATENDIDO - INASISTENTE - INCONTACTABLE - EGRESADO
                    ->colors([
                        'success'   => 'primer llamado',
                        'primary'   => 'segundo llamado',
                        'gray'      => 'tercer llamado',
                        'info'      => 'en visita domiciliaria',
                        'danger'    => 'citado',
                        'warning'   => 'egresado',
                    ])
                    ->formatStateUsing(function ($state) {
                        return ucfirst($state);
                    })
                    ->sortable(),
                // Sí/No, editable from the list by users who can edit cases.
                Tables\Columns\SelectColumn::make('is_oncologic')
                    ->label('Oncológico')
                    ->options(['1' => 'Sí', '0' => 'No'])
                    ->state(fn (DemandManagementWaitlist $record) => $record->is_oncologic ? '1' : '0')
                    ->selectablePlaceholder(false)
                    ->disabled(fn () => ! auth()->user()->can('DemandManagementWaitlist: Edit'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('cie10.code')
                    ->label('CIE-10')
                    ->tooltip(fn ($record) => $record->cie10?->name)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('ges_problems')
                    ->label('Problema GES')
                    ->state(fn ($record) => $record->gesProblems()->map->label()->all())
                    ->listWithLineBreaks()
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('user.officialIdentifier.value')
                    ->label('RUN')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.officialIdentifier.dv')
                    ->label('DV'),
                Tables\Columns\TextColumn::make('user.text')
                    ->label('Usuario')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.birthday')
                    ->label('Fecha Nacimiento')
                    ->formatStateUsing(function ($state) {
                        return \Carbon\Carbon::parse($state)->format('d-m-Y');
                    })
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('entry_date')
                    ->label('Fecha Entrada')
                    ->formatStateUsing(function ($state) {
                        return \Carbon\Carbon::parse($state)->format('d-m-Y');
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('originEstablishment.alias')
                    ->label('Establecimiento Origen')
                    ->sortable(),
                Tables\Columns\TextColumn::make('destinyEstablishment.alias')
                    ->label('Establecimiento Destino')
                    ->sortable(),
                Tables\Columns\TextColumn::make('exit_date')
                    ->label('Fecha Egreso')
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('d-m-Y') : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('exit_code')
                    ->label('Causal Egreso')
                    ->formatStateUsing(fn ($state) => DemandManagementWaitlist::EXIT_CODE_LABELS[$state] ?? $state)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('suspected_diagnosis')
                    ->label('Sospecha Diagnostico')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('sigte_id')
                    ->label('ID SIGTE')
                    ->searchable(),
                Tables\Columns\TextColumn::make('waitlistSpecialty.text')
                    ->label('Especialidad')
                    ->sortable(),
                Tables\Columns\TextColumn::make('establishment.alias')
                    ->label('Establecimiento')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_oncologic')
                    ->label('Oncológico')
                    ->placeholder('Todos')
                    ->trueLabel('Oncológico')
                    ->falseLabel('No oncológico'),
                Tables\Filters\SelectFilter::make('ges_problem')
                    ->label('Problema de salud GES')
                    ->options(fn () => GesHealthProblem::orderBy('id')->get()->mapWithKeys(fn ($p) => [$p->id => $p->label()]))
                    ->searchable()
                    ->multiple()
                    ->placeholder('Todos')
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['values'] ?? null,
                        fn (Builder $q, array $ids) => $q->whereHas('cie10', fn (Builder $c) => GesHealthProblem::whereCie10InProblems($c, $ids))
                    )),
                // By specialty name: the Código MAI catalog has many codes per specialty.
                Tables\Filters\SelectFilter::make('waitlistSpecialty')
                    ->label('Especialidad')
                    ->options(fn () => DemandManagementSpeciality::query()->whereNotNull('text')->distinct()->orderBy('text')->pluck('text', 'text'))
                    ->searchable()
                    ->placeholder('Todas')
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, string $text) => $q->whereHas('waitlistSpecialty', fn (Builder $s) => $s->where('text', $text))
                    )),
                Tables\Filters\SelectFilter::make('originEstablishment')
                    ->label('Establecimiento Origen')
                    ->relationship('originEstablishment', 'alias')
                    ->searchable()
                    ->preload()
                    ->placeholder('Todas'),
                Tables\Filters\SelectFilter::make('destinyEstablishment')
                    ->label('Establecimiento Destino')
                    ->relationship('destinyEstablishment', 'alias')
                    ->searchable()
                    ->preload()
                    ->placeholder('Todas'),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'primer llamado'         => 'Primer Llamado',
                        'segundo llamado'        => 'Segundo Llamado',
                        'tercer llamado'         => 'Tercer Llamado',
                        'en visita domiciliaria' => 'En Visita Domiciliaria',
                        'citado'                 => 'Citado',

                        'atendido praps'         => 'Atendido PRAPS',
                        'atendido hetg'          => 'Atendido HETG',
                        'atendido sst'           => 'Atendido SST',
                        'atendido hah'           => 'Atendido HAH',
                        'fallecido'              => 'Fallecido',
                        'egresado'               => 'Egresado',
                    ])
                    ->multiple()
                    ->placeholder('Todos')
                    ->searchable(),
                self::dateRangeFilter('entry_date', 'Fecha Entrada'),
                self::dateRangeFilter('exit_date', 'Fecha Egreso'),
            ],  layout: FiltersLayout::AboveContent)
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                self::configureDemographicsAction(Tables\Actions\Action::make('checkDemographics'))
                    ->iconButton()
                    ->tooltip('Comprobar datos demográficos'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([]),
            ]);
    }

    /**
     * "Comprobar datos demográficos": looks the patient up in MINSAL's API
     * Contactabilidad and lets the user pick which address, phones and email
     * to save. $action is a table row action or a page header action.
     */
    public static function configureDemographicsAction(Tables\Actions\Action|\Filament\Actions\Action $action): Tables\Actions\Action|\Filament\Actions\Action
    {
        $updater = fn () => new \App\Services\DemographicDataUpdater();
        $keep = \App\Services\DemographicDataUpdater::KEEP;

        return $action
            ->label('Comprobar datos demográficos')
            ->icon('heroicon-o-identification')
            ->color('gray')
            ->visible(fn () => \App\Services\ApiContactabilidadService::isConfigured()
                && auth()->user()->can('DemandManagementWaitlist: Edit'))
            ->modalHeading(fn (DemandManagementWaitlist $record) => 'Datos demográficos de ' . ($record->user?->text ?? 'paciente'))
            ->modalDescription('Direcciones y contactos que la API Contactabilidad de MINSAL tiene registrados en distintas fuentes, del más reciente al más antiguo. Elige qué guardar; lo demás no se modifica.')
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Guardar seleccionados')
            ->form(function (DemandManagementWaitlist $record) use ($updater, $keep) {
                $lookup = $updater()->lookup($record->user);
                if (isset($lookup['error'])) {
                    return [
                        Forms\Components\Placeholder::make('error')
                            ->label('No se pudo obtener los datos')
                            ->content($lookup['error']),
                    ];
                }

                $user = $record->user;
                $current = fn (?string $value) => 'Actual: ' . ($value ?: '(sin dato)');
                $radio = function (string $name, string $label, ?string $currentValue, array $options, array $descriptions) use ($keep, $current) {
                    if (! $options) {
                        return Forms\Components\Placeholder::make($name)
                            ->label($label)
                            ->content($current($currentValue) . ' · La API no tiene datos.');
                    }
                    foreach ($options as $key => $text) {
                        if ($currentValue !== null && mb_strtolower(trim($text)) === mb_strtolower(trim($currentValue))) {
                            $descriptions[$key] = trim(($descriptions[$key] ?? '') . ' · Igual al actual', ' ·');
                        }
                    }

                    return Forms\Components\Radio::make($name)
                        ->label($label)
                        ->helperText($current($currentValue))
                        ->options([$keep => 'Mantener el actual'] + $options)
                        ->descriptions($descriptions)
                        ->default($keep)
                        ->required();
                };

                $fields = [
                    $radio(
                        'address',
                        'Dirección',
                        \App\Services\DemographicDataUpdater::currentAddress($user),
                        \App\Services\DemographicDataUpdater::addressOptions($lookup),
                        \App\Services\DemographicDataUpdater::addressDescriptions($lookup),
                    ),
                ];
                foreach (\App\Services\DemographicDataUpdater::CONTACT_FIELDS as $field => [, , , $label]) {
                    $choices = \App\Services\DemographicDataUpdater::contactOptions($lookup, $field);
                    $fields[] = $radio(
                        $field,
                        $label,
                        \App\Services\DemographicDataUpdater::currentContact($user, $field),
                        $choices['options'],
                        $choices['descriptions'],
                    );
                }

                return $fields;
            })
            ->action(function (DemandManagementWaitlist $record, array $data) use ($updater) {
                $lookup = $updater()->lookup($record->user);
                if (isset($lookup['error'])) {
                    Notification::make()->danger()->title('No se pudo obtener los datos')->body($lookup['error'])->send();

                    return;
                }

                $changes = $updater()->apply($record, $lookup, $data);
                if (! $changes) {
                    Notification::make()->info()->title('No se modificó ningún dato')->send();

                    return;
                }

                Notification::make()->success()
                    ->title('Datos demográficos actualizados')
                    ->body(implode('<br>', array_map('e', $changes)))
                    ->send();
            });
    }

    /**
     * "Desde / Hasta" filter on a date column; either end may be left empty.
     */
    protected static function dateRangeFilter(string $column, string $label): Tables\Filters\Filter
    {
        return Tables\Filters\Filter::make($column)
            ->form([
                Forms\Components\Fieldset::make($label)
                    ->schema([
                        Forms\Components\DatePicker::make('from')
                            ->label('Desde')
                            ->native(false)
                            ->displayFormat('d-m-Y')
                            ->maxDate(fn (Get $get) => $get('until')),
                        Forms\Components\DatePicker::make('until')
                            ->label('Hasta')
                            ->native(false)
                            ->displayFormat('d-m-Y')
                            ->minDate(fn (Get $get) => $get('from')),
                    ])
                    ->columns(2),
            ])
            ->query(fn (Builder $query, array $data) => $query
                ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate($column, '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate($column, '<=', $date)))
            ->indicateUsing(function (array $data) use ($label): array {
                $indicators = [];
                if ($data['from'] ?? null) {
                    $indicators[] = $label . ' desde ' . \Carbon\Carbon::parse($data['from'])->format('d-m-Y');
                }
                if ($data['until'] ?? null) {
                    $indicators[] = $label . ' hasta ' . \Carbon\Carbon::parse($data['until'])->format('d-m-Y');
                }
                return $indicators;
            })
            ->columnSpan(2);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\WaitlistEventRelationManager::class,
            RelationManagers\ContactsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDemandManagementWaitlists::route('/'),
            'create' => Pages\CreateDemandManagementWaitlist::route('/create'),
            'edit' => Pages\EditDemandManagementWaitlist::route('/{record}/edit'),
            'stats'  => Pages\DemandManagementStats::route('/stats'),
            'codes'  => Pages\DemandManagementSpecialityCodes::route('/codigos-especialidad'),
        ];
    }
}
