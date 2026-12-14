{{-- Contenido del paso a paso del 2FA, sin depender de Bootstrap ni de Tailwind (lo usan el login clásico y el de Filament) --}}
@once
<style>
    .tf-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 1.25rem; text-align: center; margin: 1rem 0; }
    .tf-step svg { display: block; margin: 0 auto; max-width: 100%; height: auto; }
    .tf-step-title { margin: .5rem 0 .25rem; font-size: 1rem; font-weight: 600; }
    .tf-badge { display: inline-block; min-width: 1.4rem; padding: .1rem .4rem; border-radius: 1rem; background: #0d6efd; color: #fff; font-size: .8rem; font-weight: 700; }
    .tf-small { margin: 0; font-size: .85rem; }
    .tf-hr { margin: 1rem 0; border: 0; border-top: 1px solid rgba(128, 128, 128, .35); }
    .tf-heading { margin: .75rem 0 .25rem; font-size: 1rem; font-weight: 600; }
    .tf-list { padding-left: 1.25rem; list-style: disc; display: flex; flex-direction: column; gap: .25rem; }
</style>
@endonce

<p>
    Es un segundo candado para tu cuenta: además de tu contraseña, necesitas un código de 6 dígitos
    que cambia cada 30 segundos y que solo aparece en tu teléfono.
    La aplicación es <strong>gratuita</strong> y funciona <strong>sin internet</strong>.
</p>

<div class="tf-steps">
    {{-- Paso 1 --}}
    <div class="tf-step">
        <svg viewBox="0 0 160 120" width="160" height="120" role="img" aria-label="Teléfono con tienda de aplicaciones">
            <rect x="50" y="6" width="60" height="108" rx="9" fill="#fff" stroke="#6c757d" stroke-width="3"/>
            <rect x="56" y="18" width="48" height="80" rx="3" fill="#e9f3ff"/>
            <circle cx="80" cy="46" r="14" fill="#4285f4"/>
            <path d="M80 36 v10 l7 5" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round"/>
            <rect x="64" y="68" width="32" height="6" rx="3" fill="#4285f4"/>
            <rect x="68" y="80" width="24" height="5" rx="2.5" fill="#adb5bd"/>
            <circle cx="80" cy="106" r="3" fill="#6c757d"/>
        </svg>
        <h6 class="tf-step-title"><span class="tf-badge">1</span> Instala la aplicación</h6>
        <p class="tf-small">
            En tu teléfono, descarga <strong>Google Authenticator</strong> desde Play Store o App Store.
            También sirve Microsoft Authenticator.
        </p>
    </div>

    {{-- Paso 2 --}}
    <div class="tf-step">
        <svg viewBox="0 0 160 120" width="160" height="120" role="img" aria-label="Escanear código QR con el teléfono">
            <rect x="8" y="14" width="76" height="76" rx="4" fill="#fff" stroke="#6c757d" stroke-width="2"/>
            <g fill="#212529">
                <rect x="16" y="22" width="22" height="22"/><rect x="20" y="26" width="14" height="14" fill="#fff"/><rect x="24" y="30" width="6" height="6"/>
                <rect x="54" y="22" width="22" height="22"/><rect x="58" y="26" width="14" height="14" fill="#fff"/><rect x="62" y="30" width="6" height="6"/>
                <rect x="16" y="60" width="22" height="22"/><rect x="20" y="64" width="14" height="14" fill="#fff"/><rect x="24" y="68" width="6" height="6"/>
                <rect x="44" y="50" width="6" height="6"/><rect x="54" y="52" width="8" height="6"/><rect x="66" y="50" width="8" height="8"/>
                <rect x="46" y="62" width="8" height="6"/><rect x="58" y="64" width="6" height="10"/><rect x="68" y="66" width="8" height="8"/>
                <rect x="46" y="76" width="10" height="6"/><rect x="62" y="78" width="12" height="4"/>
            </g>
            <rect x="104" y="30" width="46" height="84" rx="8" fill="#fff" stroke="#6c757d" stroke-width="3"/>
            <rect x="109" y="40" width="36" height="58" rx="2" fill="#e9f3ff"/>
            <path d="M114 52 h8 M114 52 v8 M140 52 h-8 M140 52 v8 M114 86 h8 M114 86 v-8 M140 86 h-8 M140 86 v-8" stroke="#28a745" stroke-width="3" fill="none" stroke-linecap="round"/>
            <line x1="112" y1="69" x2="142" y2="69" stroke="#dc3545" stroke-width="2"/>
        </svg>
        <h6 class="tf-step-title"><span class="tf-badge">2</span> Escanea el código QR</h6>
        <p class="tf-small">
            Inicia sesión con tu RUN y contraseña. La primera vez verás un <strong>código QR</strong>.
            En la app toca <strong>«+»</strong> y escanéalo. Si no puedes, ingresa la clave que aparece bajo el QR.
        </p>
    </div>

    {{-- Paso 3 --}}
    <div class="tf-step">
        <svg viewBox="0 0 160 120" width="160" height="120" role="img" aria-label="Código de seis dígitos en la aplicación">
            <rect x="50" y="6" width="60" height="108" rx="9" fill="#fff" stroke="#6c757d" stroke-width="3"/>
            <rect x="56" y="18" width="48" height="80" rx="3" fill="#e9f3ff"/>
            <text x="80" y="36" font-family="Arial" font-size="7" text-anchor="middle" fill="#495057">iOnline</text>
            <text x="80" y="62" font-family="Arial" font-size="15" font-weight="bold" text-anchor="middle" fill="#212529" letter-spacing="1">482 913</text>
            <rect x="62" y="72" width="36" height="5" rx="2.5" fill="#dee2e6"/>
            <rect x="62" y="72" width="22" height="5" rx="2.5" fill="#4285f4"/>
            <circle cx="80" cy="106" r="3" fill="#6c757d"/>
        </svg>
        <h6 class="tf-step-title"><span class="tf-badge">3</span> Ingresa el código de 6 dígitos</h6>
        <p class="tf-small">
            Escribe en la pantalla el código que muestra la app y presiona <strong>Activar y continuar</strong>.
            El código cambia cada 30 segundos.
        </p>
    </div>

    {{-- Paso 4 --}}
    <div class="tf-step">
        <svg viewBox="0 0 160 120" width="160" height="120" role="img" aria-label="Códigos de recuperación">
            <rect x="30" y="10" width="100" height="100" rx="6" fill="#fff" stroke="#6c757d" stroke-width="2"/>
            <g font-family="monospace" font-size="9" fill="#212529">
                <text x="42" y="32">k3v9d-x82pq</text>
                <text x="42" y="48">m7t2n-b4wzr</text>
                <text x="42" y="64">h5c8j-q1ysa</text>
                <text x="42" y="80">p6f4e-u9ldo</text>
            </g>
            <path d="M96 84 l8 8 l16 -18" stroke="#28a745" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <h6 class="tf-step-title"><span class="tf-badge">4</span> Guarda tus códigos de recuperación</h6>
        <p class="tf-small">
            Al terminar verás 8 códigos de un solo uso. <strong>Guárdalos o imprímelos</strong>: no se
            vuelven a mostrar y sirven si pierdes tu teléfono.
        </p>
    </div>
</div>

<hr class="tf-hr">

<h6 class="tf-heading"><i class="fas fa-sign-in-alt text-success"></i> Tus próximos ingresos</h6>
<p class="mb-3">
    RUN y contraseña, y luego el código de 6 dígitos de la aplicación.
    Si ingresas con <strong>Clave Única</strong>, nada cambia.
</p>

<h6 class="tf-heading"><i class="fas fa-exclamation-triangle text-warning"></i> Si algo falla</h6>
<ul class="tf-small tf-list">
    <li>
        <strong>El código siempre dice inválido:</strong> activa la hora automática de tu teléfono
        (Ajustes → Fecha y hora).
    </li>
    <li>
        <strong>Perdiste o cambiaste de teléfono:</strong> en el campo del código escribe uno de tus
        códigos de recuperación (formato <code>xxxxx-xxxxx</code>).
    </li>
    <li>
        <strong>No tienes tus códigos de recuperación:</strong> contacta a soporte TIC
        (<a href="mailto:soporte.sst@redsalud.gob.cl">soporte.sst@redsalud.gob.cl</a>)
        para restablecer tu verificación.
    </li>
</ul>
