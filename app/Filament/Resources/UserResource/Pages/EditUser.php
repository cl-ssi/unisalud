<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use STS\FilamentImpersonate\Pages\Actions\Impersonate;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->hidden(auth()->user()->cannot('be god')),
            Impersonate::make()
                ->record($this->getRecord())
                ->hidden(auth()->user()->cannot('be god')),
        ];
    }

    protected function afterSave(): void
    {
        // Al cambiar la contraseña propia se actualiza el hash en la sesión, para no cerrarla (AuthenticateSession)
        if ($this->getRecord()->wasChanged('password') && $this->getRecord()->is(auth()->user())) {
            session()->put('password_hash_' . Filament::getAuthGuard(), $this->getRecord()->getAuthPassword());
        }

        $this->data['password'] = null;
        $this->data['password_confirmation'] = null;
    }
}
