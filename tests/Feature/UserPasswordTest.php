<?php

namespace Tests\Feature;

use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Auth\ResetPassword as ResetPasswordNotification;
use Filament\Pages\Auth\PasswordReset\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class UserPasswordTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Base en memoria solo con las tablas necesarias: nunca usar la conexión del .env
        config([
            'database.default' => 'testing',
            'database.connections.testing' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        DB::purge('testing');

        foreach ([
            '2014_05_09_100743_create_users_table.php',
            '2024_07_11_200626_create_permission_tables.php',
            '2026_12_16_000001_create_password_reset_tokens_table.php',
        ] as $migration) {
            $this->artisan('migrate', ['--path' => "database/migrations/$migration", '--force' => true])->assertSuccessful();
        }
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement('CREATE TABLE cod_con_maritals (id integer primary key, text varchar, deleted_at datetime)');
        DB::statement('CREATE TABLE countries (id integer primary key, name varchar, deleted_at datetime)');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function user(array $attributes = []): User
    {
        return User::create($attributes + [
            'active' => 1, 'given' => 'Ana', 'fathers_family' => 'Soto', 'mothers_family' => 'Rojas',
            'sex' => 'female', 'email' => 'ana@example.com', 'password' => 'clave-original',
        ]);
    }

    private function editAs(User $actor, User $record)
    {
        Gate::before(fn () => true);
        $this->actingAs($actor);

        return Livewire::test(EditUser::class, ['record' => $record->id]);
    }

    public function test_saving_with_blank_password_keeps_the_current_one(): void
    {
        $user = $this->user();

        $this->editAs($user, $user)->fillForm(['given' => 'Eva'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Eva', $user->fresh()->given);
        $this->assertTrue(Hash::check('clave-original', $user->fresh()->password));
    }

    public function test_password_can_be_set_and_must_be_confirmed(): void
    {
        $user = $this->user();

        $this->editAs($user, $user)
            ->fillForm(['password' => 'clave-nueva', 'password_confirmation' => 'otra-clave'])
            ->call('save')->assertHasFormErrors(['password'])
            ->fillForm(['password' => 'clave-nueva', 'password_confirmation' => 'clave-nueva'])
            ->call('save')->assertHasNoFormErrors()
            ->assertFormSet(['password' => null]);

        $this->assertTrue(Hash::check('clave-nueva', $user->fresh()->password));
        $this->assertSame($user->fresh()->password, session('password_hash_web'));
    }

    public function test_login_links_to_password_reset(): void
    {
        $this->get(route('filament.admin.auth.login'))->assertOk()
            ->assertSee(route('filament.admin.auth.password-reset.request'));
        $this->get(route('filament.admin.auth.password-reset.request'))->assertOk();
    }

    public function test_user_can_reset_a_forgotten_password(): void
    {
        Notification::fake();
        $user = $this->user();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $user->email])->call('request')->assertNotified('Solicitud recibida');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;
            $this->get($notification->url)->assertOk();

            return true;
        });

        Livewire::test(ResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->fillForm(['password' => 'clave-nueva', 'passwordConfirmation' => 'clave-nueva'])
            ->call('resetPassword')->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('clave-nueva', $user->fresh()->password));
    }

    public function test_reset_mail_is_in_spanish_even_if_the_app_locale_is_english(): void
    {
        app()->setLocale('en');
        config(['mail.default' => 'array', 'queue.default' => 'sync']);
        $user = $this->user();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $user->email])->call('request');

        $mail = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

        $this->assertSame('Restablecer contraseña', $mail->getSubject());
        foreach (['¡Hola!', 'Recibes este correo', 'Este enlace expirará en 60 minutos', 'Saludos,', 'Si tienes problemas'] as $text) {
            $this->assertStringContainsString($text, $mail->getHtmlBody());
        }
        $this->assertStringNotContainsString('Reset Password', $mail->getHtmlBody());
    }

    public function test_accounts_without_password_or_unknown_get_the_same_answer_and_no_mail(): void
    {
        Notification::fake();
        $this->user(['password' => null]);

        foreach (['ana@example.com', 'nadie@example.com'] as $email) {
            Livewire::test(RequestPasswordReset::class)
                ->fillForm(['email' => $email])->call('request')->assertNotified('Solicitud recibida');
        }

        Notification::assertNothingSent();
    }
}
