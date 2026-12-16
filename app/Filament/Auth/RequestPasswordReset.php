<?php

namespace App\Filament\Auth;

use Filament\Notifications\Notification;
use Filament\Pages\Auth\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Password;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    public function getSubheading(): string | Htmlable | null
    {
        return 'Ingresa el correo electrónico registrado en tu cuenta. Si no tienes uno, solicita el cambio de contraseña a un administrador.';
    }

    /**
     * Solo se recuperan cuentas que ya tienen contraseña: quienes ingresan únicamente con
     * ClaveÚnica (o son solo pacientes) no pueden crearse una por esta vía.
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email'          => $data['email'],
            'con_contrasena' => fn ($query) => $query->whereNotNull('password'),
        ];
    }

    protected function getSentNotification(string $status): ?Notification
    {
        return Notification::make()
            ->title('Solicitud recibida')
            ->body('Si el correo corresponde a una cuenta con contraseña, recibirás un enlace para restablecerla. Si no llega, revisa tu carpeta de spam o espera un minuto antes de reintentar.')
            ->success();
    }

    /**
     * Responde igual que un envío exitoso, para no revelar qué correos tienen cuenta.
     */
    protected function getFailureNotification(string $status): ?Notification
    {
        if (in_array($status, [Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            $this->form->fill();

            return $this->getSentNotification($status);
        }

        return parent::getFailureNotification($status);
    }
}
