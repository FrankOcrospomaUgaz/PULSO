@extends('layouts.app')
@section('template_title') Calendario de citas @endsection
@section('content')
    <div class="main-body clinica-crud-page"><div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content"><div class="card-content">
            <div class="row" style="display:flex;align-items:center;flex-wrap:wrap;margin-bottom:8px">
                <div class="col s12 m6"><span class="card-title"><i class="fa-regular fa-calendar left"></i>Calendario de citas</span></div>
                <div class="col s12 m6 right-align clinica-calendar-actions">
                    <button type="button" class="btn waves-effect waves-light clinica-open-new-appointment"><i class="fa-solid fa-plus left"></i>Nueva cita</button>
                    <a class="btn waves-effect waves-light btn-cargar-crud" href="{{ route('citas.index') }}" data-titulo="Citas y reservas" data-icono="fa-regular fa-calendar-check left"><i class="fa-solid fa-list left"></i>Gestionar citas</a>
                </div>
            </div>
            <div id="clinical-calendar" data-events-url="{{ route('calendario-citas.eventos') }}"></div>
        </div></div>
    </div></div></div>

    <div id="clinica-cita-modal" class="modal modal-fixed-footer clinica-cita-modal" data-status-url-template="{{ route('citas.estado', ['id' => '__ID__']) }}">
        <div class="modal-content">
            <div class="main-body"><div class="row"><div class="col s12">
            <div class="card-content">
            <div class="clinica-cita-modal-heading">
                <div>
                    <span class="clinica-cita-eyebrow">Detalle de atención</span>
                    <h4 id="clinica-cita-titulo">Cita</h4>
                    <p id="clinica-cita-fecha" class="clinica-cita-fecha"></p>
                </div>
                <span id="clinica-cita-estado" class="clinica-cita-status"></span>
            </div>
            </div>

            <div class="card-body bg-white">
            <div class="clinica-cita-detail-grid">
                <section class="clinica-cita-detail-card">
                    <h6><i class="fa-solid fa-user-injured"></i> Paciente</h6>
                    <strong id="clinica-cita-paciente">—</strong>
                    <span id="clinica-cita-documento"></span>
                    <span id="clinica-cita-telefono"></span>
                    <span id="clinica-cita-email"></span>
                </section>
                <section class="clinica-cita-detail-card">
                    <h6><i class="fa-solid fa-user-doctor"></i> Profesional</h6>
                    <strong id="clinica-cita-profesional">—</strong>
                    <span id="clinica-cita-especialidad"></span>
                </section>
                <section class="clinica-cita-detail-card">
                    <h6><i class="fa-solid fa-stethoscope"></i> Servicio</h6>
                    <strong id="clinica-cita-servicio">—</strong>
                    <span id="clinica-cita-duracion"></span>
                    <span id="clinica-cita-precio"></span>
                </section>
                <section class="clinica-cita-detail-card">
                    <h6><i class="fa-regular fa-clipboard"></i> Consulta</h6>
                    <strong>Motivo</strong>
                    <span id="clinica-cita-motivo"></span>
                    <strong>Notas</strong>
                    <span id="clinica-cita-notas"></span>
                </section>
            </div>

            <form id="clinica-cita-estado-form" class="clinica-cita-state-form" method="POST">
                @csrf
                @method('PATCH')
                <h6>Actualizar cita</h6>
                <div class="row without-tb" style="margin-bottom:0">
                    <div class="input-field col s12 m6">
                        <select id="clinica-cita-nuevo-estado" name="estado" class="browser-default" required>
                            <option value="">Selecciona una acción</option>
                        </select>
                    </div>
                    <div id="clinica-cita-postergar-wrap" class="input-field col s12 m6" style="display:none">
                        <input id="clinica-cita-nuevo-inicio" type="datetime-local" name="nuevo_inicio" min="{{ now()->format('Y-m-d\\TH:i') }}">
                        <label for="clinica-cita-nuevo-inicio" class="active">Nueva fecha y hora</label>
                    </div>
                    <div class="input-field col s12">
                        <input id="clinica-cita-notas-update" name="notas" maxlength="2000">
                        <label for="clinica-cita-notas-update" class="active">Notas internas (opcional)</label>
                    </div>
                    <div class="col s12"><button id="clinica-cita-guardar-estado" type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-check left"></i>Guardar cambios</button></div>
                </div>
            </form>
            </div>
            </div></div></div>
        </div>
        <div class="modal-footer">
            <a href="{{ route('citas.index') }}" class="btn-flat btn-cargar-crud" data-titulo="Citas y reservas" data-icono="fa-regular fa-calendar-check left">Gestionar agenda</a>
            <button type="button" class="modal-close btn-flat">Cerrar</button>
        </div>
    </div>

    <div id="clinica-nueva-cita-modal" class="modal modal-fixed-footer clinica-nueva-cita-modal">
        <div class="modal-content">
            <div class="main-body"><div class="row"><div class="col s12">
                <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title"><i class="fa-solid fa-calendar-plus left"></i>Agenda clínica | Nueva cita</p></div>
                <div class="card-body bg-white">
                    <p class="grey-text">Selecciona paciente, profesional y servicio para revisar horarios disponibles.</p>
                    @include('clinica.partials.reserva-form', ['redirectUrl' => route('calendario-citas.index')])
                </div>
            </div></div></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-close btn-flat">Cerrar</button>
        </div>
    </div>
@endsection
