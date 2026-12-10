@extends('layouts.app')

@section('template_title') Ticket {{ $ticket->numero }} @endsection

@section('content')
<div class="main-body clinica-crud-page ticket-page">
    <div class="row" style="margin-top:0"><div class="col s12"><div class="card main-content"><div class="card-content">
        @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
        <div class="ticket-page-actions no-print"><a href="{{ route('tickets.index',['fecha'=>$ticket->fecha->toDateString()]) }}" class="btn-flat btn-cargar-crud ticket-back-to-list" data-icono="fa-solid fa-ticket" data-titulo="Tickets de atención"><i class="fa-solid fa-arrow-left left"></i>Volver</a><button onclick="window.print()" type="button" class="btn waves-effect waves-light"><i class="fa-solid fa-print left"></i>Imprimir</button></div>
        <article class="ticket-print-card">
            <div class="ticket-print-header"><div><h3>{{ $ticket->sucursal->nombrecomercial ?? 'PULSO+' }}</h3><p>Ticket de atención clínica</p></div><div class="ticket-print-number"><span>N.º</span><strong>{{ $ticket->numero }}</strong></div></div>
            <div class="ticket-print-info"><div><small>Paciente</small><strong>{{ $ticket->paciente->apellidos }} {{ $ticket->paciente->nombres }}</strong><span>{{ $ticket->paciente->tipo_documento }} {{ $ticket->paciente->numero_documento ?: '—' }}</span></div><div><small>Fecha del ticket</small><strong>{{ $ticket->fecha->format('d/m/Y') }}</strong></div><div><small>Fecha de atención</small><strong>{{ $ticket->fecha_atencion->format('d/m/Y') }}</strong></div><div><small>Tipo y condición</small><strong>{{ $ticket->tipo_paciente }} · {{ $ticket->condicion }}</strong><span>{{ $ticket->plan ?: 'Sin plan indicado' }}</span></div></div>
            <div class="table-scroll"><table class="ticket-detail-table ticket-show-table"><thead><tr><th>Cant.</th><th>Rubro / servicio</th><th>Profesional</th><th>Precio</th><th>Descuento</th><th>Hospital</th><th>Profesional</th><th>Subtotal</th></tr></thead><tbody>@foreach($ticket->detalles as $detail)<tr><td>{{ number_format($detail->cantidad,2) }}</td><td>{{ $detail->descripcion }}</td><td>{{ $detail->profesional ? trim($detail->profesional->nombres.' '.$detail->profesional->apellidos) : '—' }}</td><td>S/ {{ number_format($detail->precio,2) }}</td><td>{{ $detail->descuento_tipo==='PORCENTAJE' ? number_format($detail->descuento,2).'%' : 'S/ '.number_format($detail->descuento,2) }}</td><td>S/ {{ number_format($detail->participacion_hospital,2) }}</td><td>S/ {{ number_format($detail->participacion_profesional,2) }}</td><td>S/ {{ number_format($detail->subtotal,2) }}</td></tr>@endforeach</tbody><tfoot><tr><th colspan="7" class="right-align">TOTAL</th><th>S/ {{ number_format($ticket->total,2) }}</th></tr></tfoot></table></div>
            <div class="ticket-print-footer"><span>Estado: {{ $ticket->estado }}</span><span>Emitido {{ $ticket->created_at->format('d/m/Y H:i') }}</span></div>
        </article>
    </div></div></div></div>
</div>
@endsection
