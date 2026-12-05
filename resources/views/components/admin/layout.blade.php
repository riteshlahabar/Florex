{{--
    Admin chrome: Cuba's own master layout (starter-kit layouts/master.blade.php)
    - page-wrapper, page header, sidebar, page body and footer - with Cuba's
    sidebar/header JS from public/admin/cuba.

    The menu is NOT written here. It comes from `config/admin-nav.php` via
    Florex\Admin\Support\AdminNavigation, injected by a view composer on this
    file - so an ability check lives on the route and nowhere else, and no
    controller has to remember to pass the menu.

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
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>

    <div class="page-wrapper compact-wrapper" id="pageWrapper">
        <x-admin.header :title="$title ?? null" />

        <div class="page-body-wrapper">
            <x-admin.sidebar :sections="$navSections ?? []" />

            <div class="page-body">
                <div class="container-fluid florex-page">
                    <x-admin.messages />
                    {{ $slot }}
                </div>
            </div>

            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-12 footer-copyright text-center">
                            <p class="mb-0">&copy; {{ now()->timezone('Asia/Kolkata')->year }} FLOREX &middot; Flower Exchange</p>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('admin/cuba/js/jquery.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/feather/feather.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/feather/feather-icon.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/scrollbar/simplebar.min.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/scrollbar/custom.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/config.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/sidebar-menu.js') }}"></script>
    <script src="{{ asset('admin/cuba/js/script.js') }}"></script>
@else
    {{-- The sign-in screen: no sidebar to show, and nothing to count for it. --}}
    <main class="florex-guest">
        <x-admin.messages />
        {{ $slot }}
    </main>
@endauth

<x-admin.scripts />
@livewireScripts
</body>
</html>
