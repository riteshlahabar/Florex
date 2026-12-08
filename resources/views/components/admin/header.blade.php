{{-- Cuba's page header (starter-kit layouts/header.blade.php), trimmed to what the panel uses. --}}
@props(['title' => null])

@php
    $admin = auth('admin')->user();
    $initials = collect(preg_split('/\s+/', trim((string) $admin->name)) ?: [])
        ->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<div class="page-header">
    <div class="header-wrapper row m-0">
        <div class="header-logo-wrapper col-auto p-0">
            <div class="logo-wrapper">
                <a href="{{ route('admin.dashboard') }}" class="florex-brand">
                    <img src="{{ asset(setting('brand.logo') ?: 'images/florex/florex-logo.webp') }}" alt="{{ setting('brand.name') ?: 'FLOREX' }} admin">
                </a>
            </div>
            <div class="toggle-sidebar"><i class="status_toggle middle sidebar-toggle" data-feather="align-center"></i></div>
        </div>
        <div class="left-header col-xxl-5 col-xl-6 col-lg-5 col-md-4 col-sm-3 p-0">
            @if ($title)
                <h6 class="mb-0 f-w-500 florex-header-title">{{ $title }}</h6>
            @endif
        </div>
        <div class="nav-right col-xxl-7 col-xl-6 col-md-7 col-8 pull-right right-header p-0 ms-auto">
            <ul class="nav-menus">
                <li><a href="{{ route('home') }}" target="_blank" rel="noopener" title="Open the storefront"><i data-feather="external-link"></i></a></li>
                <li class="profile-nav onhover-dropdown pe-0 py-0">
                    <div class="d-flex profile-media">
                        <span class="florex-avatar b-r-10">{{ $initials ?: 'A' }}</span>
                        <div class="flex-grow-1">
                            <span>{{ $admin->name }}</span>
                            <p class="mb-0">{{ $admin->role->label() }}</p>
                        </div>
                    </div>
                    <ul class="profile-dropdown onhover-show-div">
                        <li>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="florex-logout"><i data-feather="log-out"></i><span>Sign out</span></button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>
