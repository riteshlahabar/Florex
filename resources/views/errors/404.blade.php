{{--
 | Not found, inside the full storefront layout so a broken link still shows
 | the FLOREX header, navigation and footer. Copy is the `errors` settings
 | group; the fallbacks match ContentSettingsSeeder.
 --}}
<x-layouts.storefront :title="setting('errors.not_found_title', 'Page not found')" :noindex="true">
    <x-storefront.error-panel
        code="404"
        :title="setting('errors.not_found_title', 'Page not found')"
        :text="setting('errors.not_found_text', 'The page you are looking for has moved or no longer exists. Browse our fresh flowers or head back home.')"
        :home-label="setting('errors.home_button', 'BACK TO HOME')"
        :shop-label="setting('errors.shop_button', 'SHOP FLOWERS')"
    />
</x-layouts.storefront>
