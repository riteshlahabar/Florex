{{--
 | Footer. The brand column comes from settings; the link columns are the
 | footer_account / footer_explore / footer_service menus, passed in already
 | resolved with their admin-editable names as the column headings.
 |
 | A location with no menu configured is absent from the collection entirely,
 | so no empty column renders.
 --}}
@use(\Florex\Content\Enums\MenuLocation)

@props(['menus' => []])

<footer>
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="footer-logo">
                    <img src="{{ asset(setting('brand.logo')) }}" alt="{{ setting('brand.name') }}">
                </div>
                <p>{{ setting('brand.tagline') }}<br>{{ setting('brand.footer_blurb') }}</p>
                <x-storefront.social-links />
            </div>

            @foreach ($menus as $menu)
                <div>
                    <h4>{{ $menu->name }}</h4>

                    @foreach ($menu->items as $item)
                        <a href="{{ $item->url }}">{{ $item->label }}</a>
                    @endforeach

                    {{--
                     | Contact details sit under Customer Service, as in the
                     | prototype. Keyed off the location rather than the loop
                     | position, so a hidden column cannot move them somewhere
                     | they make no sense.
                     --}}
                    @if ($menu->location === MenuLocation::FooterService)
                        <p>
                            <x-address-lines :of="\Florex\Content\Support\BusinessAddress::parts()" />
                            @if (setting('contact.email'))
                                <br>{{ setting('contact.email') }}
                            @endif
                            @if (setting('contact.phone'))
                                <br>{{ setting('contact.phone') }}
                            @endif
                        </p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="footer-bottom">
            <span>{{ setting('brand.copyright') }}</span>
            <span>{{ setting('brand.tagline') }}</span>
        </div>
    </div>
</footer>
