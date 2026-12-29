{{--
    A report: the days and what is counted, totals over all rows, then the shared
    list table. Handed by App\Support\Admin\Reports\ReportTable: $period, $basis,
    $totals (label => figure) and everything admin.tables.shell takes.
--}}
<div>
    <div class="card">
        <div class="card-body">
            <h5 class="mb-1">{{ $period }}</h5>
            <p @class(['f-light', 'mb-0' => $totals === [], 'mb-4' => $totals !== []])>{{ $basis }}</p>
            @if ($totals !== [])
                <div class="row row-cols-xxl-6 row-cols-lg-4 row-cols-2 g-3">
                    @foreach ($totals as $label => $figure)
                        <div class="col">
                            <h5 class="mb-1">{{ $figure }}</h5>
                            <span class="f-light">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @include('admin.tables.shell')
</div>
