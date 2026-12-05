<x-admin.layout :title="ucfirst($group).' settings'">
    <h1>{{ ucfirst($group) }} settings</h1>
    <p class="sub"><a href="{{ route('admin.content.settings.index') }}">All settings</a></p>

    <form method="POST" action="{{ route('admin.content.settings.update', $group) }}" class="card" style="max-width:860px">
        @csrf
        @method('PATCH')

        @foreach ($settings as $setting)
            @php
                $field = \Florex\Content\Http\Requests\Admin\SettingsRequest::field($setting->key);
                $name = "settings[{$field}]";
                $errorKey = "settings.{$field}";
                $value = old($errorKey, $setting->value);
                $label = ucfirst(str_replace('_', ' ', \Illuminate\Support\Str::after($setting->key, '.')));
            @endphp
            <x-admin.field :name="$errorKey" :label="$label" :help="$setting->key">
                @if ($setting->type === \Florex\Content\Enums\SettingType::Boolean)
                        <input type="hidden" name="{{ $name }}" value="0">
                        <label><input id="{{ $errorKey }}" type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)> On</label>
                @elseif (in_array($setting->type, [\Florex\Content\Enums\SettingType::Text, \Florex\Content\Enums\SettingType::Json], true))
                        <textarea id="{{ $errorKey }}" name="{{ $name }}" rows="{{ $setting->type === \Florex\Content\Enums\SettingType::Json ? 6 : 3 }}"
                                  @class(['mono' => $setting->type === \Florex\Content\Enums\SettingType::Json])
                                  aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">{{ $value }}</textarea>
                @else
                        <input id="{{ $errorKey }}" name="{{ $name }}" value="{{ $value }}"
                               @if ($setting->type === \Florex\Content\Enums\SettingType::Integer) inputmode="numeric" @endif
                               aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                @endif
            </x-admin.field>
        @endforeach

        <button type="submit" class="go">Save {{ $group }} settings</button>
    </form>
</x-admin.layout>
