{{--
 | What a new customer tells FLOREX, on the sign-up form and - when a login
 | found no account - on the code screen. Rules: SignUpFields. The business
 | fields show only for a business; without JavaScript they stay visible, and
 | SignUpDetails drops them for an individual either way.
 --}}
@props(['details' => null])

<x-form.input name="name" label="Your name" autocomplete="name" maxlength="100" required
    placeholder="Your full name" :value="$details?->name" wrap="auth-field" />

<x-form.input name="email" label="Email address" type="email" inputmode="email" autocomplete="email"
    maxlength="255" required placeholder="you@example.com" :value="$details?->email"
    help="For your order emails." wrap="auth-field" />

<x-auth.business-fields :type="$details?->type->value" :business-name="$details?->businessName" :gstin="$details?->gstin" />
