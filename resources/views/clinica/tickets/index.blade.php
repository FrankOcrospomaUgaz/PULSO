@extends('layouts.app')

@section('template_title') Tickets de atención @endsection

@section('content')
<div class="main-body clinica-crud-page">
    <div class="row" style="margin-top:0"><div class="col s12"><div class="card main-content"><div class="card-content">
        @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
        <div class="ticket-list-toolbar">
            <form method="GET" action="{{ route('tickets.index') }}" class="ticket-filter-form">
                <div class="input-field"><input id="ticket-date" type="date" name="fecha" value="{{ $date }}"><label for="ticket-date" class="active">Fecha del ticket</label></div>
                <div class="input-field"><input id="ticket-search" type="search" name="q" value="{{ $search }}" placeholder="N.º de ticket, paciente o documento"><label for="ticket-search" class="active">Paciente o número</label></div>
                <button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Buscar"><i class="fa-solid fa-magnifying-glass"></i> Buscar</button>
            </form>
            <a href="{{ route('tickets.create') }}" class="btn waves-effect waves-light btn-crear ticket-new-button"><i class="fa-solid fa-plus left"></i>Nuevo ticket</a>
        </div>
        <div class="ticket-table-toolbar"><label for="ticket-per-page">Registros por página:</label><select id="ticket-per-page" class="browser-default" onchange="const u=new URL(location);u.searchParams.set('perPage',this.value);location=u"><option value="10" @selected($perPage===10)>10</option><option value="20" @selected($perPage===20)>20</option><option value="25" @selected($perPage===25)>25</option><option value="50" @selected($perPage===50)>50</option><option value="100" @selected($perPage===100)>100</option></select></div>
        <div class="table-scroll" style="overflow-x:auto"><table class="highlight striped centered ticket-list-table" style="min-width:850px;width:100%">
            <thead class="thead-custom"><tr><th>N.º</th><th>Paciente</th><th>Fecha de atención</th><th>Condición</th><th>Tipo</th><th>Total</th><th>Estado</th><th>Detalle</th></tr></thead>
            <tbody>
                @forelse($rows as $ticket)
                    <tr><td>{{ $ticket->numero }}</td><td>{{ $ticket->paciente->apellidos }} {{ $ticket->paciente->nombres }}<br><small>{{ $ticket->paciente->tipo_documento }} {{ $ticket->paciente->numero_documento }}</small></td><td>{{ $ticket->fecha_atencion->format('d/m/Y') }}</td><td>{{ $ticket->condicion }}</td><td>{{ $ticket->tipo_paciente }}</td><td>S/ {{ number_format($ticket->total,2) }}</td><td><span class="new badge blue" data-badge-caption="">{{ $ticket->estado }}</span></td><td><a class="btn-floating waves-effect waves-light tooltipped btn-cargar-crud" data-icono="fa-solid fa-ticket" data-titulo="Ticket {{ $ticket->numero }}" data-tooltip="Ver ticket" aria-label="Ver ticket {{ $ticket->numero }}" href="{{ route('tickets.show',$ticket->id) }}"><i class="fa-solid fa-eye"></i></a></td></tr>
                @empty
                    <tr><td colspan="8" class="center grey-text">No hay tickets registrados para esta fecha.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="row" style="margin-bottom:0"><div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} tickets</p></div><div class="col s12 m6 right-align">{{ $rows->links() }}</div></div>
    </div></div></div></div>
</div>
@endsection
