{{--
    A list screen's import, as a Cuba card that opens with Bootstrap's collapse.

    The import reads the screen's export headings: export, edit in Excel,
    import the same file back. No explanatory text on the card (owner,
    18-12-2026); `headings` and `matchedOn` are still accepted from callers.
--}}
@props(['action', 'headings' => [], 'matchedOn' => null])

@php($open = $errors->has('file'))
@php($panelId = 'import-'.substr(md5($action), 0, 8))

<div class="card">
    <div class="card-header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5>Import from a spreadsheet</h5>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}"
                    aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $panelId }}">
                <i data-feather="upload"></i> Import
            </button>
        </div>
    </div>
    <div @class(['collapse', 'show' => $open]) id="{{ $panelId }}">
        <div class="card-body">
            <form novalidate method="POST" action="{{ $action }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <x-admin.field name="file" label="File" :required="true" col="col-md-6">
                    <input id="file" class="form-control" type="file" name="file" accept=".csv,.xlsx,.xls" required
                           aria-invalid="{{ $errors->has('file') ? 'true' : 'false' }}" aria-describedby="file-error">
                </x-admin.field>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
