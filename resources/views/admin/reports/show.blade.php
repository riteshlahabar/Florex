{{-- One report: $title, and $report as the name of its table (routes/admin/reports.php). --}}
<x-admin.layout :title="$title.' report'" :breadcrumbs="['Reports' => null, $title => null]">
    @livewire($report)
</x-admin.layout>
