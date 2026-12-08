@php
    use Florex\Content\Enums\SettingType;
    use Florex\Content\Http\Requests\Admin\SettingsRequest;
    use Florex\Content\Support\SettingOptions;
@endphp

<x-admin.layout :title="ucfirst($group).' settings'">
    <h1>{{ ucfirst($group) }} settings</h1>
    <p class="sub"><a href="{{ route('admin.content.settings.index') }}">All settings</a></p>

    @if ($group === 'mail')
        {{-- The mail group is the only group whose values can be proved to work from here. --}}
        <div class="card" style="max-width:860px">
            <h2>Check these credentials</h2>
            <p class="sub">Sends one test email with the values saved below. Save first, then send.</p>
            <form method="POST" action="{{ route('admin.content.settings.test-mail') }}">
                @csrf
                <button type="submit" class="btn">Send a test email to {{ auth('admin')->user()->email }}</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.content.settings.update', $group) }}" class="card" style="max-width:860px">
        @csrf
        @method('PATCH')

        @foreach ($settings as $setting)
            @php
                $field = SettingsRequest::field($setting->key);
                $name = "settings[{$field}]";
                $errorKey = "settings.{$field}";
                // A secret is never rendered back, not even as old input.
                $value = $setting->type->isSecret() ? null : old($errorKey, $setting->value);
                $label = ucfirst(str_replace('_', ' ', \Illuminate\Support\Str::after($setting->key, '.')));
                $help = $setting->type->isSecret()
                    ? $setting->key.' - currently '.$setting->displayValue().'. Leave blank to keep it.'
                    : $setting->key;
            @endphp
            <x-admin.field :name="$errorKey" :label="$label" :help="$help">
                @if ($setting->type === SettingType::Boolean)
                        <input type="hidden" name="{{ $name }}" value="0">
                        <label><input id="{{ $errorKey }}" type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)> On</label>
                @elseif ($setting->type === SettingType::Select)
                        <select id="{{ $errorKey }}" name="{{ $name }}"
                                aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                            @foreach (SettingOptions::for($setting->key) as $option => $optionLabel)
                                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                @elseif (in_array($setting->type, [SettingType::Text, SettingType::Json], true))
                        <textarea id="{{ $errorKey }}" name="{{ $name }}" rows="{{ $setting->type === SettingType::Json ? 6 : 3 }}"
                                  @class(['mono' => $setting->type === SettingType::Json])
                                  aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">{{ $value }}</textarea>
                @else
                        <input id="{{ $errorKey }}" name="{{ $name }}" value="{{ $value }}"
                               @if ($setting->type === SettingType::Password) type="password" autocomplete="new-password" placeholder="Unchanged" @endif
                               @if ($setting->type === SettingType::Integer) inputmode="numeric" @endif
                               aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                @endif
            </x-admin.field>
        @endforeach

        <button type="submit" class="go">Save {{ $group }} settings</button>
    </form>
</x-admin.layout>
