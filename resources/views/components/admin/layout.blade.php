{{--
    Admin chrome: fixed sidebar, topbar, page.

    The sidebar is NOT written here. It comes from `config/admin-nav.php` via
    Florex\Admin\Support\AdminNavigation, injected by a view composer on this
    file - so an ability check lives on the route and nowhere else, and no
    controller has to remember to pass the menu. Cuba's own sidebar is 712 lines
    of demo markup; this is 20.

    Styling is the Cuba skin, built by Vite from resources/scss/admin/style.scss.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'FLOREX admin' }}</title>
    @vite('resources/scss/admin/style.scss')
    @livewireStyles
</head>
<body>
@auth('admin')
    <div class="shell">
        <nav class="side">
            <a href="{{ route('admin.dashboard') }}" class="brand">
                FLOREX
                <small>Flower Exchange &middot; admin</small>
            </a>

            @foreach ($navSections ?? [] as $section)
                @if ($section->label !== null)
                    <div class="sect">{{ $section->label }}</div>
                @else
                    <hr>
                @endif

                @foreach ($section->items as $item)
                    <a href="{{ $item->url }}" class="nav" @if($item->isActive) aria-current="page" @endif>
                        <span>{{ $item->label }}</span>
                        {{-- Only when there is something to act on: a permanent 0 trains staff to ignore it. --}}
                        @if ($item->showsBadge())
                            <span class="badge">{{ $item->badge }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="body">
            <header class="top">
                <span class="who">
                    {{ auth('admin')->user()->name }}
                    &middot; {{ auth('admin')->user()->role->label() }}
                </span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </header>

            <main>
                <x-admin.messages />
                {{ $slot }}
            </main>
        </div>
    </div>
@else
    {{-- The sign-in screen: no sidebar to show, and nothing to count for it. --}}
    <main>
        <x-admin.messages />
        {{ $slot }}
    </main>
@endauth

<x-admin.scripts />
@livewireScripts
</body>
</html>
