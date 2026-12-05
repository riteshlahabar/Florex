{{--
    A list screen's import.

    The columns listed are the screen's export headings on purpose: export,
    edit in Excel, import the same file back. Rows are matched on the natural
    key named in `$matchedOn`, so an exported row updates rather than
    duplicates.
--}}
@props(['action', 'headings' => [], 'matchedOn' => null])

<details class="card import" @if($errors->has('file')) open @endif>
    <summary><strong>Import from a spreadsheet</strong> <span class="muted">CSV, XLSX or XLS</span></summary>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" style="margin-top:12px">
        @csrf
        <x-admin.field name="file" label="File" :required="true">
            <input id="file" type="file" name="file" accept=".csv,.xlsx,.xls" required
                   aria-invalid="{{ $errors->has('file') ? 'true' : 'false' }}" aria-describedby="file-error">
        </x-admin.field>

        @if ($headings !== [])
            <p class="sub">
                First row is the headings: <span class="mono">{{ implode(', ', $headings) }}</span>.
                @if ($matchedOn)
                    A row whose <strong>{{ $matchedOn }}</strong> already exists updates it; any other row is added.
                @endif
                Every row is checked first &mdash; if one is wrong, nothing is imported.
            </p>
        @endif

        <button type="submit" class="brand">Import</button>
    </form>
</details>
