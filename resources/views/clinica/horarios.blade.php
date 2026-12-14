@extends('layouts.app')

@section('template_title')
    Horarios de atención
@endsection

@section('content')
    <div class="main-body clinica-crud-page">
        <div class="row" style="margin-top:0"><div class="col s12">
            <div class="card main-content"><div class="card-content">
                @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="card-panel red lighten-5 red-text text-darken-3">{{ $errors->first() }}</div>@endif

                <div class="horarios-view-switch" role="group" aria-label="Formato de horarios">
                    <span class="horarios-view-caption">Vista</span>
                    <button type="button" class="horarios-view-button is-active" data-horarios-view="table"><i class="fa-solid fa-list"></i> Lista</button>
                    <button type="button" class="horarios-view-button" data-horarios-view="calendar"><i class="fa-regular fa-calendar-days"></i> Calendario semanal</button>
                </div>

                <form id="horario-filter-form" method="GET" action="{{ route('horarios-clinicos.index') }}" class="row" style="display:flex;align-items:flex-end;flex-wrap:wrap;margin:0 -0.75rem 4px">
                    <div class="input-field col s12 m6 l3">
                        <input type="text" id="horario-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Profesional o especialidad">
                        <label for="horario-search" class="active">Buscar</label>
                    </div>
                    <div class="col s12 m2 l1 horario-search-action">
                        <button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Buscar horarios" title="Buscar"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                    <div class="input-field col s12 m4 l2">
                        <select name="profesional_id" id="horario-filter-profesional">
                            <option value="">Todos</option>
                            @foreach($profesionales as $profesional)<option value="{{ $profesional->id }}" @selected(($filters['profesional_id'] ?? '')==$profesional->id)>{{ $profesional->nombres }} {{ $profesional->apellidos }}</option>@endforeach
                        </select>
                        <label for="horario-filter-profesional">Profesional</label>
                    </div>
                    <div class="input-field col s12 m3 l1">
                        <select name="dia_semana" id="horario-filter-dia">
                            <option value="">Todos</option>
                            @foreach([1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'] as $day=>$name)<option value="{{ $day }}" @selected(($filters['dia_semana'] ?? '')==$day)>{{ $name }}</option>@endforeach
                        </select>
                        <label for="horario-filter-dia">Día</label>
                    </div>
                    <div class="input-field col s12 m3 l1">
                        <select name="activo" id="horario-filter-activo">
                            <option value="">Todos</option>
                            <option value="1" @selected(($filters['activo'] ?? '')==='1')>Activo</option>
                            <option value="0" @selected(($filters['activo'] ?? '')==='0')>Inactivo</option>
                        </select>
                        <label for="horario-filter-activo">Situación</label>
                    </div>
                    <div class="col s12 m12 l4 right-align horario-new-action">
                        <button type="button" class="btn waves-effect waves-light" data-open-horario-modal><i class="fa-solid fa-plus left"></i>NUEVO</button>
                    </div>
                    <div class="col s12" style="display:flex;align-items:center;gap:8px;margin-top:4px">
                        <label for="horario-per-page" style="color:#18233f">Registros por página:</label>
                        <select id="horario-per-page" name="perPage" class="browser-default" style="width:90px">
                            @foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage===$size)>{{ $size }}</option>@endforeach
                        </select>
                    </div>
                </form>

                <div id="horarios-calendar-view" class="horarios-calendar-view" hidden>
                    <div class="horarios-calendar-heading">
                        <div><span class="horarios-eyebrow">DISPONIBILIDAD DEL EQUIPO</span><h5>Semana de atención</h5><p>Profesionales, especialidades y horas asignadas por día.</p></div>
                        <span class="horarios-calendar-count"><i class="fa-solid fa-user-doctor"></i> {{ $calendarRows->where('activo', true)->pluck('profesional_id')->unique()->count() }} profesionales activos</span>
                    </div>
                    <div class="horarios-week-grid">
                        @php($diasCalendario=[1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'])
                        @foreach($diasCalendario as $day=>$dayName)
                            @php($dayRows=$calendarRows->filter(fn($item)=>(int)$item->dia_semana === $day || ($day === 7 && (int)$item->dia_semana === 0)))
                            <section class="horarios-day-column">
                                <header><span>{{ $dayName }}</span><small>{{ $dayRows->where('activo', true)->count() }} {{ $dayRows->where('activo', true)->count() === 1 ? 'turno' : 'turnos' }}</small></header>
                                <div class="horarios-day-content">
                                    @forelse($dayRows as $slot)
                                        @php($prof=$slot->profesional)
                                        <article class="horario-calendar-card {{ $slot->activo ? '' : 'is-inactive' }}">
                                            <div class="horario-card-top"><span class="horario-card-avatar"><i class="fa-solid fa-user-doctor"></i></span><span class="horario-card-status" title="{{ $slot->activo ? 'Activo' : 'Inactivo' }}"></span></div>
                                            <strong>{{ trim(($prof?->nombres ?? '').' '.($prof?->apellidos ?? '')) ?: 'Profesional' }}</strong>
                                            <span class="horario-card-specialty">{{ $prof?->especialidad ?: 'Especialidad no registrada' }}</span>
                                            <span class="horario-card-hours"><i class="fa-regular fa-clock"></i> {{ substr($slot->hora_inicio,0,5) }} <b>—</b> {{ substr($slot->hora_fin,0,5) }}</span>
                                            @if(!$slot->activo)<span class="horario-card-inactive-label">Inactivo</span>@endif
                                            <button type="button" class="horario-card-edit horario-edit" data-id="{{ $slot->id }}" data-profesional-id="{{ $slot->profesional_id }}" data-profesional-label="{{ trim(($prof?->nombres ?? '').' '.($prof?->apellidos ?? '')).($prof?->especialidad ? ' · '.$prof->especialidad : '') }}" data-dia="{{ (int)$slot->dia_semana === 0 ? 7 : $slot->dia_semana }}" data-inicio="{{ substr($slot->hora_inicio,0,5) }}" data-fin="{{ substr($slot->hora_fin,0,5) }}" data-activo="{{ $slot->activo ? '1' : '0' }}" aria-label="Editar horario"><i class="fa-solid fa-pen"></i></button>
                                        </article>
                                    @empty
                                        <div class="horarios-day-empty"><i class="fa-regular fa-calendar"></i><span>Sin horarios</span></div>
                                    @endforelse
                                </div>
                            </section>
                        @endforeach
                    </div>
                    <div class="horarios-calendar-legend"><span><i class="horario-legend-dot"></i> Horario activo</span><span><i class="horario-legend-dot is-muted"></i> Horario inactivo</span><span><i class="fa-solid fa-pen"></i> Selecciona editar para modificar</span></div>
                </div>

                <div id="tb-container" class="table-wrapper"><div class="table-scroll" style="overflow-x:auto">
                    <table id="data-table" class="highlight striped centered" style="width:max-content;min-width:100%">
                        <thead class="thead-custom"><tr><th>Profesional</th><th>Día</th><th>Desde</th><th>Hasta</th><th>Estado</th><th>Operaciones</th></tr></thead>
                        <tbody>
                            @php($dias=[1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'])
                            @forelse($rows as $r)
                                @php($nombreProfesional=trim(($r->profesional?->nombres ?? '').' '.($r->profesional?->apellidos ?? '')).($r->profesional?->especialidad ? ' · '.$r->profesional->especialidad : ''))
                                <tr>
                                    <td><i class="fa-solid fa-user-doctor blue-grey-text text-darken-1"></i> {{ $nombreProfesional }}</td>
                                    <td>{{ $dias[(int) $r->dia_semana === 0 ? 7 : $r->dia_semana] ?? $r->dia_semana }}</td>
                                    <td><i class="fa-regular fa-clock grey-text"></i> {{ substr($r->hora_inicio,0,5) }}</td>
                                    <td><i class="fa-regular fa-clock grey-text"></i> {{ substr($r->hora_fin,0,5) }}</td>
                                    <td><span class="new badge {{ $r->activo ? 'teal' : 'grey' }}" data-badge-caption="">{{ $r->activo ? 'Activo' : 'Inactivo' }}</span></td>
                                    <td style="white-space:nowrap">
                                        <button type="button" class="btn-floating amber darken-2 waves-effect waves-light tooltipped horario-edit"
                                            data-id="{{ $r->id }}" data-profesional-id="{{ $r->profesional_id }}" data-profesional-label="{{ $nombreProfesional }}"
                                            data-dia="{{ (int) $r->dia_semana === 0 ? 7 : $r->dia_semana }}" data-inicio="{{ substr($r->hora_inicio,0,5) }}" data-fin="{{ substr($r->hora_fin,0,5) }}" data-activo="{{ $r->activo ? '1' : '0' }}"
                                            data-tooltip="Editar horario" aria-label="Editar horario"><i class="fa-solid fa-pen"></i></button>
                                        <form method="POST" action="{{ route('horarios-clinicos.destroy',$r->id) }}" class="horario-delete-form" style="display:inline">@csrf @method('DELETE')
                                            <button type="submit" class="btn-floating red waves-effect waves-light tooltipped" data-tooltip="Eliminar horario" aria-label="Eliminar horario"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty<tr><td colspan="6" class="center grey-text"><i class="fa-regular fa-calendar-xmark"></i> No hay horarios que coincidan con la búsqueda.</td></tr>@endforelse
                        </tbody>
                    </table>
                </div></div>
                <div class="row" style="margin-bottom:0">
                    <div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} horarios</p></div>
                    <div class="col s12 m6 right-align horarios-pagination">{{ $rows->links() }}</div>
                </div>
            </div></div>
        </div></div>
    </div>

    <div id="horario-profesional-modal" class="modal modal-fixed-footer" style="max-width:760px">
        <form id="horario-profesional-form" method="POST" action="{{ route('horarios-clinicos.store') }}" data-store-url="{{ route('horarios-clinicos.store') }}" data-update-url="{{ route('horarios-clinicos.update', ['id' => '__ID__']) }}">
            @csrf
            <input type="hidden" name="_method" id="horario-http-method" value="POST">
            <div class="modal-content">
                <div class="main-body"><div class="row"><div class="col s12">
                <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title" id="horario-modal-title"><i class="fa-regular fa-clock left"></i>Horarios | Nuevo</p></div>
                <div class="card-body bg-white">
                <p class="grey-text">Asigna un día y un rango horario a un profesional.</p>
                <div class="row without-tb" id="modal-form">
                    <div class="input-field col s12 m6 clinica-selection-field">
                        <input type="text" id="horario_profesional_autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.profesionales-clinicos') }}" data-id-target="#horario_profesional_id" placeholder="Buscar profesional por nombre o especialidad" autocomplete="off">
                        <input type="hidden" id="horario_profesional_id" name="profesional_id" required>
                        <a href="{{ route('profesionales.create', ['seleccionar_en_cita' => 1]) }}" class="btn-floating teal btn-crear btn-agregar-clinico" data-target-input="horario_profesional_autocomplete" aria-label="Agregar profesional" title="Agregar profesional"><i class="fa-solid fa-plus"></i></a>
                        <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="horario_profesional_autocomplete" style="display:none" aria-label="Deseleccionar profesional"><i class="fa-solid fa-xmark"></i></button>
                        <label for="horario_profesional_autocomplete" class="active">Profesional</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <select id="horario_dia_semana" name="dia_semana" required>@foreach([1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'] as $day=>$name)<option value="{{ $day }}">{{ $name }}</option>@endforeach</select>
                        <label for="horario_dia_semana">Día de atención</label>
                    </div>
                    <div class="input-field col s12 m6"><i class="fa-regular fa-clock prefix"></i><input id="horario_hora_inicio" type="time" name="hora_inicio" required><label for="horario_hora_inicio" class="active">Desde</label></div>
                    <div class="input-field col s12 m6"><i class="fa-regular fa-clock prefix"></i><input id="horario_hora_fin" type="time" name="hora_fin" required><label for="horario_hora_fin" class="active">Hasta</label></div>
                    <div class="input-field col s12 m6"><select id="horario_activo" name="activo"><option value="1" selected>Activo</option><option value="0">Inactivo</option></select><label for="horario_activo">Estado</label></div>
                </div>
                <div id="horario-form-error" class="red-text" role="alert" style="display:none"></div>
                </div>
                </div></div></div>
            </div>
            <div class="modal-footer"><button type="button" class="modal-close btn-flat">Cancelar</button><button type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-floppy-disk left"></i>Guardar horario</button></div>
        </form>
    </div>
@endsection
