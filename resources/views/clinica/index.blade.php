@extends('layouts.app')

@section('template_title')
    {{ $title }}
@endsection

@section('content')
    <div class="main-body clinica-crud-page">
        <div class="row" style="margin-top:0">
            <div class="col s12">
                <div class="card main-content">
                    <div class="card-content">
                        <form id="clinica-crud-filter-form" method="GET" action="{{ route($type.'.index') }}">
                            <div class="row" id="filtros" style="display:flex;align-items:flex-end;flex-wrap:wrap;margin:0 -0.75rem 4px">
                                <div class="input-field col s12 m6 l4" style="margin-top:0">
                                    <input type="text" id="search-input" name="q" value="{{ $search }}" placeholder="Nombre, documento o contacto">
                                    <label for="search-input" class="active">Buscar</label>
                                </div>
                                <div class="col s12 m2 l1 clinica-search-action">
                                    <button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Buscar"><i class="fa-solid fa-magnifying-glass"></i></button>
                                </div>
                                <div class="input-field col s12 m4 l3">
                                    @if($type==='pacientes')
                                        <select name="notificaciones" id="clinica-filter-notificaciones">
                                            <option value="">Todos</option>
                                            <option value="1" @selected(($filters['notificaciones'] ?? '')==='1')>Autorizaron avisos</option>
                                            <option value="0" @selected(($filters['notificaciones'] ?? '')==='0')>Sin autorización</option>
                                        </select>
                                        <label for="clinica-filter-notificaciones">Avisos</label>
                                    @else
                                        <select name="activo" id="clinica-filter-activo">
                                            <option value="">Todos</option>
                                            <option value="1" @selected(($filters['activo'] ?? '')==='1')>Activos</option>
                                            <option value="0" @selected(($filters['activo'] ?? '')==='0')>Inactivos</option>
                                        </select>
                                        <label for="clinica-filter-activo">Situación</label>
                                    @endif
                                </div>
                                <div class="col s12 m12 l4 right-align clinica-new-action">
                                    <a href="{{ route($type.'.create') }}" class="btn waves-effect waves-light btn-crear" data-titulo="{{ $title }} | Nuevo">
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

                        @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
                        @if(session('error'))<div class="card-panel red lighten-5 red-text text-darken-3">{{ session('error') }}</div>@endif

                        <div id="tb-container" class="table-wrapper">
                            <div class="table-scroll" style="overflow-x:auto">
                                <table id="data-table" class="highlight striped centered" style="width:max-content;min-width:100%">
                                    <thead class="thead-custom"><tr>
                                        <th class="no-hide">No.</th>
                                        @if($type==='servicios-clinicos')<th>Servicio</th><th>Especialidad</th><th>Duración</th><th>Precio</th><th>Hospital</th><th>Profesional</th><th>Estado</th>
                                        @elseif($type==='profesionales')<th>Profesional</th><th>Especialidad</th><th>Contacto</th><th>Estado</th>
                                        @else<th>Paciente</th><th>Documento</th><th>Fecha nac.</th><th>Contacto</th><th>Padre, madre o tutor</th>@endif
                                        <th class="no-hide">Operaciones</th>
                                    </tr></thead>
                                    <tbody>
                                        @forelse($rows as $row)
                                            <tr>
                                                <td>{{ $rows->firstItem()+$loop->index }}</td>
                                                @if($type==='servicios-clinicos')
                                                    <td>{{ $row->nombre }}</td><td>{{ $row->especialidad }}</td><td>{{ $row->duracion_minutos }} min</td><td>S/ {{ number_format($row->precio,2) }}</td>
                                                    <td>S/ {{ number_format((float) $row->participacion_hospital, 2) }}</td><td>S/ {{ number_format((float) $row->participacion_profesional, 2) }}</td>
                                                    <td><span class="new badge {{ $row->activo?'green':'red' }}" data-badge-caption="{{ $row->activo?'Activo':'Inactivo' }}"></span></td>
                                                @elseif($type==='profesionales')
                                                    <td>{{ $row->nombres }} {{ $row->apellidos }}</td><td>{{ $row->especialidad }}</td><td>{{ $row->telefono ?: '—' }}<br>{{ $row->email ?: '' }}</td>
                                                    <td><span class="new badge {{ $row->activo?'green':'red' }}" data-badge-caption="{{ $row->activo?'Activo':'Inactivo' }}"></span></td>
                                                @else
                                                    <td>{{ $row->nombres }} {{ $row->apellidos }}</td><td>{{ $row->tipo_documento }} {{ $row->numero_documento ?: '—' }}</td>
                                                    <td>{{ $row->fecha_nacimiento?->format('d/m/Y') ?: '—' }}</td><td>{{ $row->telefono ?: '—' }}<br>{{ $row->email ?: '' }}</td>
                                                    <td>{{ $row->tutor_nombres ?: '—' }}<br>{{ $row->tutor_telefono ?: '' }}</td>
                                                @endif
                                                <td style="white-space:nowrap">
                                                    @if($type==='pacientes')
                                                        <a href="{{ route('pacientes-clinicos.historia', $row->id) }}" class="btn-floating indigo darken-1 waves-effect waves-light btn-cargar-crud tooltipped" data-tooltip="Historia clínica" data-titulo="Pacientes | Historia clínica" data-icono="fa-solid fa-file-medical left" aria-label="Historia clínica de {{ $row->nombres }}"><i class="fa-solid fa-file-medical"></i></a>
                                                    @endif
                                                    <a href="{{ route($type.'.edit',$row->id) }}" class="btn-floating yellow darken-2 waves-effect waves-light btn-crear tooltipped" data-tooltip="Editar" aria-label="Editar">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </a>
                                                    <form method="POST" action="{{ route($type.'.destroy',$row->id) }}" class="delete-form" style="display:inline">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn-floating red waves-effect waves-light tooltipped" data-tooltip="Eliminar" aria-label="Eliminar">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="{{ $type === 'servicios-clinicos' ? 9 : ($type === 'profesionales' ? 6 : 7) }}" class="center grey-text">No hay registros para mostrar.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="row" style="margin-bottom:0">
                            <div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} registros</p></div>
                            <div class="col s12 m6 right-align clinica-crud-pagination">{{ $rows->links() }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
