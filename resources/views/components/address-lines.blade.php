{{-- One address in the standard order (AddressFormat), a line per part. --}}
@props(['of'])
{!! implode('<br>', array_map(e(...), \App\Support\Address\AddressFormat::lines($of))) !!}
