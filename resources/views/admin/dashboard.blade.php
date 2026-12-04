<x-admin.layout title="FLOREX admin" :queue-count="$awaitingConfirmation">
    <h1>Dashboard</h1>
    <p class="sub">Today at FLOREX.</p>

    {{--
        Business rule 5: these customers have already paid and are waiting for
        a human to accept their order. It is the only number on this screen
        that someone has to act on, so it is the only one shown until the
        screens that own the others are built.
    --}}
    <table>
        <tr>
            <th>Needs attention</th>
            <th>Count</th>
        </tr>
        <tr>
            <td><a href="{{ route('admin.orders.queue') }}">Orders awaiting confirmation</a></td>
            <td><strong>{{ $awaitingConfirmation }}</strong></td>
        </tr>
    </table>
</x-admin.layout>
