<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Enums\Gender;
use App\Enums\Sex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Password;
use App\Filament\Imports\ConditionImporter;
use App\Filament\Imports\WaitlistImporter;
use Filament\Tables\Actions\ImportAction;



class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationGroup = 'Usuarios';

    public static function getNavigationBadge(): ?string
    {
        return number_format(static::getModel()::count(), 0, ',', '.');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('user_id')
                    ->numeric()
                    ->hidden(auth()->user()->cannot('be god')),
                Forms\Components\Toggle::make('active')
                    // ->required()
                    ->hidden(auth()->user()->cannot('be god'))
                    ->default(1),
                Forms\Components\TextInput::make('text')
                    ->label('Nombre Completo')
                    ->maxLength(255),
                Forms\Components\TextInput::make('given')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('fathers_family')
                    ->required()
                    ->label('Apellido Paterno')
                    ->maxLength(255),
                Forms\Components\TextInput::make('mothers_family')
                    ->required()
                    ->label('Apellido Materno')
                    ->maxLength(255),
                Forms\Components\Select::make('sex')
                    ->required()
                    ->label('Sexo')
                    ->options(Sex::class),
                Forms\Components\Select::make('gender')
                    ->label('Género')
                    ->options(Gender::class),
                Forms\Components\DatePicker::make('birthday')
                    ->label('Fecha Nacimiento'),
                Forms\Components\DateTimePicker::make('deceased_datetime')
                    ->hidden(auth()->user()->cannot('be god'))
                    ->label('Fecha Deceso'),
                Forms\Components\Select::make('cod_con_marital_id')
                    ->label('Estado Civil')
                    ->relationship('codConMarital', 'text'),
                Forms\Components\Select::make('nationality_id')
                    ->label('Nacionalidad')
                    ->relationship('nationality', 'name'),
                Forms\Components\TextInput::make('team')
                    ->hidden(auth()->user()->cannot('be god'))
                    ->maxLength(255),
                Forms\Components\Toggle::make('claveunica')
                    ->hidden(auth()->user()->cannot('be god'))
                    ->default(1),
                Forms\Components\Toggle::make('external') // Añadir el campo 'external' como switch
                    ->hidden(auth()->user()->cannot('be god'))
                    ->label('Usuario Externo')
                    ->hidden(),
                Forms\Components\TextInput::make('fhir_id')
                    ->hidden(auth()->user()->cannot('be god'))
                    ->maxLength(255),
                Forms\Components\DateTimePicker::make('email_verified_at')
                    ->hidden(auth()->user()->cannot('be god'))
                    ->label('Fecha de Verificación Email'),
                Forms\Components\Section::make('Acceso al sistema')
                    ->description('El usuario ingresa con su RUN y esta contraseña. El correo se usa para recuperarla.')
                    ->hidden(auth()->user()->cannot('be god'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('email')
                            ->label('Correo electrónico')
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                            ->maxLength(255)
                            ->columnSpanFull(),
                        // Vacía no se envía al guardar, para no borrar la contraseña existente
                        Forms\Components\TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'create' ? 'Contraseña' : 'Nueva contraseña')
                            ->helperText(fn (string $operation): ?string => $operation === 'create' ? null : 'Dejar en blanco para mantener la actual.')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->rule(Password::default())
                            ->same('password_confirmation')
                            ->validationAttribute('contraseña')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password_confirmation')
                            ->label('Confirmar contraseña')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->requiredWith('password')
                            ->validationAttribute('confirmación de contraseña')
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->headerActions([
                /*
                ImportAction::make()
                    ->importer(userImporter::class)
                    ->label('Importar Usuarios'),
                */
                ImportAction::make()
                    ->importer(ConditionImporter::class)
                    ->label('Importar Condición de Usuarios')
                    ->modalHeading('Importar Condición de Usuarios')
                    ->hidden(auth()->user()->cannot('be god'))
                    // ->modalDescription('Subir archivo CSV')
                    ->modalSubmitActionLabel('Importar'),
                // ->options([])
                ImportAction::make()
                    ->importer(WaitlistImporter::class)
                    ->label('Importar Lista de Espera')
                    ->modalHeading('Importar Lista de Espera')
                    // ->modalDescription('Subir archivo CSV')
                    ->modalSubmitActionLabel('Importar')
                // ->options([])
            ])
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('active')
                    ->label('Estado')
                    ->boolean(),
                Tables\Columns\TextColumn::make('text')
                    ->label('Nombre Completo')
                    ->searchable(),
                // Tables\Columns\TextColumn::make('given')
                //     ->label('Nombre')
                //     ->searchable(),
                // Tables\Columns\TextColumn::make('fathers_family')
                //     ->label('Apellido Paterno')
                //     ->searchable(),
                // Tables\Columns\TextColumn::make('mothers_family')
                //     ->label('Apellido Materno')
                //     ->searchable(),
                Tables\Columns\TextColumn::make('sex')
                    ->label('Sexo')
                    ->toggleable(),
                // Tables\Columns\TextColumn::make('gender')
                //     ->label('Genero'),
                Tables\Columns\TextColumn::make('birthday')
                    ->label('Fecha Nacimiento')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                // Tables\Columns\TextColumn::make('deceased_datetime')
                //     ->label('Fecha Deceso')
                //     ->dateTime()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('cod_con_marital_id')
                //     ->label('Estado Civil')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('nationality.name')
                //     ->label('Nacionalidad')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\IconColumn::make('claveunica')
                //     ->boolean(),
                // Tables\Columns\TextColumn::make('fhir_id')
                //     ->searchable(),
                // Tables\Columns\TextColumn::make('email_verified_at')
                //     ->label('Fecha de Verificación Email')
                //     ->dateTime()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                \STS\FilamentImpersonate\Tables\Actions\Impersonate::make()
                    ->redirectTo(route('filament.admin.pages.dashboard'))
                    ->hidden(auth()->user()->cannot('be god')),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->hidden(auth()->user()->cannot('be god')),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\IdentifiersRelationManager::class,
            RelationManagers\AddressRelationManager::class,
            RelationManagers\OrganizationsRelationManager::class,
            RelationManagers\RolesRelationManager::class,
            RelationManagers\PermissionsRelationManager::class,
            // RelationManagers\ConditionsRelationManager::class,
            // RelationManagers\SexesRelationManager::class,
        ];

    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function getLabel(): string
    {
        return 'Usuario';
    }

    public static function getPluralLabel(): string
    {
        return 'Usuarios';
    }
}
