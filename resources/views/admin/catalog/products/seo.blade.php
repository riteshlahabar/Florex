{{-- The product page's address and its search engine texts. All optional. --}}
<x-admin.card title="Search engines">
    <div class="row g-3">
        <x-admin.field :form="$form" name="slug" label="Page address"
                       :help="$product ? 'Changing it breaks old links to this product.' : 'e.g. red-rose-bouquet. Empty is made from the name.'">
            <input id="slug" class="form-control" name="slug" maxlength="200" value="{{ $form->old('slug', $product?->slug) }}"
                   aria-invalid="{{ $form->hasError('slug') ? 'true' : 'false' }}" aria-describedby="slug-error">
        </x-admin.field>
        <x-admin.field :form="$form" name="meta_title" label="Page title" help="Shown in the browser tab and in search results. Empty uses the name.">
            <input id="meta_title" class="form-control" name="meta_title" maxlength="255" value="{{ $form->old('meta_title', $product?->meta_title) }}"
                   aria-invalid="{{ $form->hasError('meta_title') ? 'true' : 'false' }}" aria-describedby="meta_title-error">
        </x-admin.field>
        <x-admin.field :form="$form" name="meta_description" label="Page description" col="col-12" help="One or two lines shown under the title in search results.">
            <input id="meta_description" class="form-control" name="meta_description" maxlength="255"
                   value="{{ $form->old('meta_description', $product?->meta_description) }}"
                   aria-invalid="{{ $form->hasError('meta_description') ? 'true' : 'false' }}" aria-describedby="meta_description-error">
        </x-admin.field>
    </div>
</x-admin.card>
