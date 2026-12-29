@extends('layouts.app')

@section('template_title') Historia clínica | {{ $patient->nombres }} {{ $patient->apellidos }} @endsection

@section('content')
<div class="main-body clinica-crud-page clinica-historia-page">
    <div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content"><div class="card-content">
            <div class="clinica-historia-heading">
                <div>
                    <h5>{{ $patient->nombres }} {{ $patient->apellidos }}</h5>
                    <p class="grey-text">Documento: {{ $patient->numero_documento ?: 'No registrado' }} · Teléfono: {{ $patient->telefono ?: 'No registrado' }}</p>
                </div>
            </div>

            @include('clinica.partials.datos-medicos-generales', ['patient' => $patient])
            @include('clinica.partials.historia-timeline', ['timeline' => $timeline, 'showActions' => true])
        </div></div>
    </div></div>
</div>
@endsection
