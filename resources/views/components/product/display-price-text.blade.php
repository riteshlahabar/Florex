{{-- A product's display price as plain text (search results), "₹500 / bundle". See View\Components\DisplayPrice. --}}
{{ $display === null ? 'Currently unavailable' : $display->price->format().' / '.\Florex\Catalog\Enums\VariantUnit::of($display->variant->unit)->label() }}
