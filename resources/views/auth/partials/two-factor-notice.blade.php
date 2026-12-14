{{--
    Aviso del doble factor (2FA) para el login con RUN y contraseña.
    Variable: $bs = '4' (Bootstrap 4) o '5' (Bootstrap 5).
--}}
@php
    $bs = $bs ?? '4';
    $dataToggle = $bs === '5' ? 'data-bs-toggle' : 'data-toggle';
    $dataTarget = $bs === '5' ? 'data-bs-target' : 'data-target';
    $dataDismiss = $bs === '5' ? 'data-bs-dismiss' : 'data-dismiss';
@endphp

@if($card ?? false)
<div class="card wl-card">
    <div class="card-body text-center">
        <h4 class="card-title mb-1"><i class="fas fa-shield-alt"></i> Verificación en dos pasos (2FA)</h4>
        <p class="text-muted text-center small mb-3">Próximamente: inicio de sesión con verificación en dos pasos (2FA).</p>
        <button type="button" class="btn btn-sm btn-info" {{ $dataToggle }}="modal" {{ $dataTarget }}="#twoFactorHelpModal">
            <i class="fas fa-question-circle"></i> ¿Cómo funciona? Ver paso a paso
        </button>
    </div>
</div>
@else
<div class="alert alert-info mt-3 mb-0 text-center" role="alert">
    <p class="mb-2">
        <i class="fas fa-shield-alt"></i>
        <strong>Próximamente: inicio de sesión con verificación en dos pasos (2FA).</strong>
    </p>
    <div class="text-center">
        <button type="button" class="btn btn-sm btn-info" {{ $dataToggle }}="modal" {{ $dataTarget }}="#twoFactorHelpModal">
            <i class="fas fa-question-circle"></i> ¿Cómo funciona? Ver paso a paso
        </button>
    </div>
</div>
@endif

<div class="modal fade" id="twoFactorHelpModal" tabindex="-1" role="dialog" aria-labelledby="twoFactorHelpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="twoFactorHelpModalLabel">
                    <i class="fas fa-shield-alt"></i> Verificación en dos pasos: paso a paso
                </h5>
                @if($bs === '5')
                    <button type="button" class="btn-close btn-close-white" {{ $dataDismiss }}="modal" aria-label="Cerrar"></button>
                @else
                    <button type="button" class="close text-white" {{ $dataDismiss }}="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                @endif
            </div>

            <div class="modal-body">
                @include('auth.partials.two-factor-steps')
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" {{ $dataDismiss }}="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
