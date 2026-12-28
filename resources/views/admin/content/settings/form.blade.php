@php
    use Florex\Content\Enums\SettingType;
    use Florex\Content\Http\Requests\Admin\SettingsRequest;
    use Florex\Content\Support\SettingLabels;
    use Florex\Content\Support\SettingOptions;
    use Florex\Content\Support\SettingRules;

    $heading = SettingLabels::group($group).' settings';
@endphp

<x-admin.layout :title="$heading" :breadcrumbs="['Content' => null, 'Settings' => route('admin.content.settings.index'), $heading => null]">
    @if ($group === 'mail')
        {{-- The mail group is the only group whose values can be proved to work from here. --}}
        <x-admin.card title="Check these credentials" sub="Sends one test email with the values saved below. Save first, then send.">
            <form novalidate method="POST" action="{{ route('admin.content.settings.test-mail') }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Send a test email to {{ auth('admin')->user()->email }}</button>
            </form>
        </x-admin.card>
    @endif

    @if ($group === 'whatsapp')
        @include('admin.content.settings.whatsapp-card')
    @endif

    <form novalidate method="POST" action="{{ route('admin.content.settings.update', $group) }}" class="theme-form" enctype="multipart/form-data">
        @csrf
        @method('PATCH')

        <x-admin.card :title="$heading">
            <x-slot:actions>
                <a href="{{ route('admin.content.settings.sheet') }}" class="btn btn-light">Import / export</a>
            </x-slot:actions>

            <div class="row g-3">
                @foreach ($settings as $setting)
                    @php
                        $field = SettingsRequest::field($setting->key);
                        $name = "settings[{$field}]";
                        $errorKey = "settings.{$field}";
                        // A secret is never rendered back, not even as old input.
                        $isMoney = SettingRules::isMoney($setting->type, $setting->key);
                        $stored = $isMoney && is_numeric($setting->value) ? \App\Support\Money::fromPaise((int) $setting->value)->rupees() : $setting->value;
                        $value = $setting->type->isSecret() ? null : old($errorKey, $stored);
                        $label = SettingLabels::label($setting->key);
                        $help = $setting->type->isSecret()
                            ? 'Currently '.$setting->displayValue().'. Leave blank to keep it.'
                            : SettingLabels::description($setting->key);
                        // Two columns; long text, JSON and images take the whole row.
                        $wide = in_array($setting->type, [SettingType::Text, SettingType::Json, SettingType::Image], true);
                    @endphp
                    @if ($setting->key === \Florex\Content\Support\BusinessAddress::SETTINGS['full_address'])
                        <div class="col-12"><h6 class="mb-0 mt-2">Business address</h6></div>
                    @endif
                    <x-admin.field :name="$errorKey" :label="$label" :help="$help" :required="SettingRules::isRequired($setting->key)"
                                   :col="$wide ? 'col-12' : 'col-md-6'">
                        @if ($setting->type === SettingType::Boolean)
                            <input type="hidden" name="{{ $name }}" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" id="{{ $errorKey }}" type="checkbox" role="switch" name="{{ $name }}" value="1" @checked((bool) $value)>
                                <label class="form-check-label" for="{{ $errorKey }}">On</label>
                            </div>
                        @elseif ($setting->type === SettingType::Select)
                            <select id="{{ $errorKey }}" class="form-select" name="{{ $name }}"
                                    aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                                @foreach (SettingOptions::for($setting->key) as $option => $optionLabel)
                                    <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @elseif ($setting->type === SettingType::Image)
                            <div class="d-flex align-items-start gap-3" data-image-upload>
                                <img src="{{ $setting->value ? asset($setting->value) : '' }}" alt="" width="120" height="90" data-preview
                                     class="b-r-10 border object-fit-contain @if (! $setting->value) d-none @endif">
                                <div class="flex-grow-1" data-invalid="{{ $errors->has('setting_files.'.$field) ? 'true' : 'false' }}">
                                    <input id="{{ $errorKey }}" class="form-control" type="file" name="setting_files[{{ $field }}]"
                                           accept="image/jpeg,image/png,image/webp" aria-describedby="setting_files.{{ $field }}-error">
                                    @error('setting_files.'.$field)
                                        <div class="invalid-feedback d-block" id="setting_files.{{ $field }}-error" role="alert">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">{{ \App\Support\Images\ImageStore::HELP }}</div>
                                </div>
                            </div>
                        @elseif (in_array($setting->type, [SettingType::Text, SettingType::Json], true))
                            <textarea id="{{ $errorKey }}" name="{{ $name }}" rows="{{ $setting->type === SettingType::Json ? 6 : 3 }}"
                                      @class(['form-control', 'font-monospace' => $setting->type === SettingType::Json])
                                      aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">{{ $value }}</textarea>
                        @else
                            <input id="{{ $errorKey }}" class="form-control" name="{{ $name }}" value="{{ $value }}"
                                   @if ($setting->type === SettingType::Password) type="password" autocomplete="new-password" placeholder="Unchanged" @endif
                                   @if ($setting->type === SettingType::Integer) inputmode="{{ $isMoney ? 'decimal' : 'numeric' }}" @endif
                                   @if ($setting->key === 'delivery.order_cutoff_time') type="time" @endif
                                   aria-invalid="{{ $errors->has($errorKey) ? 'true' : 'false' }}" aria-describedby="{{ $errorKey }}-error">
                        @endif
                    </x-admin.field>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Save settings</button>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
