<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de avisos clínicos</title>
    <link rel="stylesheet" href="{{ public_path('css/pdf.css') }}">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color:#18233f; }
        h3 { text-align:center; margin:24px 0 4px; }
        .subtitle { text-align:center; font-size:10px; margin:0 0 16px; }
        table { border-collapse:collapse; width:100%; }
        th, td { border:1px solid #cbd0d6; padding:6px; vertical-align:top; }
        th { background:#343a40; color:#fff; text-align:center; }
        tr:nth-child(even) td { background:#f4f5f7; }
    </style>
</head>
<body>
    <header class="left xx-small">Empresa: {{ $sucursal->empresa->razon_social ?? '—' }} | Sucursal: {{ $sucursal->nombrecomercial }}</header>
    <header class="right xx-small">{{ now()->format('d/m/Y H:i') }}</header>
    <footer class="xx-small">Copyright &copy; {{ date('Y') }}. Garzasoft. Todos los derechos reservados.</footer>
    @php
        $tipoFiltro = ['CITA'=>'Recordatorio de cita','CUMPLEMES'=>'Cumple-mes'][$filters['tipo'] ?? ''] ?? 'Todos';
        $estadoFiltro = ['PENDIENTE'=>'Pendiente','ENVIANDO'=>'Enviando','ENVIADO'=>'Enviado','FALLIDO'=>'Fallido','INCIERTO'=>'Incierto'][$filters['estado'] ?? ''] ?? 'Todos';
    @endphp
    <h3>Reporte de avisos clínicos</h3>
    <p class="subtitle">Tipo: {{ $tipoFiltro }} | Estado: {{ $estadoFiltro }}@if(!empty($filters['q'])) | Búsqueda: {{ $filters['q'] }}@endif</p>
    <table class="xx-small">
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Paciente</th><th>Teléfono</th><th>Estado</th><th>Servicio / cita</th><th>Detalle</th></tr></thead>
        <tbody>
            @forelse($rows as $aviso)
                @php($esDemo = str_starts_with($aviso->clave, 'demo:avisos:'))
                <tr>
                    <td>{{ optional($aviso->fecha_evento)->format('d/m/Y') }}</td>
                    <td>{{ $aviso->tipo === 'CITA' ? 'Recordatorio de cita' : 'Cumple-mes' }}</td>
                    <td>{{ trim(($aviso->paciente?->nombres ?? '').' '.($aviso->paciente?->apellidos ?? '')) ?: 'Paciente no disponible' }}</td>
                    <td>{{ $aviso->telefono }}</td>
                    <td>{{ $esDemo ? 'Prueba · ' : '' }}{{ ['PENDIENTE'=>'Pendiente','ENVIANDO'=>'Enviando','ENVIADO'=>'Enviado','FALLIDO'=>'Fallido','INCIERTO'=>'Incierto'][$aviso->estado] ?? $aviso->estado }}</td>
                    <td>{{ $aviso->cita?->servicio?->nombre ?? '—' }}@if($aviso->cita)<br>{{ $aviso->cita->inicio?->format('d/m/Y H:i') }}@endif</td>
                    <td>{{ $esDemo ? 'Registro de demostración; no enviado a WhatsApp.' : ($aviso->error ?: ($aviso->enviado_at?->format('d/m/Y H:i') ?? 'Pendiente')) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center">No hay avisos que coincidan con los filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="xx-small">Total de avisos: {{ $rows->count() }}</p>
</body>
</html>
