{{--
 | Cuba's sidebar (starter-kit layouts/sidebar.blade.php), fed by
 | config/admin-nav.php through AdminNavigation - so the ability check lives
 | on the route and nowhere else. Icons are ids in Cuba's icon sprite.
 --}}
@props(['sections' => []])

<div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
    <div>
        <div class="logo-wrapper">
            <a href="{{ route('admin.dashboard') }}" class="florex-brand">FLOREX<small>Flower Exchange &middot; admin</small></a>
            <div class="back-btn"><i data-feather="chevron-left"></i></div>
            <div class="toggle-sidebar"><i class="status_toggle middle sidebar-toggle" data-feather="grid"></i></div>
        </div>
        <div class="logo-icon-wrapper"><a href="{{ route('admin.dashboard') }}" class="florex-brand-icon">F</a></div>

        <nav class="sidebar-main" aria-label="Admin">
            <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>
            <div id="sidebar-menu">
                <ul class="sidebar-links" id="simple-bar">
                    <li class="back-btn">
                        <div class="mobile-back text-end"><span>Back</span></div>
                    </li>

                    @foreach ($sections as $section)
                        @if ($section->label !== null)
                            <li class="sidebar-main-title"><div><h6>{{ $section->label }}</h6></div></li>
                        @endif

                        @foreach ($section->items as $item)
                            <li class="sidebar-list">
                                <a @class(['sidebar-link', 'sidebar-title', 'link-nav', 'active' => $item->isActive])
                                    href="{{ $item->url }}" @if ($item->isActive) aria-current="page" @endif>
                                    <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-'.$item->icon) }}"></use></svg>
                                    <svg class="fill-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#fill-'.$item->icon) }}"></use></svg>
                                    <span>{{ $item->label }}</span>
                                    {{-- Only when there is something to act on: a permanent 0 trains staff to ignore it. --}}
                                    @if ($item->showsBadge())
                                        <label class="badge badge-light-primary">{{ $item->badge }}</label>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
            <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
        </nav>
    </div>
</div>
