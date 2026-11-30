<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Supply Chain</title>
    <style>
        :root { --bg: #f4f5f7; --card: #fff; --line: #dde1e7; --text: #1d2430; --muted: #697386; --accent: #2457d6; --bad: #b42318; --ok: #067647; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 15px/1.5 system-ui, sans-serif; background: var(--bg); color: var(--text); }
        header { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; padding: .7rem 1.2rem; background: var(--card); border-bottom: 1px solid var(--line); }
        header nav { display: flex; flex-wrap: wrap; gap: .25rem; flex: 1; }
        header nav a { padding: .3rem .7rem; border-radius: 6px; color: var(--text); text-decoration: none; }
        header nav a.active { background: var(--accent); color: #fff; }
        header form { display: flex; gap: .6rem; align-items: center; margin: 0; }
        header.sub { padding: .35rem 1.2rem; }
        main { max-width: 1100px; margin: 0 auto; padding: 1.2rem; }
        h1 { font-size: 1.35rem; margin: 0 0 .8rem; }
        h2 { font-size: 1.05rem; margin: 0 0 .6rem; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 1rem; margin-bottom: 1rem; overflow-x: auto; }
        .login { max-width: 360px; margin: 3rem auto; }
        .login label, .login button { display: block; width: 100%; margin-bottom: .7rem; }
        .row { display: flex; flex-wrap: wrap; gap: .7rem; align-items: flex-end; }
        .stats { display: flex; flex-wrap: wrap; gap: 1rem; }
        .stats .card { flex: 1; min-width: 150px; }
        .stats strong { display: block; font-size: 1.3rem; }
        label { font-size: .85rem; color: var(--muted); }
        input, select, textarea { display: block; width: 100%; padding: .4rem .55rem; font: inherit; color: var(--text); background: #fff; border: 1px solid var(--line); border-radius: 6px; }
        input[type=checkbox] { display: inline; width: auto; }
        button { padding: .42rem .8rem; font: inherit; background: var(--accent); color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
        button.secondary { background: #e8ebf0; color: var(--text); }
        button.danger { background: var(--bad); }
        button.small { padding: .2rem .55rem; font-size: .85rem; }
        button:disabled { opacity: .6; cursor: wait; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .45rem .5rem; border-bottom: 1px solid var(--line); vertical-align: top; }
        th { font-size: .8rem; text-transform: uppercase; color: var(--muted); }
        td.actions { display: flex; flex-wrap: wrap; gap: .3rem; }
        .muted { color: var(--muted); }
        .pill { display: inline-block; padding: 0 .5rem; border-radius: 99px; background: #e8ebf0; font-size: .8rem; }
        .msg { padding: .55rem .8rem; border-radius: 8px; }
        .msg.ok { background: #e6f6ee; color: var(--ok); }
        .msg.bad { background: #fdecea; color: var(--bad); }
    </style>
    @livewireStyles
</head>
<body>
    @php($viewer = app(\App\Support\Ui\Viewer::class))
    @if ($viewer->check())
        <header>
            <strong>Supply Chain</strong>
            <nav>
                @foreach (config('ui.nav') as $service => $section)
                    @php($first = collect($section['pages'])->first(fn ($page) => $viewer->is(...$page[2])))
                    @if ($first)
                        <a href="{{ route($first[0]) }}" @class(['active' => request()->routeIs($service.'.*')])>{{ $section['label'] }}</a>
                    @endif
                @endforeach
            </nav>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <span class="muted">{{ $viewer->username() }} ({{ $viewer->role() }})</span>
                <button type="submit" class="secondary small">Keluar</button>
            </form>
        </header>
        @foreach (config('ui.nav') as $service => $section)
            @if (request()->routeIs($service.'.*'))
                <header class="sub">
                    <nav>
                        @foreach ($section['pages'] as [$route, $label, $roles])
                            @if ($viewer->is(...$roles))
                                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($route)])>{{ $label }}</a>
                            @endif
                        @endforeach
                    </nav>
                </header>
            @endif
        @endforeach
    @endif
    <main>{{ $slot }}</main>
    @livewireScripts
</body>
</html>
