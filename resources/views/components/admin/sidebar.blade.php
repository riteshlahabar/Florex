{{--
 | Cuba's sidebar (starter-kit layouts/sidebar.blade.php), fed by
 | config/admin-nav.php through AdminNavigation - so the ability check lives
 | on the route and nowhere else. Icons are ids in Cuba's icon sprite.
 --}}
@props(['sections' => []])

<div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
    <div>
        {{--
         | The brand lockup is `brand.logo`, the same row the storefront reads, so
         | an uploaded logo lands on both surfaces. The collapsed rail shows the
         | mark alone - a crop of that lockup, which the wordmark is too wide for.
         |
         | Cuba's own collapse control sits in the page header; the second one it
         | puts in this corner is left out.
         --}}
        <div class="logo-wrapper">
            <a href="{{ route('admin.dashboard') }}">
                <img class="img-fluid" src="{{ asset(setting('brand.logo') ?: 'images/florex/florex-logo.webp') }}" alt="{{ setting('brand.name') ?: 'FLOREX' }} admin">
            </a>
            <div class="back-btn"><i data-feather="chevron-left"></i></div>
        </div>
        <div class="logo-icon-wrapper">
            <a href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('images/florex/florex-mark.webp') }}" alt="{{ setting('brand.name') ?: 'FLOREX' }} admin">
            </a>
        </div>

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
                                {{--
                                 | Only when there is something to act on: a permanent 0 trains staff to ignore it.
                                 | Placed before the link, as Cuba's own sidebar does, so its absolute position applies.
                                 --}}
                                @if ($item->showsBadge())
                                    <label class="badge badge-light-primary">{{ $item->badge }}</label>
                                @endif
                                @if ($item->hasChildren())
                                    {{-- Cuba's sub-menu: sidebar-menu.js adds the arrow and toggles the list, and opens it on the current page. --}}
                                    <a @class(['sidebar-link', 'sidebar-title', 'active' => $item->isActive]) href="#" aria-expanded="{{ $item->isActive ? 'true' : 'false' }}">
                                        <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-'.$item->icon) }}"></use></svg>
                                        <svg class="fill-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#fill-'.$item->icon) }}"></use></svg>
                                        <span>{{ $item->label }}</span>
                                    </a>
                                    <ul class="sidebar-submenu"@if ($item->isActive) style="display: block;"@endif>
                                        @foreach ($item->children as $child)
                                            <li>
                                                @if ($child->isActive)
                                                    <a class="active" href="{{ $child->url }}" aria-current="page">{{ $child->label }}</a>
                                                @else
                                                    <a href="{{ $child->url }}">{{ $child->label }}</a>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <a @class(['sidebar-link', 'sidebar-title', 'link-nav', 'active' => $item->isActive])
                                        href="{{ $item->url }}" @if ($item->isActive) aria-current="page" @endif>
                                        <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-'.$item->icon) }}"></use></svg>
                                        <svg class="fill-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#fill-'.$item->icon) }}"></use></svg>
                                        <span>{{ $item->label }}</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
            <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
        </nav>
    </div>
</div>
