@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - api.2g.be</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        :root { color-scheme: dark; --bg: #18191d; --panel: #1f2024; --field: #26272c; --border: #33353b; --text: #e4e5e7; --muted: #9a9ca3; --accent: #8ea4ff; --active: #27365f; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 500 16px/1.6 Nunito, system-ui, sans-serif; }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        h1, h2 { line-height: 1.3; font-weight: 700; }
        h1 { font-size: 1.6rem; margin: 0 0 .75rem; }
        h2 { font-size: 1.2rem; margin: 0 0 .25rem; }
        p { margin: 0 0 1rem; }
        .lead { font-size: 1.15rem; }
        .muted { color: var(--muted); font-size: .95rem; }

        .sidebar { position: fixed; inset: 0 auto 0 0; width: 240px; padding: 1.5rem 1rem; background: var(--panel); border-right: 1px solid var(--border); }
        .logo { display: block; padding: 0 .75rem 1.5rem; font-size: 1.5rem; font-weight: 800; color: var(--text); }
        .logo:hover { text-decoration: none; }
        nav a, nav button { display: flex; align-items: center; gap: .75rem; padding: .55rem .75rem; margin-bottom: .15rem; border-radius: 8px; color: var(--text); font-size: 1.05rem; }
        nav a:hover, nav button:hover { background: var(--field); text-decoration: none; }
        nav a[aria-current] { background: var(--active); color: var(--accent); }
        nav svg { width: 20px; height: 20px; flex: none; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .account { padding: 1rem .75rem 0; margin: 0; overflow-wrap: anywhere; }
        main { margin-left: 240px; padding: 2.5rem 2rem 4rem; }

        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(24rem, 100%), 1fr)); gap: 1rem; align-items: start; margin: 1.5rem 0; }
        .grid.even { align-items: stretch; }
        .card { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; padding: 1.25rem 1.4rem; }
        .card + .muted { margin-top: 1rem; }
        .even > .card { display: flex; flex-direction: column; }
        .even > .card > .button, .even > .card > button { margin-top: auto; align-self: start; }
        section.card { margin-bottom: 1rem; }
        .parameters { margin-bottom: 1.25rem; }
        .parameters summary .muted { font-weight: 500; margin-left: .4rem; }
        dl, dd { margin: 0; }
        .options { display: grid; grid-template-columns: max-content 1fr; }
        .options > dt, .options > dd { border-top: 1px solid var(--border); padding: .85rem 0; }
        .options > dt { padding-right: 1.5rem; }
        .options > dt code { color: var(--accent); }
        .options p { margin: 0 0 .5rem; }
        .options p:last-child { margin: 0; }
        .values { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(26rem, 100%), 1fr)); gap: .35rem 2rem; margin: .75rem 0; }
        .values div { display: grid; grid-template-columns: 6.5rem 1fr; align-items: baseline; }
        .values dd { color: var(--muted); font-size: .95rem; }
        .row { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem 1rem; }
        .row + .row { border-top: 1px solid var(--border); margin-top: .75rem; padding-top: .75rem; }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .badge { font-size: .8rem; font-weight: 700; color: var(--accent); background: var(--active); border-radius: 1rem; padding: .1rem .7rem; }

        .button, button { display: inline-block; padding: .55rem 1.3rem; border: 1px solid var(--accent); border-radius: 8px; background: var(--accent); color: #111; font: inherit; font-weight: 700; cursor: pointer; }
        .button:hover, button:hover { background: #a9b9ff; text-decoration: none; }
        nav button { width: 100%; border: 0; background: none; font-weight: 500; }
        .plain { background: var(--field); border-color: var(--border); color: var(--text); }
        .plain:hover { background: var(--border); }
        :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        .message { padding: .75rem 1rem; border-radius: 8px; background: var(--active); margin-bottom: 1.5rem; }
        .warning { display: flex; align-items: center; gap: .7rem; font-size: .9rem; padding: .65rem .8rem; border: 1px solid #a87414; border-radius: 8px; background: #33270f; color: #ffd58a; }
        .warning svg { flex: none; }
        code { font: .9rem ui-monospace, SFMono-Regular, Menlo, monospace; background: var(--field); border-radius: 6px; padding: .15rem .4rem; overflow-wrap: anywhere; }
        .block { display: block; padding: .65rem .9rem; margin: 0 0 1rem; }

        summary { cursor: pointer; font-weight: 700; }
        details[open] summary { margin-bottom: .75rem; }
        label.field { display: block; font-weight: 700; margin-bottom: 1rem; }
        select, input[type=search] { display: block; width: 100%; font: inherit; padding: .55rem .8rem; margin-top: .25rem; border: 2px solid transparent; border-radius: 8px; background: var(--field); color: inherit; }
        select:focus, input[type=search]:focus { outline: none; border-color: var(--accent); }
        input { accent-color: var(--accent); }
        .channels { max-height: 24rem; overflow-y: auto; border: 1px solid var(--border); border-radius: 8px; margin: .75rem 0 1rem; padding: .35rem; }
        .channels label { display: flex; gap: .6rem; padding: .4rem .5rem; border-radius: 6px; cursor: pointer; }
        .channels label:hover { background: var(--field); }
        #all { display: inline-flex; gap: .6rem; margin: .75rem 0 0 .85rem; font-weight: 700; cursor: pointer; }
        #all + .channels { margin-top: .4rem; }
        dialog { width: min(36rem, calc(100vw - 2rem)); border: 1px solid var(--border); border-radius: 8px; padding: 1.5rem; background: var(--panel); color: var(--text); }
        dialog::backdrop { background: #000a; }
        [hidden] { display: none !important; }

        @media (max-width: 800px) {
            .sidebar { position: static; width: auto; border-right: 0; border-bottom: 1px solid var(--border); padding: 1rem; }
            .logo { padding-bottom: .75rem; }
            nav { display: flex; flex-wrap: wrap; gap: .25rem; }
            nav a, nav button { font-size: .95rem; margin: 0; }
            .account { display: none; }
            .options { grid-template-columns: 1fr; }
            .options > dt { padding-bottom: 0; }
            .options > dd { border: 0; padding-top: .4rem; }
            main { margin-left: 0; padding: 1.5rem 1rem 3rem; }
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <a class="logo" href="{{ route('home') }}">api.2g.be</a>
    <nav>
        <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 17 6-6-6-6M12 19h8"/></svg>Endpoints
        </a>
        @auth
            <a href="{{ route('channels') }}" @if (request()->routeIs('channels')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="m17 2-5 5-5-5"/></svg>My channels
            </a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Log out
                </button>
            </form>
        @else
            <a href="{{ route('connect') }}" @if (request()->routeIs('connect')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>Connect
            </a>
        @endauth
        <a href="mailto:hi@gerhard.dev">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>Contact
        </a>
    </nav>
    @auth
        <p class="account muted">Logged in as {{ auth()->user()->display_name }}</p>
    @endauth
</aside>
<main>
    @if (session('message'))
        <p class="message" role="status">{{ session('message') }}</p>
    @endif

    @if (auth()->user() && auth()->user()->refresh_token === null)
        <p class="message" role="alert">Twitch no longer accepts your login, so your commands are paused. <a href="{{ route('connect') }}">Log in again</a>, your tokens stay the same.</p>
    @endif

    {{ $slot }}
</main>
</body>
</html>
