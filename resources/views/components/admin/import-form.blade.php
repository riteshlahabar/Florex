{{--
    A list screen's import, as a Cuba card that opens with Bootstrap's collapse.

    The columns listed are the screen's export headings on purpose: export,
    edit in Excel, import the same file back. Rows are matched on the natural
    key named in `$matchedOn`, so an exported row updates rather than
    duplicates.
--}}
@props(['action', 'headings' => [], 'matchedOn' => null])

@php($open = $errors->has('file'))
{{-- The Slug column is optional and backend-only: without it a row matches on its name. --}}
@php($panelId = 'import-'.substr(md5($action), 0, 8))

<div class="card">
    <div class="card-header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5>Import from a spreadsheet</h5>
                <p class="f-m-light mt-1 mb-0">CSV, XLSX or XLS</p>
            </div>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}"
                    aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $panelId }}">
                <i data-feather="upload"></i> Import
            </button>
        </div>
    </div>
    <div @class(['collapse', 'show' => $open]) id="{{ $panelId }}">
        <div class="card-body">
            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <x-admin.field name="file" label="File" :required="true" col="col-md-6">
                    <input id="file" class="form-control" type="file" name="file" accept=".csv,.xlsx,.xls" required
                           aria-invalid="{{ $errors->has('file') ? 'true' : 'false' }}" aria-describedby="file-error">
                </x-admin.field>

                @if ($headings !== [])
                    <div class="col-12">
                        <p class="f-light mb-0">
                            First row is the headings: <code>{{ implode(', ', array_diff($headings, ['Slug'])) }}</code>.
                            @if ($matchedOn)
                                A row whose <strong>{{ $matchedOn }}</strong> already exists updates it; any other row is added.
                            @endif
                            Every row is checked first &mdash; if one is wrong, nothing is imported.
                        </p>
                    </div>
                @endif

                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
