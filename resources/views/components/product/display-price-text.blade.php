{{-- A product's display price as plain text (search results). See View\Components\DisplayPrice. --}}
{{ $display?->price->format() ?? 'Currently unavailable' }}
