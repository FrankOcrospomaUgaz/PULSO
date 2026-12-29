@extends('layouts.app')

@section('template_title') Tickets de atención @endsection

@section('content')
<div class="main-body clinica-crud-page">
    <div class="row" style="margin-top:0"><div class="col s12"><div class="card main-content"><div class="card-content">
        @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
        <form id="clinica-crud-filter-form" method="GET" action="{{ route('tickets.index') }}">
            <div class="row" id="filtros" style="display:flex;align-items:flex-end;flex-wrap:wrap;margin:0 -0.75rem 4px">
                <div class="input-field col s12 m3 l2" style="margin-top:0">
                    <input id="ticket-date" type="date" name="fecha" value="{{ $date }}">
                    <label for="ticket-date" class="active">Fecha del ticket</label>
                </div>
                <div class="input-field col s12 m3 l2">
                    <input id="ticket-attention-date" type="date" name="fecha_atencion" value="{{ $attentionDate }}">
                    <label for="ticket-attention-date" class="active">Fecha de atención</label>
                </div>
                <div class="input-field col s12 m4 l3">
                    <input id="ticket-search" type="search" name="q" value="{{ $search }}" placeholder="N.º de ticket, paciente o documento">
                    <label for="ticket-search" class="active">Buscar</label>
                </div>
                <div class="col s12 m2 l1 clinica-search-action">
                    <button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Buscar"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div class="input-field col s12 m4 l2">
                    <select id="clinica-filter-activo" name="condicion">
                        <option value="" @selected($condition==='')>Todas</option>
                        @foreach(['Consulta externa'=>'Consulta externa','Urgencia'=>'Urgencia','Atencion Covid'=>'Atención COVID','Salud Ocupacional'=>'Salud ocupacional'] as $value=>$label)
                            <option value="{{ $value }}" @selected($condition===$value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label for="clinica-filter-activo">Situación</label>
                </div>
                <div class="col s12 m12 l2 right-align clinica-new-action">
                    <a href="{{ route('tickets.create') }}" class="btn waves-effect waves-light btn-cargar-crud" data-titulo="Tickets de atención | Nuevo" data-icono="fa-solid fa-ticket left">
                        <i class="fa-solid fa-plus left"></i>NUEVO
                    </a>
                </div>
            </div>
            <div class="row" style="display:flex;align-items:center;flex-wrap:wrap;margin:0 0 10px">
                <div class="col s12 left-align" style="display:flex;align-items:center;gap:8px;padding-left:13px">
                    <label for="clinica-per-page" style="color:#18233f;white-space:nowrap">Registros por página:</label>
                    <select id="clinica-per-page" name="perPage" class="browser-default" style="width:90px">
                        @foreach([10,25,50,100] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($perPage===$pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
        <div id="tb-container">
        <table id="data-table" class="highlight striped centered nowrap data-table" style="width:100%" data-empty-message="No hay tickets registrados para esta fecha.">
            <thead class="thead-custom"><tr><th>N.º</th><th>Paciente</th><th>Fecha de atención</th><th>Condición</th><th>Tipo</th><th>Total</th><th>Estado</th><th>Usuario</th><th class="no-hide">Operaciones</th></tr></thead>
            <tbody>
                @foreach($rows as $ticket)
                    <tr><td>{{ $ticket->numero }}</td><td>{{ $ticket->paciente->apellidos }} {{ $ticket->paciente->nombres }}<br><small>{{ $ticket->paciente->tipo_documento }} {{ $ticket->paciente->numero_documento }}</small></td><td>{{ $ticket->fecha_atencion->format('d/m/Y') }}</td><td>{{ $ticket->condicion }}</td><td>{{ $ticket->tipo_paciente }}</td><td>S/ {{ number_format($ticket->total,2) }}</td><td><span class="new badge blue" data-badge-caption="">{{ $ticket->estado }}</span></td><td>{{ $ticket->usuario?->name ?? '—' }}</td><td>
                        <a class="btn-floating indigo darken-1 waves-effect waves-light tooltipped btn-cargar-crud" data-tooltip="Historia clínica" data-titulo="Pacientes | Historia clínica" data-icono="fa-solid fa-file-medical left" href="{{ route('pacientes-clinicos.historia', $ticket->paciente_id) }}" aria-label="Historia clínica de {{ $ticket->paciente->nombres }}"><i class="fa-solid fa-file-medical"></i></a>
                        <a class="btn-floating teal waves-effect waves-light tooltipped" data-tooltip="Imprimir ticket" aria-label="Imprimir ticket {{ $ticket->numero }}" href="{{ route('tickets.pdf',$ticket->id) }}" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i></a>
                        @if($ticket->venta)
                            <a class="btn-floating light-blue darken-1 waves-effect waves-light tooltipped btn-cargar-crud" data-titulo="Movimientos de Caja | Venta" data-icono="fa-solid fa-EDIT left" data-tooltip="Ver venta" aria-label="Ver venta del ticket {{ $ticket->numero }}" href="{{ route('movventa.edit', $ticket->venta->id) }}"><i class="fa-solid fa-file-invoice-dollar"></i></a>
                        @endif
                        <a class="btn-floating yellow darken-1 waves-effect waves-light tooltipped" data-tooltip="Editar ticket" aria-label="Editar ticket {{ $ticket->numero }}" href="{{ route('tickets.edit',$ticket->id) }}"><i class="fa-solid fa-pencil"></i></a>
                        <form action="{{ route('tickets.destroy', $ticket->id) }}" method="POST" class="form-accion-contrato" data-titulo="¿Eliminar ticket?" data-texto="Se eliminará el ticket N.º {{ $ticket->numero }} y sus detalles." data-confirmar="Sí, eliminar" data-exito="Ticket eliminado" style="display:inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-floating red waves-effect waves-light tooltipped" data-tooltip="Eliminar ticket" aria-label="Eliminar ticket {{ $ticket->numero }}"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-bottom:0"><div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} tickets</p></div><div class="col s12 m6 right-align">{{ $rows->links() }}</div></div>
        </div>
    </div></div></div></div>
</div>
@endsection
