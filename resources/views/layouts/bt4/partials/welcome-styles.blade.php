<link href="{{ asset('css/cu.min.css') }}" rel="stylesheet">
<style>
    .wl-hero { margin: 2rem 0 2rem; text-align: center; }
    .wl-hero h1 { font-family: Sans-serif; font-weight: 200; color: #006fb3; font-size: 2.4rem; margin-bottom: 1rem; }
    .wl-bar { display: flex; max-width: 600px; margin: 0 auto; height: 6px; border-radius: 3px; overflow: hidden; }
    .wl-bar span:first-child { flex: 1; background: #006fb3; }
    .wl-bar span:last-child { flex: 1; background: #fe6565; }
    .wl-hero p { margin: 1.25rem 0 0; color: #6c757d; }
    .wl-hero h1 { animation: wl-fade-up .7s .2s both; }
    .wl-bar { animation: wl-fade-up .5s .35s both; }
    .wl-bar span:first-child { transform-origin: right; animation: wl-grow .9s .5s cubic-bezier(.2,.8,.2,1) both; }
    .wl-bar span:last-child { transform-origin: left; animation: wl-grow .9s .5s cubic-bezier(.2,.8,.2,1) both; }
    .wl-hero p { animation: wl-fade-up .7s .6s both; }
    .wl-card { animation: wl-fade-up .7s .8s both; }
    .wl-tile { animation: wl-fade-up .5s both; }
    .wl-tile:nth-child(1){animation-delay:.9s} .wl-tile:nth-child(2){animation-delay:1s} .wl-tile:nth-child(3){animation-delay:1.1s}
    .wl-tile:nth-child(4){animation-delay:1.2s} .wl-tile:nth-child(5){animation-delay:1.3s} .wl-tile:nth-child(6){animation-delay:1.4s}
    @keyframes wl-pop { from { opacity: 0; transform: scale(.6) rotate(-6deg); } to { opacity: 1; transform: none; } }
    @keyframes wl-float { 50% { transform: translateY(-6px); } }
    @keyframes wl-fade-up { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }
    @keyframes wl-grow { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    @media (prefers-reduced-motion: reduce) { .wl-hero *, .wl-card, .wl-tile { animation: none !important; } }
    .wl-card {
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 .25rem 1.25rem rgba(0, 0, 0, .08);
        height: 100%;
    }
    .wl-card .card-title { font-weight: 700; color: #1b3a6b; }
    .wl-section-title {
        font-size: .75rem; font-weight: 700; letter-spacing: .08em;
        text-transform: uppercase; color: #6c757d; margin-bottom: .75rem;
    }
    .wl-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: .75rem; }
    .wl-tile {
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        padding: 1rem .5rem; border-radius: .75rem; text-align: center;
        background: #f1f5f9; color: #1b3a6b; font-weight: 600; font-size: .9rem;
        text-decoration: none; transition: transform .15s, box-shadow .15s, background .15s;
    }
    .wl-tile i { font-size: 1.5rem; margin-bottom: .4rem; color: #006fb3; }
    .wl-tile:hover { transform: translateY(-3px); background: #fff; box-shadow: 0 .5rem 1rem rgba(0,0,0,.12); color: #006fb3; text-decoration: none; }
    .wl-tiles-col { grid-template-columns: 1fr; }
    .wl-tiles-col .wl-tile { flex-direction: row; justify-content: flex-start; text-align: left; padding: .9rem 1rem; position: relative; gap: 1rem; }
    .wl-tiles-col .wl-tile i, .wl-tiles-col .wl-tile svg { margin: 0; width: 1.5rem; text-align: center; flex-shrink: 0; }
    .wl-badge-new {
        margin-left: auto; padding: .15rem .55rem; border-radius: 2rem;
        background: linear-gradient(135deg, #ff7a7a, #e8333a); color: #fff;
        font-size: .65rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
        box-shadow: 0 0 0 0 rgba(232, 51, 58, .6); animation: wl-pulse 2s infinite;
    }
    @keyframes wl-pulse { 70% { box-shadow: 0 0 0 8px rgba(232, 51, 58, 0); } 100% { box-shadow: 0 0 0 0 rgba(232, 51, 58, 0); } }
    @media (prefers-reduced-motion: reduce) { .wl-badge-new { animation: none; } }
    .wl-systems { display: flex; flex-direction: column; gap: .5rem; }
    .wl-sys { display: flex; align-items: center; gap: 1rem; padding: .6rem .85rem; border-radius: .75rem; background: #f1f5f9; color: #1b3a6b; font-weight: 600; text-decoration: none; transition: transform .15s, box-shadow .15s, background .15s; animation: wl-fade-up .5s both; }
    .wl-sys:nth-child(1){animation-delay:.9s} .wl-sys:nth-child(2){animation-delay:1s} .wl-sys:nth-child(3){animation-delay:1.1s}
    .wl-sys:nth-child(4){animation-delay:1.2s} .wl-sys:nth-child(5){animation-delay:1.3s} .wl-sys:nth-child(6){animation-delay:1.4s}
    .wl-sys-ico { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 2.25rem; height: 2.25rem; border-radius: .6rem; background: #006fb3; color: #fff; }
    .wl-sys-name { flex: 1; }
    .wl-sys-go { color: #adb5bd; transition: transform .15s, color .15s; }
    .wl-sys:hover { background: #fff; box-shadow: 0 .4rem .9rem rgba(0,0,0,.12); color: #006fb3; text-decoration: none; transform: translateX(3px); }
    .wl-sys:hover .wl-sys-go { color: #fe6565; transform: translateX(4px); }
    .wl-sys.current { background: #e6f2fa; border: 1px solid #b7d9ee; pointer-events: none; }
    .wl-sys-here { font-size: .65rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #006fb3; }
    @media (prefers-reduced-motion: reduce) { .wl-sys { animation: none; } }
    .wl-tile.active { background: #006fb3; color: #fff; pointer-events: none; }
    .wl-tile.active i { color: #fff; }
    .wl-link { display: block; padding: .4rem 0; color: #343a40; }
    .wl-link i { color: #006fb3; }
    .wl-ext-badge {
        display: inline-flex; align-items: center; gap: .5rem; margin-top: 1.1rem; padding: .4rem 1.1rem;
        border-radius: 2rem; font-size: .8rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
        color: #fff; background: linear-gradient(135deg, #006fb3, #1b3a6b);
        box-shadow: 0 .3rem .8rem rgba(0, 111, 179, .35); animation: wl-fade-up .6s .55s both;
    }
    .wl-ext-badge i, .wl-ext-badge svg { color: #fe6565; }
    @media (prefers-reduced-motion: reduce) { .wl-ext-badge { animation: none; } }
    .wl-tile.wl-static { pointer-events: none; cursor: default; }
</style>
