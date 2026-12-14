{{--
    Botón "ver contraseña". Estilos y script se cargan una sola vez por página.
    Uso: envolver el input en <div class="password-field"> y agregar después de él:
         @include('auth.partials.password-toggle')
--}}
@once
    <style>
        .password-field {
            position: relative;
        }
        .password-field .form-control {
            padding-right: 2.75rem;
        }
        .password-field .password-toggle {
            position: absolute;
            top: 0;
            right: 0;
            width: 2.75rem;
            height: calc(1.5em + .75rem + 2px);
            padding: 0;
            border: 0;
            background: transparent;
            color: #6c757d;
            cursor: pointer;
        }
        .password-field .password-toggle svg {
            width: 1.15rem;
            height: 1.15rem;
            vertical-align: middle;
        }
        .password-field .password-toggle:hover,
        .password-field .password-toggle:focus {
            color: #212529;
            outline: none;
        }
        /* El ícono de error de Bootstrap queda a la derecha: se corre el botón */
        .password-field .form-control.is-invalid ~ .password-toggle {
            right: 1.75rem;
        }
    </style>

    <script>
        document.addEventListener('click', function (event) {
            var button = event.target.closest('.password-toggle');
            if (!button) return;

            var input = button.closest('.password-field').querySelector('input');
            var show = input.type === 'password';

            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            button.setAttribute('title', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            button.querySelector('.icon-show').style.display = show ? 'none' : '';
            button.querySelector('.icon-hide').style.display = show ? '' : 'none';
            input.focus();
        });
    </script>
@endonce

<button type="button" class="password-toggle" aria-pressed="false" aria-label="Mostrar contraseña" title="Mostrar contraseña">
    {{-- SVG en línea: no depende de la fuente de íconos --}}
    <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>
    </svg>
    <svg class="icon-hide" style="display:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19C5 19 1 12 1 12a18.5 18.5 0 0 1 5.06-5.94"/>
        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>
    </svg>
</button>
