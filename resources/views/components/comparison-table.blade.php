{{-- Семантическая таблица сравнения: строки и заголовки передаются массивами,
     чтобы контент-менеджер мог формировать сравнение без вёрстки. --}}
@props(['headers' => [], 'rows' => [], 'caption' => null])

<div class="table-wrap">
    <table class="comparison-table">
        @if ($caption)
            <caption>{{ $caption }}</caption>
        @endif
        @if (!empty($headers))
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach (array_values($row) as $index => $cell)
                        @if ($index === 0)
                            <th scope="row">{{ $cell }}</th>
                        @else
                            <td>{{ $cell }}</td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
