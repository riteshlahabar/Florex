{{--
    The fields of an admin user, for the add form and the edit page. A password is
    never put back into the page, saved or just typed.

    $form    this form's FormState
    $person  the AdminUser being edited, or null when adding
    $roles   the roles the signed-in admin may give, value => label
    $isSelf  true on their own page, where the role is only shown
--}}
@php
    $isNew = $person === null;
    $chosen = (string) $form->old('role', $person?->role->value);
@endphp
<div class="row g-3">
    <x-admin.field :form="$form" name="name" label="Name" :required="true">
        <input id="name" class="form-control" name="name" value="{{ $form->old('name', $person?->name) }}" required maxlength="120"
               aria-invalid="{{ $form->hasError('name') ? 'true' : 'false' }}" aria-describedby="name-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="email" label="Email" :required="true" help="They sign in with this.">
        <input id="email" class="form-control" type="email" name="email" value="{{ $form->old('email', $person?->email) }}" required maxlength="150" autocomplete="off"
               aria-invalid="{{ $form->hasError('email') ? 'true' : 'false' }}" aria-describedby="email-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="role" label="Role" :required="! $isSelf" :help="$isSelf ? 'You cannot change your own role.' : null" col="col-md-4">
        @if ($isSelf)
            <input id="role" class="form-control" value="{{ $person->role->label() }}" disabled>
        @else
            <select id="role" class="form-select" name="role" required
                    aria-invalid="{{ $form->hasError('role') ? 'true' : 'false' }}" aria-describedby="role-error">
                <option value="">Choose a role</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected($chosen === $value)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
    </x-admin.field>
    <x-admin.field :form="$form" name="password" :label="$isNew ? 'Password' : 'New password'" :required="$isNew"
                   :help="$isNew ? 'At least 8 characters.' : 'Leave empty to keep the password. A new one signs them out everywhere.'" col="col-md-4">
        <input id="password" class="form-control" type="password" name="password" @required($isNew) maxlength="72" autocomplete="new-password"
               aria-invalid="{{ $form->hasError('password') ? 'true' : 'false' }}" aria-describedby="password-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="password_confirmation" :label="$isNew ? 'Password again' : 'New password again'" :required="$isNew" col="col-md-4">
        <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" @required($isNew) maxlength="72" autocomplete="new-password">
    </x-admin.field>
</div>
