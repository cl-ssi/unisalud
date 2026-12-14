@include('layouts.partials.nav-guest-logo')
<nav class="navbar navbar-expand-md navbar-dark shadow-sm bg-nav-gobierno">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">
            <img class="nav-logo-overflow" src="{{ asset('images/Logo Servicio de Salud Tarapacá - RGB.png') }}"
                alt="Servicio de Salud Tarapacá">
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav mr-auto"></ul>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('filament.admin.auth.login') }}">{{ __('Iniciar Sesión') }}</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
