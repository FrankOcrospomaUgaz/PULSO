@extends('layouts.app')

@section('content')
@php
    $reportesClinicos = [
        ['key'=>'citas', 'title'=>'Citas por periodo', 'icon'=>'fa-solid fa-calendar-check', 'description'=>'Detalle de citas con fecha, paciente, contacto, servicio, profesional, estado y motivo.'],
        ['key'=>'asistencia', 'title'=>'Asistencia por estado', 'icon'=>'fa-solid fa-chart-pie', 'description'=>'Distribución de citas reservadas, atendidas, canceladas y no asistidas.'],
        ['key'=>'profesionales', 'title'=>'Actividad por profesional', 'icon'=>'fa-solid fa-user-doctor', 'description'=>'Citas atendidas, cancelaciones, inasistencias y tasa de asistencia por profesional.'],
        ['key'=>'servicios', 'title'=>'Demanda por servicio', 'icon'=>'fa-solid fa-stethoscope', 'description'=>'Cantidad de citas y resultados registrados para cada servicio clínico.'],
        ['key'=>'pacientes', 'title'=>'Frecuencia de atención por paciente', 'icon'=>'fa-solid fa-hospital-user', 'description'=>'Citas por paciente, datos de contacto y fecha de su última atención.'],
    ];
    $estadosCita = ['RESERVADA'=>'Reservada', 'CONFIRMADA'=>'Confirmada', 'POSTERGADA'=>'Postergada', 'ATENDIDA'=>'Atendida', 'CANCELADA'=>'Cancelada', 'ANULADA'=>'Anulada', 'NO_ASISTIO'=>'No asistió'];
    $filtrosPorReporte = [
        'citas' => ['profesional', 'servicio', 'estado', 'paciente'],
        'asistencia' => ['profesional', 'servicio'],
        'profesionales' => ['profesional', 'servicio'],
        'servicios' => ['servicio', 'profesional'],
        'pacientes' => ['paciente', 'servicio', 'profesional'],
    ];
@endphp
<div class="main-body clinica-report-page">
    <div class="row" style="margin-top:0">
        <div class="col s12">
            <div class="card main-content clinica-report-container">
                <div class="row without-bottom flex clinica-report-grid">
                    @foreach($reportesClinicos as $report)
                        <div class="col s12 m6">
                            <div class="card minicard clinica-report-card">
                                <form method="GET" target="_blank" action="{{ route('report.citas.exportar', ['reporte'=>$report['key'], 'formato'=>'pdf']) }}">
                                    <div class="card-content">
                                        <span class="card-title"><i class="{{ $report['icon'] }} left"></i>{{ $report['title'] }}</span>
                                        <p class="grey-text clinica-report-description">{{ $report['description'] }}</p>
                                        <div class="row without-tb">
                                            <div class="input-field col s12 m6">
                                                <input id="{{ $report['key'] }}-desde" name="desde" type="date" value="{{ $from }}" required>
                                                <label for="{{ $report['key'] }}-desde" class="active">Desde</label>
                                            </div>
                                            <div class="input-field col s12 m6">
                                                <input id="{{ $report['key'] }}-hasta" name="hasta" type="date" value="{{ $to }}" required>
                                                <label for="{{ $report['key'] }}-hasta" class="active">Hasta</label>
                                            </div>
                                            @if(in_array('profesional', $filtrosPorReporte[$report['key']], true))
                                                <div class="input-field col s12 m6">
                                                    <select id="{{ $report['key'] }}-profesional" name="profesional_id">
                                                        <option value="">Todos los profesionales</option>
                                                        @foreach($profesionales as $profesional)
                                                            <option value="{{ $profesional->id }}" @selected(($filters['profesional_id'] ?? '') == $profesional->id)>{{ $profesional->nombres }} {{ $profesional->apellidos }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="{{ $report['key'] }}-profesional">Profesional</label>
                                                </div>
                                            @endif
                                            @if(in_array('servicio', $filtrosPorReporte[$report['key']], true))
                                                <div class="input-field col s12 m6">
                                                    <select id="{{ $report['key'] }}-servicio" name="servicio_id">
                                                        <option value="">Todos los servicios</option>
                                                        @foreach($servicios as $servicio)
                                                            <option value="{{ $servicio->id }}" @selected(($filters['servicio_id'] ?? '') == $servicio->id)>{{ $servicio->nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="{{ $report['key'] }}-servicio">Servicio</label>
                                                </div>
                                            @endif
                                            @if(in_array('estado', $filtrosPorReporte[$report['key']], true))
                                                <div class="input-field col s12 m6">
                                                    <select id="citas-estado" name="estado">
                                                        <option value="">Todos los estados</option>
                                                        @foreach($estadosCita as $valor => $etiqueta)<option value="{{ $valor }}" @selected(($filters['estado'] ?? '') === $valor)>{{ $etiqueta }}</option>@endforeach
                                                    </select>
                                                    <label for="citas-estado">Estado de la cita</label>
                                                </div>
                                            @endif
                                            @if(in_array('paciente', $filtrosPorReporte[$report['key']], true))
                                                <div class="input-field col s12">
                                                    <input id="{{ $report['key'] }}-paciente" name="paciente" type="search" maxlength="150" value="{{ $filters['paciente'] ?? '' }}" placeholder="Nombre, documento o teléfono">
                                                    <label for="{{ $report['key'] }}-paciente" class="active">Paciente</label>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="card-action right-align">
                                        <button class="btn waves-effect waves-light red" type="submit">PDF <i class="fa-solid fa-file-pdf white-text right"></i></button>
                                        <button class="btn waves-effect waves-light green" type="submit" formaction="{{ route('report.citas.exportar', ['reporte'=>$report['key'], 'formato'=>'excel']) }}">EXCEL <i class="fa-solid fa-file white-text right"></i></button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .clinica-report-page { padding-top:20px; padding-bottom:36px; }
    .clinica-report-container { padding:24px 26px; border-radius:16px; }
    .clinica-report-grid { display:flex; flex-wrap:wrap; }
    .clinica-report-grid > .col { display:flex; }
    .clinica-report-card { width:100%; display:flex; flex-direction:column; border-radius:12px; overflow:hidden; }
    .clinica-report-card form { display:flex; flex-direction:column; flex:1; }
    .clinica-report-card .card-content { flex:1; padding:24px 26px 10px; }
    .clinica-report-card .card-title { color:#414141; font-weight:700; }
    .clinica-report-card .card-title i { line-height:inherit; }
    .clinica-report-description { min-height:48px; margin:12px 0 18px; }
    .clinica-report-card .card-action { border-top:1px solid #e1e1e1; padding:16px 22px; }
    .clinica-report-card .card-action .btn { border-radius:26px; margin-left:6px; font-weight:700; }
    @media(max-width:600px) {
        .clinica-report-container { padding:16px 10px; }
        .clinica-report-card .card-action { display:flex; gap:8px; }
        .clinica-report-card .card-action .btn { flex:1; margin:0; }
    }
</style>
@endsection
