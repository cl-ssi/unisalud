<?php

namespace App\Filament\Auth;

use App\Enums\IdentifierUse;
use App\Models\Identifier;
use App\Models\User;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\Login as BaseAuth;

class Login extends BaseAuth
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // $this->getEmailFormComponent(),
                $this->getLoginFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getLoginFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('RUN')
            ->placeholder('12.345.678-9')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        // Si el RUN no se resuelve a un único usuario con clave se usa un id inexistente,
        // de modo que falle con el mensaje genérico de credenciales inválidas.
        return [
            'id'       => $this->resolveUserIdFromRun((string) $data['login']) ?? 0,
            'password' => $data['password'],
        ];
    }

    /**
     * Resuelve el id del usuario a partir de un RUN ("16.966.444-7", "16966444-7" o "16966444").
     * Solo considera identifiers de tipo RUN con uso "official" (se excluyen temp y otros) de usuarios con clave. Si el RUN pertenece a más
     * de uno de ellos (pacientes duplicados) no se resuelve, para no ingresar a la cuenta equivocada.
     */
    protected function resolveUserIdFromRun(string $input): ?int
    {
        $clean = strtoupper(preg_replace('/[^0-9kK-]/', '', $input));

        if ($clean === '') {
            return null;
        }

        $hasDv = str_contains($clean, '-');
        $run   = $hasDv ? strstr($clean, '-', true) : $clean;
        $dv    = $hasDv ? substr(strrchr($clean, '-'), 1) : null;

        if ($run === '' || ! ctype_digit($run)) {
            return null;
        }

        // En la base hay valores guardados con el dv pegado ("19436354-0")
        $values = [$run];
        if ($dv !== null && $dv !== '') {
            $values[] = "$run-$dv";
        }

        $userIds = Identifier::query()
            ->where('cod_con_identifier_type_id', 1)
            ->where('use', IdentifierUse::Official)
            ->whereIn('value', $values)
            ->when($dv, fn ($q) => $q->where(fn ($q) => $q->whereNull('dv')->orWhere('dv', $dv)))
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->unique();

        $withPassword = User::whereIn('id', $userIds)->whereNotNull('password')->pluck('id');

        return $withPassword->count() === 1 ? $withPassword->first() : null;
    }
}
