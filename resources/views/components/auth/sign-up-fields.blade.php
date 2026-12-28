{{--
 | What a new customer tells FLOREX, on the sign-up form and - when a login
 | found no account - on the code screen. Rules: SignUpFields. The business
 | fields show only for a business; without JavaScript they stay visible, and
 | SignUpDetails drops them for an individual either way.
 --}}
@props(['details' => null, 'wantsOffers' => false])

<x-form.input name="name" label="Your name" autocomplete="name" maxlength="100" required
    placeholder="Your full name" :value="$details?->name" wrap="auth-field" />

<x-form.input name="email" label="Email address" type="email" inputmode="email" autocomplete="email"
    maxlength="255" required placeholder="you@example.com" :value="$details?->email"
    help="For your order emails." wrap="auth-field" />

<x-auth.business-fields :type="$details?->type->value" :business-name="$details?->businessName" :gstin="$details?->gstin" />

{{-- Marketing consent: never ticked for the customer. The hidden 0 is what an unticked box sends. --}}
<input type="hidden" name="promotional_email" value="0">
<label class="auth-check"><input type="checkbox" name="promotional_email" value="1" @checked(old('promotional_email', $wantsOffers))> Email me offers from FLOREX. I can stop them at any time.</label>
