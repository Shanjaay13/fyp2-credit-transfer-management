<link rel="stylesheet" href="{{ asset('css/exemption-sheet.css') }}?v=20261128a">
<section class="worksheet-document" aria-label="University exemption assessment worksheet">
    <div class="worksheet-actions">
        <strong>{{ ucfirst($assessment?->status ?? 'Not started') }} · {{ $assessment ? 'Version '.$assessment->version : 'No saved assessment' }}</strong>
        <a href="{{ route('exemptions.export', [$a, 'format' => 'xlsx', 'version' => $assessment?->id]) }}">Download Excel</a>
        <a href="{{ route('exemptions.export', [$a, 'format' => 'csv', 'version' => $assessment?->id]) }}">Download CSV</a>
        <div class="worksheet-zoom" hidden role="group" aria-label="Worksheet zoom">
            <button type="button" data-zoom="out" aria-label="Zoom out">−</button>
            <output aria-label="Worksheet zoom level">100%</output>
            <button type="button" data-zoom="in" aria-label="Zoom in">+</button>
            <button type="button" data-zoom="fit">Fit to window</button>
            <button type="button" data-zoom="actual">Actual size</button>
        </div>
    </div>
    <p class="worksheet-notice">Academic recommendation only. Signatures are not generated. Printed percentage labels belong to the supplied template; configured university policy governs the actual award.</p>
    <div class="worksheet-scroll">
        <div class="worksheet-page">
            <div class="worksheet-paper">
                <img class="worksheet-logo" src="{{ asset('images/exemption-logo.png') }}" alt="Raffles University">
                <table class="exemption-sheet">
                    <colgroup>
                        @for ($c = 1; $c <= 12; $c++)
                            @php($width = collect($template['columns'])->first(fn ($col) => (int) $col['min'] <= $c && (int) $col['max'] >= $c)['width'] ?? 10)
                            <col style="width: {{ $width * 7 }}px">
                        @endfor
                    </colgroup>
                    <tbody>
                        @for ($r = 6; $r <= 73; $r++)
                            @php($height = $template['heights'][$r] ?? 20)
                            <tr style="min-height: {{ $height }}pt">
                                @foreach (range('A', 'L') as $col)
                                    @php($ref = $col.$r)
                                    {{-- Let the committee label use the full verification column in the preview. --}}
                                    @continue(isset($covered[$ref]) || in_array($ref, ['F67', 'G67', 'H67'], true))
                                    <td colspan="{{ $ref === 'E67' ? 4 : ($spans[$ref]['cols'] ?? 1) }}"
                                        rowspan="{{ $spans[$ref]['rows'] ?? 1 }}"
                                        @class(['worksheet-committee' => $ref === 'E67'])
                                        style="{{ $template['cells'][$ref]['css'] ?? '' }}; height: {{ $height }}pt">{{ $values[$ref] ?? '' }}</td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
