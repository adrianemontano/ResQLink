@props(['paginator', 'perPage' => 10, 'preserveArrayParameters' => false])

<div class="resqlink-pagination">
    @if ($paginator->hasPages())
        {{ $paginator->onEachSide(2)->links('vendor.pagination.resqlink') }}
    @endif

    <form class="resqlink-pagination-size" method="GET" action="{{ url()->current() }}">
        @foreach (request()->except(['page', 'per_page']) as $key => $value)
            @if (is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @elseif ($preserveArrayParameters && is_array($value))
                @foreach ($value as $selectedValue)
                    @if (is_scalar($selectedValue))
                        <input type="hidden" name="{{ $key }}[]" value="{{ $selectedValue }}">
                    @endif
                @endforeach
            @endif
        @endforeach

        <x-dropdown
            id="resqlink-pagination-per-page"
            name="per_page"
            :options="['10' => '10 / page', '25' => '25 / page', '50' => '50 / page']"
            :value="(string) $perPage"
            placeholder="Items per page"
        />
    </form>
</div>

@once
    <script>
        document.addEventListener('change', (event) => {
            if (!event.target.matches('#resqlink-pagination-per-page [data-dropdown-value]')) return;
            event.target.form?.requestSubmit();
        });
    </script>
@endonce
