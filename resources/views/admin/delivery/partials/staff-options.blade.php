{{-- The people an order can be given to. $deliveryStaff, and $selected (an id as text). --}}
<option value="">Choose a person</option>
@foreach ($deliveryStaff as $person)
    <option value="{{ $person->id }}" @selected($selected === (string) $person->id)>{{ $person->label() }}@if ($person->assigned_area) - {{ $person->assigned_area }}@endif</option>
@endforeach
