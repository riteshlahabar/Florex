{{--
    The FAQ block's questions - the site's one FAQ list, also shown on the FAQ
    page and in the app. Rows post as `faqs[key][...]` in the order shown;
    `faqs_present` makes an emptied list a real submission. Add, remove (x)
    and up / down come from public/admin/js/home-faqs.js; without it the rows
    still save as shown. After a refused save the rows come back as typed.

    $faqs, $faqGroups  from the form
--}}
@php
    $rows = is_array(old('faqs'))
        ? collect(old('faqs'))->map(fn ($row) => (array) $row)
        : $faqs->mapWithKeys(fn ($faq) => ['f'.$faq->id => [
            'id' => $faq->id, 'category' => $faq->category, 'question' => $faq->question,
            'answer' => $faq->answer, 'is_active' => $faq->is_active,
        ]]);
    $listError = $errors->first('faqs');
@endphp

<div class="col-12" data-invalid="{{ $listError ? 'true' : 'false' }}" data-home-faqs>
    <label class="form-label">Questions <span class="txt-danger">*</span></label>
    <div class="form-text mt-0 mb-2">These are the site's FAQs: the FAQ page and the app show all the active ones, grouped.</div>
    <input type="hidden" name="faqs_present" value="1">

    <datalist id="faq-groups">
        @foreach ($faqGroups as $group)
            <option value="{{ $group }}"></option>
        @endforeach
    </datalist>

    <div class="d-flex flex-column gap-2" data-faq-rows>
        @foreach ($rows as $key => $row)
            @include('admin.content.home.faq-row', ['key' => $key, 'row' => $row])
        @endforeach
    </div>

    <template data-faq-template>
        @include('admin.content.home.faq-row', ['key' => '__KEY__', 'row' => ['category' => 'General', 'is_active' => true]])
    </template>

    @if ($listError)
        <div class="invalid-feedback d-block" role="alert">{{ $listError }}</div>
    @endif
    <button type="button" class="btn btn-outline-primary btn-sm mt-2" data-faq-add>+ Add a question</button>
</div>

<script src="{{ asset('admin/js/home-faqs.js') }}?v={{ filemtime(public_path('admin/js/home-faqs.js')) }}" defer></script>
