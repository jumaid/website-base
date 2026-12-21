<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $table->title }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .muted { color: #6b7280; }
        .header { width: 100%; margin-bottom: 14px; }
        .header td { vertical-align: top; }
        .right { text-align: right; }
        table.details { border-collapse: collapse; margin-bottom: 10px; }
        table.details td { padding: 1px 10px 1px 0; }
        table.lines { width: 100%; border-collapse: collapse; }
        table.lines th { text-align: left; border-bottom: 1px solid #d1d5db; padding: 5px 4px; font-size: 9px; text-transform: uppercase; color: #6b7280; }
        table.lines th.num, table.lines td.num { text-align: right; white-space: nowrap; }
        table.lines td { border-bottom: 1px solid #f3f4f6; padding: 4px; vertical-align: top; }
        table.lines tr.heading td { font-weight: bold; background: #f9fafb; }
        table.lines tr.total td { font-weight: bold; border-top: 1px solid #9ca3af; }
        .notes { margin-top: 12px; }
        .notes p { margin: 2px 0; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <strong style="font-size: 12px;">{{ $business->name ?: config('app.name') }}</strong><br>
                @if ($business->tax_identification_number)
                    <span class="muted">TIN {{ $business->tax_identification_number }}</span>
                @endif
            </td>
            <td class="right">
                <h1>{{ $table->title }}</h1>
                @if ($table->subtitle !== '')
                    <div>{{ $table->subtitle }}</div>
                @endif
                <div class="muted">Generated {{ $generatedAt }}</div>
            </td>
        </tr>
    </table>

    @if ($table->details !== [])
        <table class="details">
            @foreach ($table->details as $detail)
                <tr>
                    <td class="muted">{{ $detail['label'] }}</td>
                    <td>{{ $detail['value'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <table class="lines">
        <thead>
            <tr>
                @foreach ($table->columns as $column)
                    <th class="{{ in_array($column['type'], ['money', 'number', 'percent'], true) ? 'num' : '' }}">{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($table->rows as $row)
                <tr class="{{ $row['style'] }}">
                    @foreach ($table->columns as $index => $column)
                        <td class="{{ in_array($column['type'], ['money', 'number', 'percent'], true) ? 'num' : '' }}"
                            @if ($index === 0 && $row['indent'] > 0) style="padding-left: {{ 4 + ($row['indent'] * 12) }}px;" @endif>
                            {{ $table->formatted($row, $column) }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($table->notes !== [])
        <div class="notes muted">
            @foreach ($table->notes as $note)
                <p>{{ $note }}</p>
            @endforeach
        </div>
    @endif
</body>
</html>
