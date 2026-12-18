<section class="checkout-section">
    <h2>02 &nbsp; Delivery schedule</h2>

    @if ($dates === [])
        <p class="muted">No delivery dates are available at the moment. Please contact FLOREX.</p>
    @else
        <form method="get" action="{{ route('checkout') }}" class="form-grid" wire:submit.prevent>
            <div class="field" data-invalid="{{ $errors->has('delivery_date') ? 'true' : 'false' }}">
                <span class="field-label" id="delivery_date-label">Preferred delivery date <span class="required-mark">*</span></span>
                <input type="hidden" id="delivery_date" name="delivery_date" form="place-order" value="{{ $deliveryDate }}">

                @if ($calendarMonth)
                    <div class="delivery-calendar" role="group" aria-labelledby="delivery_date-label"
                         @error('delivery_date') aria-invalid="true" aria-describedby="delivery_date-error" @enderror>
                        <div class="calendar-head">
                            <button type="button" class="calendar-nav" aria-label="Previous month"
                                    @if ($previousMonth) wire:click="showMonth('{{ $previousMonth }}')" @else disabled @endif>&lsaquo;</button>
                            <b>{{ $calendarMonth['label'] }}</b>
                            <button type="button" class="calendar-nav" aria-label="Next month"
                                    @if ($nextMonth) wire:click="showMonth('{{ $nextMonth }}')" @else disabled @endif>&rsaquo;</button>
                        </div>
                        <div class="calendar-grid">
                            @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                                <span class="calendar-weekday">{{ $weekday }}</span>
                            @endforeach
                            @foreach ($calendarMonth['weeks'] as $week)
                                @foreach ($week as $cell)
                                    @if ($cell === null)
                                        <span></span>
                                    @elseif ($cell['offered'])
                                        {{-- A submit button, so without JS the GET form still reloads with this date's slots. --}}
                                        <button type="submit" name="delivery_date" value="{{ $cell['iso'] }}"
                                                wire:click.prevent="pickDate('{{ $cell['iso'] }}')"
                                                @class(['calendar-day', 'is-chosen' => $deliveryDate === $cell['iso']])
                                                aria-pressed="{{ $deliveryDate === $cell['iso'] ? 'true' : 'false' }}">{{ $cell['day'] }}</button>
                                    @else
                                        <span class="calendar-day is-off" aria-disabled="true">{{ $cell['day'] }}</span>
                                    @endif
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endif

                <p class="calendar-chosen">{{ $chosenLabel ? 'Delivery on '.$chosenLabel : 'Choose a highlighted date.' }}</p>
                <x-form.error name="delivery_date" />
            </div>

            <div class="field" data-invalid="{{ $errors->has('slot_id') ? 'true' : 'false' }}">
                <label for="slot_id">Delivery time slot <span class="required-mark">*</span></label>
                <select id="slot_id" name="slot_id" form="place-order" wire:model="slotId" @disabled($timeSlots === [])
                        @error('slot_id') aria-invalid="true" aria-describedby="slot_id-error" @enderror>
                    @if ($timeSlots === [])
                        <option value="">Choose a date first</option>
                    @else
                        <option value="">Choose a time slot</option>
                        @foreach ($timeSlots as $slot)
                            {{-- Sold out is shown, not hidden, so the customer knows why it is missing. --}}
                            <option value="{{ $slot->slotId }}" @selected($slotId === $slot->slotId) @disabled(! $slot->isAvailable())>
                                {{ $slot->label }}{{ $slot->isAvailable() ? '' : ' - sold out' }}
                            </option>
                        @endforeach
                    @endif
                </select>
                <x-form.error name="slot_id" />
            </div>
        </form>
        <p class="muted checkout-hint">
            Time slots are shown for the date you choose, because slot
            capacity is limited and can sell out.
        </p>
    @endif

    <p class="muted checkout-hint">{{ setting('checkout.notice_text') }}</p>
</section>
