{{-- A product's display price as plain text (search results), "₹500 / bundle". See View\Components\DisplayPrice. --}}
@if ($display === null) Currently unavailable @elseif (! $pricesVisible) {{ auth()->check() ? 'Price shown after approval' : 'Sign in to see price' }} @else {{ $display->price->format().' / '.\Florex\Catalog\Enums\VariantUnit::of($display->variant->unit)->label() }} @endif
