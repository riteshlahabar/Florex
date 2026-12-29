{{-- One line of any report. $row is ['cells' => key => value, 'links' => key => url]. --}}
<tr>
    @foreach ($columns as $column)
        @php($cell = $row['cells'][$column->key] ?? null)
        <td @class(['text-end text-nowrap' => $column->numeric])>
            @if ($cell === null || $cell === '')
                &mdash;
            @elseif (isset($row['links'][$column->key]))
                <a href="{{ $row['links'][$column->key] }}" class="f-w-500">{{ $cell }}</a>
            @else
                {{ $cell }}
            @endif
        </td>
    @endforeach
</tr>
