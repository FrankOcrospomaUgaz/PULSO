@extends('layouts.app')
@section('template_title') Calendario de citas @endsection
@section('content')
    <div class="main-body clinica-crud-page"><div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content"><div class="card-content">
            <div class="row" style="display:flex;align-items:center;flex-wrap:wrap;margin-bottom:8px">
                <div class="col s12 m6"><span class="card-title"><i class="fa-regular fa-calendar left"></i>Calendario de citas</span></div>
                <div class="col s12 m6 right-align clinica-calendar-actions">
                    <a href="{{ route('citas.create', ['origen' => 'calendario']) }}" class="btn waves-effect waves-light btn-crear" data-titulo="Agenda clínica | Nueva cita"><i class="fa-solid fa-plus left"></i>Nueva cita</a>
                    <a class="btn light-blue darken-1 waves-effect waves-light btn-cargar-crud" href="{{ route('citas.index') }}" data-titulo="Citas y reservas" data-icono="fa-regular fa-calendar-check left"><i class="fa-solid fa-list left"></i>Gestionar citas</a>
                </div>
            </div>
            <div id="clinical-calendar" data-events-url="{{ route('calendario-citas.eventos') }}"></div>
        </div></div>
    </div></div></div>

    <a id="clinica-cita-abrir-detalle" class="btn-crear" href="#" data-url-template="{{ route('citas.show', ['id' => '__ID__']) }}" data-titulo="Detalle de atención" hidden></a>

@endsection
