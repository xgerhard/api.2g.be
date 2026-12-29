@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - api.2g.be</title>
    <style>
        :root { color-scheme: light dark; --bg: light-dark(#f6f5f9, #151419); --card: light-dark(#fff, #1f1e25); --text: light-dark(#1d1b24, #ecebf1); --muted: light-dark(#625e70, #a5a1b3); --line: light-dark(#dcd9e4, #37353f); --accent: #6d3fd1; --accent-text: light-dark(#5b30b8, #bda2ff); }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.55 system-ui, sans-serif; }
        header, main { max-width: 46rem; margin: 0 auto; padding: 1rem; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        header a { color: inherit; text-decoration: none; }
        header .name { font-weight: 700; }
        main { padding-bottom: 4rem; }
        h1 { font-size: 1.75rem; line-height: 1.2; margin: 1.25rem 0 .5rem; }
        h2 { font-size: 1.15rem; margin: 0 0 .25rem; }
        p { margin: 0 0 .75rem; }
        a { color: var(--accent-text); }
        .muted { color: var(--muted); font-size: .925rem; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: .6rem; padding: 1rem 1.15rem; margin: 0 0 .75rem; }
        .row { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem 1rem; }
        .row + .row { border-top: 1px solid var(--line); margin-top: .75rem; padding-top: .75rem; }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: .75rem; margin: 1.25rem 0; }
        .choices .card { display: flex; flex-direction: column; margin: 0; }
        .choices .button { margin-top: auto; align-self: start; }
        .button, button { display: inline-block; font: inherit; font-weight: 600; padding: .45rem .95rem; border: 1px solid var(--accent); border-radius: .4rem; background: var(--accent); color: #fff; text-decoration: none; cursor: pointer; }
        .plain, header .plain { background: transparent; color: var(--accent-text); border-color: var(--line); }
        :focus-visible { outline: 3px solid var(--accent-text); outline-offset: 2px; }
        .badge { font-size: .8rem; color: var(--muted); border: 1px solid var(--line); border-radius: 1rem; padding: .05rem .6rem; }
        .message { padding: .75rem 1rem; border-left: 4px solid var(--accent); background: var(--card); margin: 1.25rem 0; }
        .warning { display: flex; align-items: center; gap: .7rem; font-size: .9rem; padding: .65rem .8rem; border: 1px solid light-dark(#d99a1c, #a87414); border-radius: .4rem; background: light-dark(#fff4d9, #33270f); color: light-dark(#6b4300, #ffd58a); }
        .warning svg { flex: none; }
        code { font-size: .85rem; overflow-wrap: anywhere; }
        .block { display: block; padding: .6rem .75rem; margin: .6rem 0; border-radius: .35rem; background: var(--bg); }
        summary { cursor: pointer; }
        label.field { display: block; font-weight: 600; margin-bottom: .85rem; }
        select, input[type=search] { display: block; width: 100%; font: inherit; padding: .45rem .65rem; margin-top: .25rem; border: 1px solid var(--line); border-radius: .4rem; background: var(--bg); color: inherit; }
        input { accent-color: var(--accent); }
        .channels { max-height: 20rem; overflow-y: auto; border: 1px solid var(--line); border-radius: .4rem; margin: .75rem 0; padding: .35rem; }
        .channels label { display: flex; gap: .6rem; padding: .4rem .5rem; border-radius: .3rem; cursor: pointer; }
        #all { display: inline-flex; gap: .6rem; margin: .75rem 0 0 .85rem; font-weight: 600; cursor: pointer; }
        #all + .channels { margin-top: .4rem; }
        .channels label:hover { background: var(--bg); }
        dialog { width: min(34rem, calc(100vw - 2rem)); border: 1px solid var(--line); border-radius: .6rem; padding: 1.25rem; background: var(--card); color: var(--text); }
        dialog::backdrop { background: #0009; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
<header>
    <a class="name" href="{{ route('home') }}">api.2g.be</a>
    @auth
        <a class="button plain" href="{{ route('channels') }}">{{ auth()->user()->display_name }}: my channels</a>
    @else
        <a class="button plain" href="{{ route('connect') }}">Connect</a>
    @endauth
</header>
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
