@extends('layouts.app')

@section('template_title') Ticket {{ $ticket->numero }} @endsection

@section('content')
<div class="main-body clinica-crud-page">
    <div class="row">
        <div class="col s12">
            <div class="card main-content">
                <div class="card-content">
                    <div class="row no-print">
                        <div class="col s12">
                            <a href="{{ route('tickets.index', ['fecha' => $ticket->fecha->toDateString()]) }}"
                               class="btn-flat btn-cargar-crud"
                               data-icono="fa-solid fa-ticket"
                               data-titulo="Tickets de atención">
                                <i class="fa-solid fa-arrow-left left"></i>Volver
                            </a>
                            <a href="{{ route('pacientes-clinicos.historia', $ticket->paciente_id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Historia clínica | {{ $ticket->paciente->nombres }} {{ $ticket->paciente->apellidos }}">
                                <i class="fa-solid fa-file-medical left"></i>Historia clínica
                            </a>
                            <button onclick="window.print()" type="button" class="btn waves-effect waves-light">
                                <i class="fa-solid fa-print left"></i>Imprimir
                            </button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col s12 m8">
                            <h4>{{ $ticket->sucursal->nombrecomercial ?? 'PULSO+' }}</h4>
                            <p class="grey-text text-darken-1">Ticket de atención clínica</p>
                        </div>
                        <div class="col s12 m4 right-align">
                            <span class="grey-text text-darken-1">N.º de ticket</span>
                            <h4>{{ $ticket->numero }}</h4>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <div class="row">
                        <div class="col s12 m6 l3">
                            <div class="card-panel grey lighten-5">
                                <span class="grey-text text-darken-1">Paciente</span>
                                <p><strong>{{ $ticket->paciente->apellidos }} {{ $ticket->paciente->nombres }}</strong></p>
                                <p>{{ $ticket->paciente->tipo_documento }}: {{ $ticket->paciente->numero_documento ?: '—' }}</p>
                            </div>
                        </div>
                        <div class="col s12 m6 l3">
                            <div class="card-panel grey lighten-5">
                                <span class="grey-text text-darken-1">Fecha del ticket</span>
                                <p><strong>{{ $ticket->fecha->format('d/m/Y') }}</strong></p>
                            </div>
                        </div>
                        <div class="col s12 m6 l3">
                            <div class="card-panel grey lighten-5">
                                <span class="grey-text text-darken-1">Fecha de atención</span>
                                <p><strong>{{ $ticket->fecha_atencion->format('d/m/Y') }}</strong></p>
                            </div>
                        </div>
                        <div class="col s12 m6 l3">
                            <div class="card-panel grey lighten-5">
                                <span class="grey-text text-darken-1">Tipo de paciente</span>
                                <p><strong>{{ $ticket->tipo_paciente }}</strong></p>
                                <span class="grey-text text-darken-1">Condición</span>
                                <p><strong>{{ $ticket->condicion }}</strong></p>
                                @if($ticket->plan)
                                    <span class="grey-text text-darken-1">Plan o convenio</span>
                                    <p><strong>{{ $ticket->plan }}</strong></p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="table-scroll">
                        <table class="highlight striped centered nowrap">
                            <thead class="thead-custom">
                                <tr>
                                    <th>Cant.</th>
                                    <th>Tipo / servicio o producto</th>
                                    <th>Profesional</th>
                                    <th>Precio</th>
                                    <th>Descuento</th>
                                    <th>Hospital</th>
                                    <th>Parte profesional</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($ticket->detalles as $detail)
                                    <tr>
                                        <td>{{ number_format((float) $detail->cantidad, 2) }}</td>
                                        <td><span class="ticket-item-kind {{ $detail->producto_id ? 'ticket-item-kind-product' : 'ticket-item-kind-service' }}">{{ $detail->producto_id ? 'PRODUCTO' : 'SERVICIO' }}</span> {{ $detail->producto?->descripcion ?: $detail->servicio?->nombre ?: $detail->descripcion }}</td>
                                        <td>{{ $detail->profesional ? trim($detail->profesional->nombres.' '.$detail->profesional->apellidos) : '—' }}</td>
                                        <td>S/ {{ number_format((float) $detail->precio, 2) }}</td>
                                        <td>{{ $detail->descuento_tipo === 'PORCENTAJE' ? number_format((float) $detail->descuento, 2).'%' : 'S/ '.number_format((float) $detail->descuento, 2) }}</td>
                                        <td>S/ {{ number_format((float) $detail->participacion_hospital, 2) }}</td>
                                        <td>S/ {{ number_format((float) $detail->participacion_profesional, 2) }}</td>
                                        <td>S/ {{ number_format((float) $detail->subtotal, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="7" class="right-align">TOTAL</th>
                                    <th>S/ {{ number_format((float) $ticket->total, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="divider"></div>
                    <div class="row">
                        <div class="col s12 m6">
                            <span class="grey-text text-darken-1">Estado</span>
                            <p><span class="new badge blue" data-badge-caption="">{{ $ticket->estado }}</span></p>
                        </div>
                        <div class="col s12 m6 right-align">
                            <span class="grey-text text-darken-1">Emitido</span>
                            <p><strong>{{ $ticket->created_at->format('d/m/Y H:i') }}</strong></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
