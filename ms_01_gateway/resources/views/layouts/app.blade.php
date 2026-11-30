<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Supply Chain</title>
    {{-- Runs before the first paint so a saved theme does not flash. --}}
    <script>
        (() => {
            const root = document.documentElement;
            const saved = localStorage.getItem('theme');
            root.dataset.theme = saved ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-theme-toggle]').forEach((box) => box.checked = root.dataset.theme === 'dark');
            });

            // Sidebar button: on wide screens it hides or restores the fixed sidebar, below that it slides the drawer.
            const desktop = matchMedia('(min-width: 64rem)');
            const syncSidebar = () => {
                const drawer = document.querySelector('.drawer');
                const button = document.querySelector('[data-drawer-toggle]');
                if (! drawer || ! button) return;
                const open = desktop.matches ? drawer.classList.contains('lg:drawer-open') : document.getElementById('nav-drawer').checked;
                button.setAttribute('aria-expanded', open);
            };
            document.addEventListener('DOMContentLoaded', syncSidebar);
            desktop.addEventListener('change', syncSidebar);
            document.addEventListener('click', (event) => {
                if (! event.target.closest('[data-drawer-toggle]')) return;
                const box = document.getElementById('nav-drawer');
                if (desktop.matches) {
                    const open = document.querySelector('.drawer').classList.toggle('lg:drawer-open');
                    localStorage.setItem('sidebar', open ? 'open' : 'closed');
                    box.checked = false;
                } else {
                    box.checked = ! box.checked;
                }
                syncSidebar();
            });
            document.addEventListener('change', (event) => {
                if (event.target.id === 'nav-drawer') syncSidebar();
                if (! event.target.matches('[data-theme-toggle]')) return;
                root.dataset.theme = event.target.checked ? 'dark' : 'light';
                localStorage.setItem('theme', root.dataset.theme);
            });
        })();
    </script>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body class="min-h-screen bg-base-200">
    @php($viewer = app(\App\Support\Ui\Viewer::class))
    @if ($viewer->check())
        {{-- Right-hand sidebar: open by default from lg up, slides in on smaller screens. --}}
        <div class="drawer drawer-end lg:drawer-open">
            <script>
                if (localStorage.getItem('sidebar') === 'closed') document.currentScript.parentElement.classList.remove('lg:drawer-open');
            </script>
            <input id="nav-drawer" type="checkbox" class="drawer-toggle" aria-label="Menu navigasi">

            <div class="drawer-content min-w-0">
                <header class="navbar sticky top-0 z-30 gap-2 border-b border-base-300 bg-base-100">
                    <span class="flex-1 px-2 text-lg font-bold">Supply Chain</span>
                    @include('partials.theme-swap')
                    <button type="button" class="btn btn-ghost btn-square" data-drawer-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Tampilkan atau sembunyikan menu">
                        <svg class="size-6 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </header>
                <main class="mx-auto w-full max-w-6xl p-3 sm:p-6">{{ $slot }}</main>
            </div>

            <div class="drawer-side z-40">
                <label for="nav-drawer" class="drawer-overlay" aria-label="Tutup menu"></label>
                <aside id="sidebar" class="flex min-h-full w-72 max-w-[85vw] flex-col border-l border-base-300 bg-base-100">
                    <div class="border-b border-base-300 p-4">
                        <div class="font-semibold break-all">{{ $viewer->username() }}</div>
                        <div class="badge badge-soft badge-primary badge-sm mt-1">{{ $viewer->role() }}</div>
                    </div>
                    <nav class="flex-1">
                        <ul class="menu w-full">
                            @foreach (config('ui.nav') as $service => $section)
                                @php($pages = collect($section['pages'])->filter(fn ($page) => $viewer->is(...$page[2])))
                                @if ($pages->isNotEmpty())
                                    <li>
                                        <details @if (request()->routeIs($service.'.*')) open @endif>
                                            <summary class="font-semibold">{{ $section['label'] }}</summary>
                                            <ul>
                                                @foreach ($pages as [$route, $label])
                                                    <li>
                                                        <a href="{{ route($route) }}" @class(['menu-active' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </nav>
                    <form method="post" action="{{ route('logout') }}" class="border-t border-base-300 p-4">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-block">Keluar</button>
                    </form>
                </aside>
            </div>
        </div>
    @else
        <div class="flex justify-end p-2">@include('partials.theme-swap')</div>
        <main class="mx-auto w-full max-w-sm p-3">{{ $slot }}</main>
    @endif
    @include('partials.confirm-dialog')
    @persist('toast')
        <flux:toast.group position="top start">
            <flux:toast position="top start" />
        </flux:toast.group>
    @endpersist
    @livewireScripts
    @fluxScripts
</body>
</html>
