<style>
    .navbar-brand { position: relative; z-index: 1040; }
    .nav-logo-overflow {
        height: 76px; width: auto;
        margin: -4px 0 -34px;
        position: relative; left: -1.25rem;
        display: block;
        background: #fff;
        border: 4px solid #fff;
        border-radius: .5rem;
        box-shadow: 0 .4rem 1rem rgba(0, 0, 0, .3);
        animation: nav-logo-drop .8s cubic-bezier(.3, 1.5, .5, 1) both;
        transition: transform .25s, box-shadow .25s;
    }
    .nav-logo-overflow:hover { transform: translateY(3px) scale(1.06) rotate(-1.5deg); box-shadow: 0 .7rem 1.4rem rgba(0, 0, 0, .35); }
    /* deja aire bajo el nav para que el logo no tape los títulos */
    body:has(.nav-logo-overflow) main { padding-top: 3rem !important; }
    @keyframes nav-logo-drop { from { opacity: 0; transform: translateY(-40px) scale(.8); } to { opacity: 1; transform: none; } }
    @media (max-width: 767.98px) { .nav-logo-overflow { height: 56px; margin-bottom: -16px; left: -.5rem; } }
    @media (prefers-reduced-motion: reduce) { .nav-logo-overflow { animation: none; transition: none; } }
</style>
