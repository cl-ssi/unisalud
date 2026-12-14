<div class="wl-hero">
    <h1>UniSalud - {{ env('APP_SS') }}</h1>
    <div class="wl-bar"><span></span><span></span></div>
    @if($external ?? false)
        <span class="wl-ext-badge"><i class="fas fa-user-friends"></i> Acceso para personas externas</span>
    @endif
    @unless($external ?? false)
    <p>Bienvenido al portal para la comunidad del Servicio de Salud de Tarapacá.</p>
    @endunless
</div>

<div class="row">
    <div class="col-lg-4 mb-4 order-1 order-lg-2">
        <div class="card wl-card">
            <div class="card-body text-center">
                <h4 class="card-title mb-1">Ingreso al sistema</h4>
                <p class="text-muted text-center small mb-4">Utilizando tu Clave Única.</p>
                <a class="btn-cu btn-m btn-color-estandar d-block mx-auto"
                    href="{{ $cuUrl ?? route('socialite.auth.redirect', 'claveunica') }}"
                    title="Este es el botón Iniciar sesión de ClaveÚnica">
                    <span class="cl-claveunica"></span>
                    <span class="texto">Iniciar sesión</span>
                </a>
                <div class="text-left">
                    @include('auth.partials.local-login', ['bs' => '4', 'autofocus' => $autofocus ?? false, 'dividerText' => $dividerText ?? null, 'showTwoFactorNotice' => false])
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-4 order-2 order-lg-1">
        <div class="card wl-card">
            <div class="card-body">
                <h4 class="card-title mb-1 text-center">Portal de sistemas</h4>
                <p class="text-muted text-center small mb-4">Accede a las plataformas del Servicio de Salud desde un solo lugar.</p>
                <div class="wl-systems">
                    <a href="https://i.saludtarapaca.gob.cl" class="wl-sys"><span class="wl-sys-ico"><i class="fas fa-desktop"></i></span><span class="wl-sys-name">iOnline</span><i class="fas fa-arrow-right wl-sys-go"></i></a>
                    <a href="https://i.saludtarapaca.gob.cl/login/external" class="wl-sys"><span class="wl-sys-ico"><i class="fas fa-desktop"></i></span><span class="wl-sys-name">Externos</span><i class="fas fa-arrow-right wl-sys-go"></i></a>
                    <a href="https://neo.saludtarapaca.gob.cl" class="wl-sys"><span class="wl-sys-ico"><i class="fas fa-desktop"></i></span><span class="wl-sys-name">NeoSalud</span><i class="fas fa-arrow-right wl-sys-go"></i></a>
                    <a href="{{ url('/') }}" class="wl-sys current"><span class="wl-sys-ico"><i class="fas fa-desktop"></i></span><span class="wl-sys-name">UniSalud</span><span class="wl-sys-here">Estás aquí</span></a>
                    <a href="https://esmeralda.saludtarapaca.gob.cl" class="wl-sys"><span class="wl-sys-ico"><i class="fas fa-desktop"></i></span><span class="wl-sys-name">Esmeralda</span><i class="fas fa-arrow-right wl-sys-go"></i></a>
                    <a href="https://siremx.saludtarapaca.gob.cl" class="wl-sys"><span class="wl-sys-ico"><i class="fas fa-desktop"></i></span><span class="wl-sys-name">Siremx</span><i class="fas fa-arrow-right wl-sys-go"></i></a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-4 order-3">
        <div class="card wl-card">
            <div class="card-body">
                @if($external ?? false)
                <h4 class="card-title mb-1 text-center">Qué puedes encontrar aquí</h4>
                <p class="text-muted text-center small mb-4">Servicios disponibles para personas externas una vez que inicies sesión.</p>
                <div class="wl-tiles wl-tiles-col">
                    <div class="wl-tile wl-static"><i class="fas fa-user-plus"></i>Staff de Reemplazo</div>
                    <div class="wl-tile wl-static"><i class="fas fa-clipboard-check"></i>Test de Idoneidad</div>
                </div>
                @else
                <h4 class="card-title mb-1 text-center">Visita además</h4>
                <p class="text-muted text-center small mb-4">Conoce más sobre el Servicio de Salud Tarapacá, sin necesidad de iniciar sesión.</p>
                <div class="wl-tiles wl-tiles-col">
                    <a href="https://sstarapaca.redsalud.gob.cl/" class="wl-tile" target="_blank" rel="noopener"><i class="fas fa-globe"></i>Web Servicio de Salud Tarapacá</a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Aviso 2FA en una fila independiente, bajo las tres columnas --}}
<div class="row mb-4">
    <div class="col-12">
        @include('auth.partials.two-factor-notice', ['bs' => '4', 'card' => true])
    </div>
</div>
