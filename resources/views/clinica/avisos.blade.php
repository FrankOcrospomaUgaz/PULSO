@extends('layouts.app')

@section('template_title')
    Avisos clínicos
@endsection

@section('content')
    <div class="main-body clinica-crud-page">
        <div class="row" style="margin-top:0"><div class="col s12">
            <div class="card main-content"><div class="card-content">
                @if(session('success'))<div class="card-panel green lighten-5 green-text text-darken-3">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="card-panel red lighten-5 red-text text-darken-3">{{ session('error') }}</div>@endif
                <form id="avisos-filter-form" method="GET" action="{{ route('avisos-clinicos.index') }}" class="row avisos-filter-row" style="display:flex;align-items:flex-end;flex-wrap:wrap;margin:0 -0.75rem 4px">
                    <div class="input-field col s12 m6 l4">
                        <input type="text" id="avisos-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Paciente, teléfono o detalle">
                        <label for="avisos-search" class="active">Buscar</label>
                    </div>
                    <div class="col s12 m2 l1 avisos-search-action">
                        <button class="btn waves-effect waves-light btn-buscar" type="submit" aria-label="Buscar avisos" title="Buscar"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                    <div class="input-field col s12 m3 l2">
                        <select name="tipo" id="avisos-filter-tipo">
                            <option value="">Todos</option>
                            <option value="CITA" @selected(($filters['tipo'] ?? '')==='CITA')>Recordatorio de cita</option>
                            <option value="CUMPLEMES" @selected(($filters['tipo'] ?? '')==='CUMPLEMES')>Cumple-mes</option>
                        </select>
                        <label for="avisos-filter-tipo">Tipo</label>
                    </div>
                    <div class="input-field col s12 m3 l2">
                        <select name="estado" id="avisos-filter-estado">
                            <option value="">Todos</option>
                            @foreach(['PENDIENTE'=>'Pendiente','ENVIANDO'=>'Enviando','ENVIADO'=>'Enviado','FALLIDO'=>'Fallido','INCIERTO'=>'Incierto'] as $value=>$label)
                                <option value="{{ $value }}" @selected(($filters['estado'] ?? '')===$value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label for="avisos-filter-estado">Estado</label>
                    </div>
                    <div class="col s12 m12 l3 avisos-export-actions">
                        <a href="{{ route('avisos-clinicos.exportar.pdf') }}" class="btn red tooltipped avisos-export-button" data-export-url="{{ route('avisos-clinicos.exportar.pdf') }}" data-tooltip="Reporte en PDF" data-position="top" aria-label="Exportar avisos a PDF"><i class="fa-solid fa-file-pdf left"></i>PDF</a>
                        <a href="{{ route('avisos-clinicos.exportar.excel') }}" class="btn green tooltipped avisos-export-button" data-export-url="{{ route('avisos-clinicos.exportar.excel') }}" data-tooltip="Reporte en Excel" data-position="top" aria-label="Exportar avisos a Excel"><i class="fa-solid fa-file-excel left"></i>EXCEL</a>
                    </div>
                    <div class="col s12" style="display:flex;align-items:center;gap:8px;margin-top:4px">
                        <label for="avisos-per-page" style="color:#18233f">Registros por página:</label>
                        <select id="avisos-per-page" name="perPage" class="browser-default" style="width:90px">
                            @foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage===$size)>{{ $size }}</option>@endforeach
                        </select>
                    </div>
                </form>

                <div id="tb-container" class="table-wrapper"><div class="table-scroll" style="overflow-x:auto">
                    <table class="highlight striped centered" style="width:max-content;min-width:100%">
                        <thead class="thead-custom"><tr><th>Fecha</th><th>Tipo</th><th>Paciente</th><th>Teléfono</th><th>Estado</th><th>Detalle</th><th>Operaciones</th></tr></thead>
                        <tbody>
                            @forelse($rows as $n)
                                @php
                                    $resoluble = $n->estado === 'INCIERTO' || ($n->estado === 'ENVIANDO' && $n->updated_at?->lt(now()->subMinutes(2)));
                                    $esDemo = str_starts_with($n->clave, 'demo:avisos:');
                                    $estadoLabel = ['PENDIENTE'=>'Pendiente','ENVIANDO'=>'Enviando','ENVIADO'=>'Enviado','FALLIDO'=>'Fallido','INCIERTO'=>'Incierto'][$n->estado] ?? $n->estado;
                                    $estadoColor = ['PENDIENTE'=>'amber darken-2','ENVIANDO'=>'blue','ENVIADO'=>'green','FALLIDO'=>'red','INCIERTO'=>'deep-orange'][$n->estado] ?? 'grey';
                                    $detalleAviso = "Paciente: ".(trim(($n->paciente?->nombres ?? '').' '.($n->paciente?->apellidos ?? '')) ?: 'No disponible')."\nTeléfono: {$n->telefono}\nTipo: ".($n->tipo==='CITA'?'Recordatorio de cita':'Cumple-mes')."\nFecha: ".optional($n->fecha_evento)->format('d/m/Y')."\nEstado: {$estadoLabel}".($n->error ? "\nDetalle: {$n->error}" : '').($n->cita ? "\nServicio: ".($n->cita->servicio?->nombre ?? 'Atención')." · ".$n->cita->inicio?->format('H:i') : '');
                                @endphp
                                <tr>
                                    <td>{{ optional($n->fecha_evento)->format('d/m/Y') }}</td>
                                    <td>{{ $n->tipo==='CITA'?'Recordatorio de cita':'Cumple-mes' }}</td>
                                    <td>{{ trim(($n->paciente?->nombres ?? '').' '.($n->paciente?->apellidos ?? '')) ?: 'Paciente no disponible' }}</td>
                                    <td>{{ $n->telefono }}</td>
                                    <td><span class="new badge {{ $esDemo ? 'grey' : $estadoColor }}" data-badge-caption="">{{ $esDemo ? 'Prueba · '.$estadoLabel : $estadoLabel }}</span></td>
                                    <td>{{ $esDemo ? 'Registro de prueba: no se envió a WhatsApp.' : ($n->error ?: ($n->enviado_at?->format('d/m/Y H:i') ?? 'Pendiente')) }}@if($n->cita)<br><small>{{ $n->cita->servicio?->nombre }} · {{ $n->cita->inicio?->format('H:i') }}</small>@endif</td>
                                    <td class="avisos-operaciones">
                                        <button type="button" class="btn-floating blue-grey waves-effect waves-light tooltipped aviso-ver-detalle" data-position="top" data-tooltip="Ver detalle" data-aviso-detalle="{{ $detalleAviso }}" aria-label="Ver detalle del aviso"><i class="fa-solid fa-eye"></i></button>
                                        @if($resoluble)
                                            <form method="POST" action="{{ route('avisos-clinicos.resolver',$n->id) }}" class="aviso-action-form">@csrf
                                                <button type="submit" class="btn-floating green waves-effect waves-light tooltipped" data-position="top" data-tooltip="Marcar entregado" aria-label="Marcar entregado" name="resolucion" value="ENTREGADO" data-confirm="Confirma que verificaste en WhatsApp que el mensaje fue entregado."><i class="fa-solid fa-check"></i></button>
                                                <button type="submit" class="btn-floating red waves-effect waves-light tooltipped" data-position="top" data-tooltip="Marcar no enviado" aria-label="Marcar no enviado" name="resolucion" value="NO_ENVIADO" data-confirm="Confirma que verificaste en WhatsApp que el mensaje no fue enviado; se habilitará un reintento."><i class="fa-solid fa-xmark"></i></button>
                                            </form>
                                        @elseif(in_array($n->estado, ['PENDIENTE','FALLIDO'], true))
                                            <form method="POST" action="{{ route('avisos-clinicos.reenviar',$n->id) }}" class="aviso-action-form">@csrf<button type="submit" class="btn-floating green darken-1 waves-effect waves-light tooltipped" data-position="top" data-tooltip="{{ $n->estado==='PENDIENTE' ? 'Enviar WhatsApp' : 'Reintentar envío' }}" aria-label="{{ $n->estado==='PENDIENTE' ? 'Enviar WhatsApp' : 'Reintentar envío' }}" data-confirm="{{ $n->estado==='PENDIENTE' ? '¿Enviar ahora este recordatorio al paciente por WhatsApp?' : '¿Reintentar este aviso rechazado por WhatsApp?' }}"><i class="fa-brands fa-whatsapp"></i></button></form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="center grey-text">No hay avisos que coincidan con los filtros.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div></div>
                <div class="row" style="margin-bottom:0"><div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} avisos</p></div><div class="col s12 m6 right-align avisos-pagination">{{ $rows->links() }}</div></div>
            </div></div>
        </div></div>
    </div>
@endsection
