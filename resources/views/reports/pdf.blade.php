<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; color: #1d4ed8; }
        .meta { color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        th { background: #e2e8f0; font-size: 9px; }
    </style>
</head>
<body>
    <h2>{{ $companyName }} — {{ $title }}</h2>
    <div class="meta">Generated on {{ now()->format('d M Y, H:i') }}</div>
    <table>
        <thead>
            <tr>@foreach($columns as $c)<th>{{ $c }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
