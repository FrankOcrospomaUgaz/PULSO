@extends('layouts.app')
@section('template_title') Calendario de citas @endsection
@section('content')
    <div class="main-body"><div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content"><div class="card-content">
            <div class="row" style="display:flex;align-items:center;flex-wrap:wrap;margin-bottom:8px">
                <div class="col s12 m8"><span class="card-title"><i class="fa-regular fa-calendar left"></i>Calendario de citas</span></div>
                <div class="col s12 m4 right-align"><a class="btn waves-effect waves-light btn-cargar-crud" href="{{ route('citas.index') }}" data-titulo="Citas y reservas" data-icono="fa-regular fa-calendar-check left"><i class="fa-solid fa-list left"></i>Gestionar citas</a></div>
            </div>
            <div id="clinical-calendar" data-events-url="{{ route('calendario-citas.eventos') }}"></div>
        </div></div>
    </div></div></div>
@endsection
