{{--
    Searchable multi-select of categories. For "Products from categories" the
    offer shows these categories' products; for hand-picked products it only
    narrows the Products list. `wire:ignore.self` keeps the dropdown open or
    shut as the admin left it while Livewire redraws its contents.
--}}
@php($error = $fieldErrors['category_ids'] ?? null)

<div class="col-md-6" data-invalid="{{ $error ? 'true' : 'false' }}">
    <label class="form-label" for="category_search">
        Categories @if ($byCategory)<span class="txt-danger">*</span>@endif
    </label>

    <details class="border rounded" wire:ignore.self @if ($error) open @endif>
        <summary class="form-select" aria-describedby="category_ids-help">
            {{ count($chosenCategories) === 0 ? ($manual ? 'All categories' : 'Choose categories') : count($chosenCategories).' chosen' }}
        </summary>
        <div class="p-2">
            <input id="category_search" type="search" class="form-control form-control-sm mb-2" placeholder="Search categories"
                   wire:model.live.debounce.300ms="categorySearch" autocomplete="off" maxlength="100" x-on:keydown.enter.prevent
                   aria-invalid="{{ $error ? 'true' : 'false' }}" aria-describedby="category_ids-error category_ids-help">
            <div role="group" aria-label="Categories" class="overflow-auto" style="max-height: 15rem">
                @forelse ($categoryOptions as $category)
                    <div class="form-check" wire:key="category-option-{{ $category->id }}">
                        <input class="form-check-input" type="checkbox" id="category-option-{{ $category->id }}"
                               wire:click="toggleCategory({{ $category->id }})" @checked(in_array($category->id, $categoryIds, true))>
                        <label class="form-check-label" for="category-option-{{ $category->id }}">
                            {{ $category->name }}@unless ($category->is_active) <span class="badge badge-light-secondary">Off</span>@endunless
                        </label>
                    </div>
                @empty
                    <p class="form-text mb-0">No category matches.</p>
                @endforelse
            </div>
            @if ($moreCategories)
                <p class="form-text mb-0">Showing the first {{ \Florex\Offers\Http\Livewire\Admin\OfferProductPicker::LIMIT }}, refine your search.</p>
            @endif
        </div>
    </details>

    <ul class="list-inline mt-2 mb-0" aria-label="Chosen categories">
        @foreach ($chosenCategories as $category)
            <li class="list-inline-item mb-1" wire:key="category-chip-{{ $category->id }}">
                <span class="badge badge-light-primary d-inline-flex align-items-center gap-1">
                    {{ $category->name }}
                    <button type="button" class="btn-close" style="font-size: .55rem" aria-label="Remove {{ $category->name }}"
                            wire:click="toggleCategory({{ $category->id }})"></button>
                </span>
                <input type="hidden" name="category_ids[]" value="{{ $category->id }}">
            </li>
        @endforeach
    </ul>

    @if ($error)
        <div class="invalid-feedback d-block" id="category_ids-error" role="alert">{{ $error }}</div>
    @else
        <div class="form-text" id="category_ids-help">
            {{ $manual ? 'Optional: narrows the Products list below.' : 'The offer shows every product in these categories.' }}
        </div>
    @endif
</div>
