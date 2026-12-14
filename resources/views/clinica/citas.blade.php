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

                <form id="citas-filter-form" class="row citas-filter-row" method="GET" action="{{ route('citas.index') }}">
                    <div id="filtros" class="citas-filter-fields">
                        <div class="input-field col s12 m4 l3"><input id="fecha" type="date" name="fecha" value="{{ $date }}"><label for="fecha" class="active">Día de atención</label></div>
                        <div class="input-field col s12 m4 l3"><select id="servicio_id_filter" name="servicio_id"><option value="">Todos los servicios</option>@foreach($servicios as $s)<option value="{{ $s->id }}" @selected(request('servicio_id')==$s->id)>{{ $s->nombre }}</option>@endforeach</select><label for="servicio_id_filter">Servicio</label></div>
                        <div class="input-field col s12 m4 l3 clinica-selection-field"><input type="text" id="profesional_filter_autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.profesionales-clinicos') }}" data-id-target="#profesional_id_filter" placeholder="Todos los profesionales" value="{{ $profesionalFiltrado ? trim($profesionalFiltrado->nombres.' '.$profesionalFiltrado->apellidos).' · '.$profesionalFiltrado->especialidad : '' }}" @disabled($profesionalFiltrado)><input type="hidden" id="profesional_id_filter" name="profesional_id" value="{{ $profesionalFiltrado?->id }}"><button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="profesional_filter_autocomplete" style="display:{{ $profesionalFiltrado ? 'inline-flex' : 'none' }}" aria-label="Quitar profesional"><i class="fa-solid fa-xmark"></i></button><label for="profesional_filter_autocomplete" class="active">Profesional</label></div>
                        <div class="col s12 m2 l1 citas-search-action">
                            <button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Consultar citas" title="Consultar"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </div>
                    </div>
                    <div class="col s12 m12 l2 right-align citas-new-action">
                        <button class="btn waves-effect waves-light clinica-open-new-appointment" type="button"><i class="fa-solid fa-plus left"></i>Nueva cita</button>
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
                    <table id="data-table" data-empty-message="No hay citas para esta fecha." class="highlight striped centered" style="width:max-content;min-width:100%">
                        <thead class="thead-custom"><tr><th class="no-hide">Hora</th><th class="no-hide">Paciente</th><th>Servicio</th><th>Profesional</th><th class="no-hide">Estado</th><th class="no-hide">Operaciones</th></tr></thead>
                        <tbody>
                            @foreach($rows as $c)
                                <tr>
                                    <td>{{ $c->inicio->format('H:i') }}–{{ $c->fin->format('H:i') }}</td>
                                    <td>{{ $c->paciente->nombres }} {{ $c->paciente->apellidos }}<br><small>{{ $c->paciente->telefono }}</small></td>
                                    <td>{{ $c->servicio->nombre }}</td><td>{{ $c->profesional->nombres }} {{ $c->profesional->apellidos }}</td>
                                    <td><span class="new badge blue-grey" data-badge-caption="">{{ str_replace('_',' ',$c->estado) }}</span></td>
                                    <td>
                                        @if(in_array($c->estado,['RESERVADA','CONFIRMADA','POSTERGADA']))
                                            <button type="button" class="btn-floating yellow darken-2 waves-effect waves-light tooltipped cita-open-update" data-position="top" data-tooltip="Actualizar cita" aria-label="Actualizar cita de {{ $c->paciente->nombres }}" data-action="{{ route('citas.estado',$c->id) }}" data-estado="{{ $c->estado }}" data-paciente="{{ $c->paciente->nombres }} {{ $c->paciente->apellidos }}" data-servicio="{{ $c->servicio->nombre }}" data-profesional="{{ $c->profesional->nombres }} {{ $c->profesional->apellidos }}" data-fecha="{{ $c->inicio->format('d/m/Y H:i') }}"><i class="fa-solid fa-pen"></i></button>
                                        @else — @endif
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

    <div id="clinica-nueva-cita-modal" class="modal modal-fixed-footer clinica-nueva-cita-modal">
        <div class="modal-content">
            <div class="main-body"><div class="row"><div class="col s12">
                <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title"><i class="fa-solid fa-calendar-plus left"></i>Agenda clínica | Nueva cita</p></div>
                <div class="card-body bg-white">
                    <p class="grey-text">Selecciona paciente, profesional y servicio para revisar horarios disponibles.</p>
                    @include('clinica.partials.reserva-form', ['redirectUrl' => route('citas.index', ['fecha' => $date])])
                </div>
            </div></div></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-close btn-flat">Cerrar</button>
            <button type="submit" form="cita-reserva-form" class="btn waves-effect waves-light"><i class="fa-solid fa-check left"></i>Confirmar reserva</button>
        </div>
    </div>

    <div id="clinica-actualizar-cita-modal" class="modal modal-fixed-footer clinica-actualizar-cita-modal">
        <div class="modal-content">
            <div class="main-body"><div class="row"><div class="col s12">
            <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title"><i class="fa-solid fa-pen-to-square left"></i>Gestión de agenda | Actualizar cita</p></div>
            <div class="card-body bg-white">
            <p class="grey-text">Selecciona la acción y confirma los cambios de la atención.</p>
            <div class="clinica-actualizar-cita-resumen">
                <strong id="clinica-update-cita-paciente">Paciente</strong>
                <span id="clinica-update-cita-detalle"></span>
            </div>
            <form id="clinica-cita-update-form" class="clinica-cita-update-form" method="POST">
                @csrf
                @method('PATCH')
                <div class="row without-tb">
                    <div class="input-field col s12">
                        <select id="clinica-update-cita-estado" name="estado" class="browser-default" required>
                            <option value="">Selecciona una acción</option>
                        </select>
                        <label for="clinica-update-cita-estado" class="active">Acción</label>
                    </div>
                    <div id="clinica-update-cita-fecha-wrap" class="input-field col s12" style="display:none">
                        <input id="clinica-update-cita-fecha" type="datetime-local" name="nuevo_inicio" min="{{ now()->format('Y-m-d\\TH:i') }}">
                        <label for="clinica-update-cita-fecha" class="active">Nueva fecha y hora</label>
                    </div>
                    <div class="input-field col s12">
                        <textarea id="clinica-update-cita-notas" name="notas" maxlength="2000" class="materialize-textarea"></textarea>
                        <label for="clinica-update-cita-notas" class="active">Notas internas (opcional)</label>
                    </div>
                </div>
            </form>
            </div>
            </div></div></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-close btn-flat">Cancelar</button>
            <button type="submit" form="clinica-cita-update-form" class="btn waves-effect waves-light"><i class="fa-solid fa-check left"></i>Guardar cambios</button>
        </div>
    </div>

@endsection
