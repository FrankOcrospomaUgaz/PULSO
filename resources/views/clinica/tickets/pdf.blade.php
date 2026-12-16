<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket de atención N.º {{ $ticket->numero }}</title>
    <style>
        @page { margin: 30px 34px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #18233f; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .topline { height: 7px; background: #223f91; margin: -30px -34px 24px; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        .header td { vertical-align: top; }
        .brand { font-size: 23px; font-weight: bold; letter-spacing: .3px; color: #18233f; }
        .branch { color: #66738d; font-size: 9px; margin-top: 5px; line-height: 1.5; }
        .ticket-label { text-align: right; color: #168f87; text-transform: uppercase; font-size: 9px; font-weight: bold; letter-spacing: 1.1px; }
        .ticket-number { text-align: right; font-size: 24px; font-weight: bold; color: #223f91; margin-top: 5px; }
        .rule { height: 1px; background: #dce2eb; margin: 0 0 18px; }
        .section-title { color: #223f91; font-size: 11px; font-weight: bold; margin: 0 0 9px; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 7px 0; margin: 0 -7px 20px; }
        .summary td { width: 33.333%; vertical-align: top; background: #f4f6fa; border: 1px solid #e2e7ef; padding: 10px 12px; }
        .label { display: block; color: #758097; font-size: 8px; text-transform: uppercase; letter-spacing: .45px; margin-bottom: 5px; }
        .value { display: block; font-size: 11px; font-weight: bold; line-height: 1.45; }
        .muted { color: #66738d; font-weight: normal; }
        .details { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .details th { background: #343a40; color: #fff; text-align: left; padding: 9px 7px; font-size: 8px; }
        .details td { border-bottom: 1px solid #e0e4ea; padding: 9px 7px; vertical-align: top; line-height: 1.4; }
        .details tbody tr:nth-child(even) td { background: #f7f8fa; }
        .num { text-align: right !important; white-space: nowrap; }
        .service { font-weight: bold; }
        .subtext { color: #66738d; font-size: 8px; margin-top: 3px; }
        .total-wrap { width: 100%; margin-top: 16px; }
        .total-wrap td { vertical-align: middle; }
        .status { color: #66738d; font-size: 9px; line-height: 1.6; }
        .total-box { text-align: right; background: #223f91; color: #fff; padding: 11px 16px; min-width: 210px; }
        .total-box span { display: block; font-size: 8px; text-transform: uppercase; letter-spacing: .6px; opacity: .85; }
        .total-box strong { display: block; font-size: 20px; margin-top: 3px; }
        .footer { border-top: 1px solid #dce2eb; color: #7b8496; font-size: 8px; margin-top: 22px; padding-top: 9px; }
    </style>
</head>
<body>
    <div class="topline"></div>
    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ $ticket->sucursal->empresa->razon_social ?? $ticket->sucursal->razonsocial ?? 'Clínica' }}</div>
                <div class="branch">
                    {{ $ticket->sucursal->nombrecomercial ?? 'Sucursal' }}
                    @if($ticket->sucursal->direccion) · {{ $ticket->sucursal->direccion }} @endif
                    @if($ticket->sucursal->ruc) <br>RUC {{ $ticket->sucursal->ruc }} @endif
                    @if($ticket->sucursal->telefonofijo || $ticket->sucursal->telefonomovil)<br>{{ $ticket->sucursal->telefonofijo ?: $ticket->sucursal->telefonomovil }}@endif
                </div>
            </td>
            <td style="width:34%">
                <div class="ticket-label">Comprobante de atención clínica</div>
                <div class="ticket-number">N.º {{ $ticket->numero }}</div>
            </td>
        </tr>
    </table>

    <div class="rule"></div>
    <div class="section-title">Información de atención</div>
    <table class="summary">
        <tr>
            <td>
                <span class="label">Paciente</span>
                <span class="value">{{ trim(($ticket->paciente->apellidos ?? '').' '.($ticket->paciente->nombres ?? '')) ?: 'Paciente no disponible' }}</span>
                <span class="subtext">{{ $ticket->paciente->tipo_documento ?? 'Documento' }} {{ $ticket->paciente->numero_documento ?? '—' }}</span>
            </td>
            <td>
                <span class="label">Fecha del ticket</span>
                <span class="value">{{ $ticket->fecha?->format('d/m/Y') ?? '—' }}</span>
                <span class="label" style="margin-top:8px">Fecha de atención</span>
                <span class="value">{{ $ticket->fecha_atencion?->format('d/m/Y') ?? '—' }}</span>
            </td>
            <td>
                <span class="label">Tipo y condición</span>
                <span class="value">{{ $ticket->tipo_paciente }} · {{ $ticket->condicion }}</span>
                <span class="label" style="margin-top:8px">Plan o convenio</span>
                <span class="value muted">{{ $ticket->plan ?: 'Sin plan indicado' }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">Detalle de servicios y productos</div>
    <table class="details">
        <thead>
            <tr>
                <th style="width:5%">Cant.</th>
                <th style="width:25%">Servicio / detalle</th>
                <th style="width:17%">Profesional</th>
                <th class="num" style="width:10%">Precio unit.</th>
                <th class="num" style="width:10%">Descuento</th>
                <th class="num" style="width:11%">Hospital</th>
                <th class="num" style="width:11%">Profesional</th>
                <th class="num" style="width:11%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ticket->detalles as $detalle)
                @php
                    $descuento = (float) $detalle->descuento;
                    $descuentoLabel = $detalle->descuento_tipo === 'PORCENTAJE'
                        ? number_format($descuento, 2).' %'
                        : 'S/ '.number_format($descuento, 2);
                @endphp
                <tr>
                    <td class="num">{{ number_format((float) $detalle->cantidad, 2) }}</td>
                    <td>
                        <span class="service">{{ $detalle->producto->descripcion ?? $detalle->servicio->nombre ?? $detalle->descripcion ?? 'Servicio o producto' }}</span>
                        @if($detalle->servicio?->especialidad)<div class="subtext">{{ $detalle->servicio->especialidad }}</div>@endif
                    </td>
                    <td>{{ trim(($detalle->profesional->apellidos ?? '').' '.($detalle->profesional->nombres ?? '')) ?: '—' }}</td>
                    <td class="num">S/ {{ number_format((float) $detalle->precio, 2) }}</td>
                    <td class="num">{{ $descuentoLabel }}</td>
                    <td class="num">S/ {{ number_format((float) $detalle->participacion_hospital, 2) }}</td>
                    <td class="num">S/ {{ number_format((float) $detalle->participacion_profesional, 2) }}</td>
                    <td class="num"><strong>S/ {{ number_format((float) $detalle->subtotal, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="total-wrap">
        <tr>
            <td class="status">
                Estado: <strong>{{ $ticket->estado }}</strong><br>
                Registrado por: {{ $ticket->usuario->name ?? 'Usuario del sistema' }}
                @if($ticket->created_at)<br>Emitido el {{ $ticket->created_at->format('d/m/Y H:i') }}@endif
            </td>
            <td style="width:240px">
                <div class="total-box"><span>Total de atención</span><strong>S/ {{ number_format((float) $ticket->total, 2) }}</strong></div>
            </td>
        </tr>
    </table>
    <div class="footer">Documento informativo de atención clínica · {{ $ticket->sucursal->nombrecomercial ?? 'Clínica' }}</div>
</body>
</html>
