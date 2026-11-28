<div class="table-responsive">
    <table class="table table-sm align-middle analytics-table">
        <thead class="table-light">
            <tr>
                @foreach($columns as [$label])
                    <th scope="col">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    @foreach($columns as $key => $column)
                        <td>{{ $cell($record, $key) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="text-muted text-center py-4">{{ __('Nenhum resultado para os filtros selecionados.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
