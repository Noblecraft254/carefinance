@php $numeric = $report['numeric'] ?? []; $cols = count($report['columns']); @endphp
<table class="table table-sm report-table">
    <thead><tr>
        @foreach ($report['columns'] as $i => $c)<th class="{{ in_array($i, $numeric, true) ? 'num' : '' }}">{{ $c }}</th>@endforeach
    </tr></thead>
    <tbody>
    @forelse ($report['rows'] as $row)
        @php $type = $row['type'] ?? 'row'; @endphp
        @if ($type === 'section')
            <tr class="section-row"><td colspan="{{ $cols }}">{{ $row['label'] }}</td></tr>
        @else
            <tr class="{{ $type === 'total' ? 'fw-semibold total-row' : '' }}">
                @foreach ($row['cells'] as $i => $cell)
                    <td class="{{ in_array($i, $numeric, true) ? 'num' : '' }}">{{ in_array($i, $numeric, true) && is_numeric($cell) ? number_format((float) $cell, 2) : $cell }}</td>
                @endforeach
            </tr>
        @endif
    @empty
        <tr><td colspan="{{ $cols }}" class="text-muted p-3">Nothing to show for these filters.</td></tr>
    @endforelse
    </tbody>
</table>
