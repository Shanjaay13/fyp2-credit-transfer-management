<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $document->original_name }} · Evidence preview</title>
    <style>
        body { font: 1rem/1.5 system-ui, sans-serif; margin: 0; padding: clamp(1rem, 4vw, 3rem); color: #24344b; }
        h1 { font-size: clamp(1.4rem, 3vw, 2rem); line-height: 1.2; margin: 0; overflow-wrap: anywhere; }
        .preview-header { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .75rem 1.5rem; margin-bottom: 1.75rem; }
        a { color: #194b84; }
        details + details { margin-top: 1rem; }
        summary { font-weight: 700; cursor: pointer; }
        .sheet { margin-top: .75rem; overflow-x: auto; }
        table { border-collapse: collapse; }
        td { min-width: 4ch; max-width: 48ch; padding: .4rem .65rem; border: 1px solid #d6dfe8; vertical-align: top; white-space: pre-wrap; overflow-wrap: anywhere; }
        .worksheet-table { width: 100%; table-layout: fixed; font-size: .9375rem; }
        .worksheet-table td { min-width: 0; max-width: none; }
        .worksheet-table td:empty { padding-block: .25rem; }
        .worksheet-table .sheet-heading { background: #f2f6fa; font-weight: 700; padding: .65rem .75rem; }
    </style>
</head>
<body>
    <header class="preview-header">
        <h1>{{ $document->original_name }}</h1>
        <a href="{{ route('applications.document', $document) }}">Download the original file</a>
    </header>
    @if($previewError)
        <p>{{ $previewError }}</p>
    @else
        <p>Preview shows up to 150 rows and 32 columns per section. Scroll sideways on smaller screens.</p>
        @forelse($sheets as $sheet)
            <details @if($loop->first) open @endif>
                <summary>{{ $sheet['name'] }}</summary>
                <div class="sheet" role="region" aria-label="{{ $sheet['name'] }}" tabindex="0">
                    @if(!empty($sheet['widths']))
                        @php($totalWidth = array_sum($sheet['widths']))
                        <table class="worksheet-table" aria-label="{{ $sheet['name'] }}" style="min-width: {{ (int) round($totalWidth * 7.2) }}px">
                            <colgroup>
                                @foreach($sheet['widths'] as $width)
                                    <col style="width: {{ round(100 * $width / $totalWidth, 3) }}%">
                                @endforeach
                            </colgroup>
                            <tbody>
                                @foreach($sheet['rows'] as $row)
                                    <tr>
                                        @foreach($row as $cell)
                                            <td @if($cell['height'] > 1) rowspan="{{ $cell['height'] }}" @endif @if($cell['width'] > 1) colspan="{{ $cell['width'] }}" @endif @class(['sheet-heading' => $cell['wide']])>{{ $cell['value'] }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @elseif($sheet['rows'])
                        <table aria-label="{{ $sheet['name'] }}">
                            @foreach(array_slice($sheet['rows'], 0, 150) as $row)
                                <tr>
                                    @for($column = 0, $width = min(32, $row ? max(array_keys($row)) + 1 : 1); $column < $width; $column++)
                                        <td>{{ $row[$column] ?? '' }}</td>
                                    @endfor
                                </tr>
                            @endforeach
                        </table>
                    @else
                        <p>No readable text or cells in this section.</p>
                    @endif
                </div>
            </details>
        @empty
            <p>No readable sections found.</p>
        @endforelse
    @endif
</body>
</html>
