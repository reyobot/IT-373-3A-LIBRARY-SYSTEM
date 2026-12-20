@props(['title', 'count' => null, 'headers' => [], 'pager' => null, 'tableClass' => ''])

<section class="panel data-table-card">
    <header class="data-table-header">
        <h2>{{ $title }}</h2>
        @if (! is_null($count))
            <span class="data-table-count">{{ $count }} {{ $count == 1 ? 'record' : 'records' }}</span>
        @endif
    </header>
    <div class="table-scroll">
        <table class="data-table {{ $tableClass }}">
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @if ($pager)
        <div class="data-table-pager">{{ $pager }}</div>
    @endif
</section>
