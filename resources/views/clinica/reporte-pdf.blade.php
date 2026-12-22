<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ public_path('css/pdf.css') }}">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color:#18233f; }
        h2 { text-align:center; margin:20px 0 4px; }
        .subtitle { text-align:center; font-size:10px; margin:0 0 14px; }
        .summary { margin:12px 0; padding:9px; background:#f1f3f6; }
        table { border-collapse:collapse; width:100%; }
        th, td { border:1px solid #cbd0d6; padding:6px; vertical-align:top; }
        th { background:#343a40; color:#fff; text-align:center; }
        tr:nth-child(even) td { background:#f4f5f7; }
        tr.professional-group td { background:#e5eaf2!important; color:#18233f; font-weight:bold; page-break-after:avoid; }
    </style>
</head>
<body>
    <header class="left xx-small">Empresa: {{ $sucursal->empresa->razon_social ?? '—' }} | Sucursal: {{ $sucursal->nombrecomercial }}</header>
    <header class="right xx-small">Generado: {{ now()->format('d/m/Y H:i') }}</header>
    <footer class="xx-small">Copyright &copy; {{ date('Y') }}. Garzasoft. Todos los derechos reservados.</footer>
    <h2>{{ $title }}</h2>
    <p class="subtitle">Periodo: {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }}</p>
    <p class="summary">{{ $resumen }}</p>
    <table class="xx-small">
        <thead><tr>@foreach($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $isProfessionalGroup = isset($row[0])
                        && str_starts_with((string) $row[0], 'PROFESIONAL: ')
                        && collect(array_slice($row, 1))->every(fn ($value) => $value === '');
                @endphp
                @if($isProfessionalGroup)
                    <tr class="professional-group"><td colspan="{{ count($columns) }}">{{ $row[0] }}</td></tr>
                @else
                    <tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
                @endif
            @empty
                <tr><td colspan="{{ count($columns) }}" style="text-align:center">No hay registros para el periodo seleccionado.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
