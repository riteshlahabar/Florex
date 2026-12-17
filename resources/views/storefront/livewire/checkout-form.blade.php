<section class="checkout-section">
    <h2>02 &nbsp; Delivery schedule</h2>

    @if ($dates === [])
        <p class="muted">No delivery dates are available at the moment. Please contact FLOREX.</p>
    @else
        <form method="get" action="{{ route('checkout') }}" class="form-grid" wire:submit.prevent>
            <div class="field">
                <label for="delivery_date">Preferred delivery date <span class="required-mark">*</span></label>
                <select id="delivery_date" name="delivery_date" form="place-order" wire:model.live="deliveryDate">
                    <option value="">Choose a date</option>
                    @foreach ($dates as $date)
                        <option value="{{ $date['iso'] }}" @selected($deliveryDate === $date['iso'])>{{ $date['date'] }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="account-link">Show time slots</button></noscript>
            </div>

            <div class="field">
                <label for="slot_id">Delivery time slot <span class="required-mark">*</span></label>
                <select id="slot_id" name="slot_id" form="place-order" wire:model="slotId" @disabled($timeSlots === [])>
                    @if ($timeSlots === [])
                        <option value="">Choose a date first</option>
                    @else
                        <option value="">Choose a time slot</option>
                        @foreach ($timeSlots as $slot)
                            {{-- Sold out is shown, not hidden, so the customer knows why it is missing. --}}
                            <option value="{{ $slot->slotId }}" @disabled(! $slot->isAvailable())>
                                {{ $slot->label }}{{ $slot->isAvailable() ? '' : ' - sold out' }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>
        </form>
        <p class="muted checkout-hint">
            Time slots are shown for the date you choose, because slot
            capacity is limited and can sell out.
        </p>
    @endif

    <p class="muted checkout-hint">{{ setting('checkout.notice_text') }}</p>
</section>
