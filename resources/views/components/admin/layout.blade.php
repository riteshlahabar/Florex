{{--
    Admin chrome: Cuba's master layout (layouts/simple/master.blade.php) -
    loader, page-wrapper, page header, sidebar, page body with Cuba's
    page-title + breadcrumb, and footer - with Cuba's JS from public/admin/cuba.

    The menu comes from `config/admin-nav.php` via AdminNavigation, injected by
    a view composer on this file.

    $title       browser title and the page-title <h3>
    $breadcrumbs ['Label' => url|null, ...] after Cuba's home icon; the last is active
    $heading     optional page-title text when it differs from $title
--}}
@props(['title' => null, 'breadcrumbs' => [], 'heading' => null])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('images/florex/florex-mark.webp') }}">
    <title>{{ $title ?? 'Admin' }} | {{ setting('brand.name') ?: 'FLOREX' }} admin</title>
    {{-- Cuba's Google fonts (layouts/simple/head.blade.php). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css?family=Rubik:400,400i,500,500i,700,700i&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Roboto:300,300i,400,400i,500,500i,700,700i,900&amp;display=swap" rel="stylesheet">
    @vite('resources/scss/admin/style.scss')
    @livewireStyles
</head>
<body>
    {{-- Cuba's page loader; script.js fades it out on load. --}}
    <div class="loader-wrapper">
        <div class="loader-index"><span></span></div>
        <svg>
            <defs></defs>
            <filter id="goo">
                <fegaussianblur in="SourceGraphic" stddeviation="11" result="blur"></fegaussianblur>
                <fecolormatrix in="blur" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -9" result="goo"></fecolormatrix>
            </filter>
        </svg>
    </div>

@auth('admin')
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>

    <div class="page-wrapper compact-wrapper" id="pageWrapper">
        <x-admin.header />

        <div class="page-body-wrapper">
            <x-admin.sidebar :sections="$navSections ?? []" />

            {{-- Clips Cuba's page-title, whose side margins overhang the page by 15px on a phone. --}}
            <div class="page-body overflow-x-hidden">
                <div class="container-fluid">
                    <div class="page-title">
                        <div class="row">
                            <div class="col-sm-6">
                                <h3>{{ $heading ?? $title }}</h3>
                            </div>
                            <div class="col-sm-6">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item">
                                        <a href="{{ route('admin.dashboard') }}" aria-label="Dashboard">
                                            <svg class="stroke-icon"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-home') }}"></use></svg>
                                        </a>
                                    </li>
                                    @foreach ($breadcrumbs as $label => $url)
                                        @if ($loop->last || $url === null)
                                            <li @class(['breadcrumb-item', 'active' => $loop->last])>{{ $label }}</li>
                                        @else
                                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                                        @endif
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="container-fluid">
                    <x-admin.messages />
                    {{ $slot }}
                </div>
            </div>

            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-12 footer-copyright text-center">
                            <p class="mb-0">Copyright {{ now()->timezone('Asia/Kolkata')->year }} &copy; {{ setting('brand.name') ?: 'FLOREX' }} &middot; Flower Exchange</p>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
@else
    {{-- Sign-in: Cuba's authentication layout, no sidebar or header. --}}
    {{ $slot }}
@endauth

    <script src="{{ asset('admin/cuba/js/jquery.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/feather/feather.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/feather/feather-icon.js') }}"></script>
@auth('admin')
    <script src="{{ asset('admin/cuba/js/scrollbar/simplebar.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/scrollbar/custom.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/config.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/sidebar-menu.js') }}"></script>
@endauth
    <script src="{{ asset('admin/cuba/js/script.js') }}"></script>

<x-admin.scripts />
@livewireScripts
</body>
</html>
