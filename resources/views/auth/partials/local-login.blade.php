{{--
    Ingreso con cuenta del sistema (RUN y contraseña + 2FA), separado de Clave Única.
    Variable: $bs = '4' (Bootstrap 4) o '5' (Bootstrap 5).
--}}
@php($bs = $bs ?? '4')

<style>
    .local-login-divider {
        display: flex;
        align-items: center;
        margin: 1.75rem 0 1.25rem;
        color: #495057;
    }
    .local-login-divider::before,
    .local-login-divider::after {
        content: '';
        flex: 1;
        border-top: 2px solid #adb5bd;
    }
    .local-login-divider span {
        padding: .25rem .9rem;
        margin: 0 .75rem;
        border: 2px solid #adb5bd;
        border-radius: 2rem;
        background: #fff;
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        text-align: center;
    }
    .local-login-panel {
        padding: 1.25rem;
        border: 1px solid #dee2e6;
        border-top: 4px solid #6c757d;
        border-radius: .5rem;
        background: #f8f9fa;
    }
    .local-login-panel .local-login-title {
        margin-bottom: 1rem;
        font-size: 1rem;
        font-weight: 700;
        text-align: center;
        color: #343a40;
    }
    .local-login-panel label {
        margin-bottom: .25rem;
        font-weight: 600;
        font-size: .875rem;
    }
    .local-login-panel label i {
        width: 1.1rem;
        color: #6c757d;
    }
</style>

<div class="local-login-divider" role="separator" aria-label="o">
    <span>{{ $dividerText ?? 'o ingresa con tu cuenta del sistema' }}</span>
</div>

<div class="local-login-panel">
    <p class="small text-muted text-center mb-3">
        El acceso con cuenta del sistema se realiza desde el panel de UniSalud.
    </p>
    <a href="{{ route('filament.admin.auth.login') }}" class="btn btn-secondary w-100">
        <i class="fas fa-sign-in-alt"></i> {{ __('Ir al inicio de sesión') }}
    </a>
</div>
