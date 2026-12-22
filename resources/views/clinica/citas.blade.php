@extends('layouts.app')

@section('template_title')
    Citas y reservas
@endsection

@section('content')
    <div class="main-body clinica-crud-page">
        <div class="row" style="margin-top:0"><div class="col s12">
            <div class="card main-content"><div class="card-content">
                @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="card-panel red lighten-5 red-text text-darken-3">{{ $errors->first() }}</div>@endif

                <form id="clinica-crud-filter-form" method="GET" action="{{ route('citas.index') }}">
                    <div class="row" id="filtros" style="display:flex;align-items:flex-end;flex-wrap:wrap;margin:0 -0.75rem 4px">
                        <div class="col s12 m4 l3" style="padding:0 .75rem">
                            <div class="row" style="margin:0 -0.75rem">
                                <div class="input-field col s6" style="margin-top:0"><input id="fecha_desde" type="date" name="fecha_desde" value="{{ $dateFrom }}"><label for="fecha_desde" class="active">Desde</label></div>
                                <div class="input-field col s6" style="margin-top:0"><input id="fecha_hasta" type="date" name="fecha_hasta" min="{{ $dateFrom }}" value="{{ $dateTo }}"><label for="fecha_hasta" class="active">Hasta</label></div>
                            </div>
                        </div>
                        <div class="input-field col s12 m4 l2"><select id="servicio_id_filter" name="servicio_id"><option value="">Todos los servicios</option>@foreach($servicios as $s)<option value="{{ $s->id }}" @selected(request('servicio_id')==$s->id)>{{ $s->nombre }}</option>@endforeach</select><label for="servicio_id_filter">Servicio</label></div>
                        <div class="input-field col s12 m4 l3 clinica-selection-field"><input type="text" id="profesional_filter_autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.profesionales-clinicos') }}" data-id-target="#profesional_id_filter" placeholder="Todos los profesionales" value="{{ $profesionalFiltrado ? trim($profesionalFiltrado->nombres.' '.$profesionalFiltrado->apellidos).' · '.$profesionalFiltrado->especialidad : '' }}" @disabled($profesionalFiltrado)><input type="hidden" id="profesional_id_filter" name="profesional_id" value="{{ $profesionalFiltrado?->id }}"><button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="profesional_filter_autocomplete" style="display:{{ $profesionalFiltrado ? 'inline-flex' : 'none' }}" aria-label="Quitar profesional"><i class="fa-solid fa-xmark"></i></button><label for="profesional_filter_autocomplete" class="active">Profesional</label></div>
                        <div class="col s12 m2 l1 clinica-search-action"><button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Consultar citas" title="Consultar"><i class="fa-solid fa-magnifying-glass"></i></button></div>
                        <div class="col s12 m12 l3 right-align clinica-new-action" style="display:flex;justify-content:flex-end;align-items:center;gap:8px;flex-wrap:nowrap">
                            <a class="btn light-blue darken-1 waves-effect waves-light btn-cargar-crud" href="{{ route('calendario-citas.index') }}" data-titulo="Calendario de citas" data-icono="fa-regular fa-calendar left"><i class="fa-regular fa-calendar left"></i>Calendario</a>
                            <a class="btn waves-effect waves-light btn-crear" href="{{ route('citas.create', ['fecha' => $dateFrom, 'origen' => 'listado']) }}" data-titulo="Agenda clínica | Nueva cita"><i class="fa-solid fa-plus left"></i>Nueva</a>
                        </div>
                    </div>
                </form>

                <div class="row valign-wrapper citas-table-toolbar" style="margin-bottom:10px">
                    <div class="col s12 m8 l8 left-align valign-wrapper citas-records-per-page">
                        <span>Registros por página:</span>
                        <div class="input-field" style="margin:0">
                            <select id="citas-per-page" name="perPage" class="browser-default" style="width:90px">
                                @foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage===$size)>{{ $size }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col s12 m4 l4 right-align citas-grid-options">
                        <button class="btn-flat btn-grid-options tooltipped" id="btn-expand-compress" type="button"
                            onclick="expandOrCompressChildRows()" data-position="top" data-tooltip="Expandir filas" aria-label="Expandir filas">
                            <i class="fa-solid fa-expand" style="color:#343a40"></i>
                        </button>
                        <button class="btn-flat btn-grid-options tooltipped" id="btn-filtro" type="button"
                            onclick="mostrarFiltro()" data-position="top" data-tooltip="Filtros" aria-label="Mostrar u ocultar filtros">
                            <i class="fa-solid fa-magnifying-glass-minus" style="color:#343a40"></i>
                        </button>
                    </div>
                </div>

                <div id="tb-container" class="table-wrapper"><div class="table-scroll" style="overflow-x:auto">
                    <table id="data-table" data-empty-message="No hay citas para este rango de fechas." class="highlight striped centered" style="width:max-content;min-width:100%">
                        <thead class="thead-custom"><tr><th class="no-hide">Hora</th><th class="no-hide">Paciente</th><th>Servicio</th><th>Profesional</th><th class="no-hide">Estado</th><th class="no-hide">Operaciones</th></tr></thead>
                        <tbody>
                            @foreach($rows as $c)
                                @php
                                    $siguienteEstado = match ($c->estado) {
                                        'RESERVADA' => ['CONFIRMADA' => 'Confirmar cita'],
                                        'CONFIRMADA' => ['ATENDIDA' => 'Marcar como atendida'],
                                        'POSTERGADA' => ['CONFIRMADA' => 'Confirmar cita'],
                                        default => [],
                                    };
                                    $accionesAlternativas = match ($c->estado) {
                                        'RESERVADA', 'CONFIRMADA' => ['POSTERGADA' => 'Postergar cita', 'NO_ASISTIO' => 'Marcar que no asistió'],
                                        'POSTERGADA' => ['POSTERGADA' => 'Cambiar fecha'],
                                        default => [],
                                    };
                                    $estilosAccion = [
                                        'POSTERGADA' => $c->estado === 'POSTERGADA'
                                            ? ['color' => 'teal darken-1', 'icono' => 'fa-calendar-check']
                                            : ['color' => 'amber darken-2', 'icono' => 'fa-calendar-plus'],
                                        'NO_ASISTIO' => ['color' => 'blue-grey darken-1', 'icono' => 'fa-user-xmark'],
                                    ];
                                @endphp
                                <tr>
                                    <td>{{ $c->inicio->format('H:i') }}–{{ $c->fin->format('H:i') }}</td>
                                    <td>{{ $c->paciente->nombres }} {{ $c->paciente->apellidos }}<br><small>{{ $c->paciente->telefono }}</small></td>
                                    <td>{{ $c->servicio->nombre }}</td><td>{{ $c->profesional->nombres }} {{ $c->profesional->apellidos }}</td>
                                    <td><span class="new badge cita-estado-{{ strtolower($c->estado) }}" data-badge-caption="">{{ str_replace('_',' ',$c->estado) }}</span></td>
                                    <td>
                                        @if($c->estado === 'ATENDIDA')
                                            <a href="{{ route('citas.show', $c->id) }}" class="btn-floating teal darken-1 waves-effect waves-light tooltipped btn-crear" data-titulo="Detalle de atención" data-tooltip="Ver detalles" aria-label="Ver detalles de la cita de {{ $c->paciente->nombres }}"><i class="fa-solid fa-eye"></i></a>
                                            @if($c->ticket?->venta)
                                                <a href="{{ route('movventa.edit', $c->ticket->venta->id) }}" class="btn-floating light-blue darken-1 waves-effect waves-light tooltipped btn-cargar-crud" data-titulo="Movimientos de Caja | Venta" data-icono="fa-solid fa-EDIT left" data-tooltip="Ver venta" aria-label="Ver venta de la cita de {{ $c->paciente->nombres }}"><i class="fa-solid fa-file-invoice-dollar"></i></a>
                                            @endif
                                        @endif
                                        @if(in_array($c->estado, ['RESERVADA', 'CONFIRMADA', 'POSTERGADA'], true))
                                            <a href="{{ route('citas.edit', $c->id) }}" class="btn-floating amber darken-2 waves-effect waves-light tooltipped btn-crear" data-titulo="Agenda clínica | Editar cita" data-tooltip="Editar cita" aria-label="Editar cita de {{ $c->paciente->nombres }}"><i class="fa-solid fa-pen-to-square"></i></a>
                                        @endif
                                        @if($siguienteEstado)
                                            @foreach($siguienteEstado as $destino => $etiqueta)
                                                @if($destino === 'ATENDIDA')
                                                    <a href="{{ route('tickets.create', ['cita_id' => $c->id]) }}" class="btn-floating light-blue darken-1 waves-effect waves-light tooltipped btn-cargar-crud" data-titulo="Registrar atención y cobrar" data-tooltip="Atender y cobrar" aria-label="Atender y cobrar cita de {{ $c->paciente->nombres }}"><i class="fa-solid fa-check"></i></a>
                                                @else
                                                    <button type="button" class="btn-floating light-blue darken-1 waves-effect waves-light tooltipped cita-estado-swal" data-url="{{ route('citas.estado', $c->id) }}" data-redirect-url="{{ route('citas.index', request()->query()) }}" data-estado-actual="{{ $c->estado }}" data-estado-destino="{{ $destino }}" data-etiqueta="{{ $etiqueta }}" data-tooltip="{{ $etiqueta }}" aria-label="{{ $etiqueta }} para {{ $c->paciente->nombres }}"><i class="fa-solid fa-arrow-right"></i></button>
                                                @endif
                                            @endforeach
                                        @endif
                                        @foreach($accionesAlternativas as $destino => $etiqueta)
                                            <button type="button" class="btn-floating {{ $estilosAccion[$destino]['color'] }} waves-effect waves-light tooltipped cita-estado-swal" data-url="{{ route('citas.estado', $c->id) }}" data-redirect-url="{{ route('citas.index', request()->query()) }}" data-estado-actual="{{ $c->estado }}" data-estado-destino="{{ $destino }}" data-etiqueta="{{ $etiqueta }}" data-tooltip="{{ $etiqueta }}" aria-label="{{ $etiqueta }} para {{ $c->paciente->nombres }}"><i class="fa-solid {{ $estilosAccion[$destino]['icono'] }}"></i></button>
                                        @endforeach
                                        @if(in_array($c->estado, ['RESERVADA', 'CONFIRMADA', 'POSTERGADA'], true))
                                            <button type="button" class="btn-floating red waves-effect waves-light tooltipped cita-estado-swal" data-url="{{ route('citas.estado', $c->id) }}" data-redirect-url="{{ route('citas.index', request()->query()) }}" data-estado-actual="{{ $c->estado }}" data-estado-destino="CANCELADA" data-etiqueta="Anular cita" data-tooltip="Anular cita" aria-label="Anular cita de {{ $c->paciente->nombres }}"><i class="fa-solid fa-ban"></i></button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div></div>
                <div class="row" style="margin-bottom:0"><div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} citas</p></div><div class="col s12 m6 right-align citas-pagination">{{ $rows->links() }}</div></div>
            </div></div>
        </div></div>
    </div>


@endsection
