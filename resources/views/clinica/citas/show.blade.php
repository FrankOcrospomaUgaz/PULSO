@php
    $acciones = match ($cita->estado) {
        'RESERVADA' => ['CONFIRMADA' => 'Confirmar cita', 'ATENDIDA' => 'Marcar como atendida', 'CANCELADA' => 'Cancelar cita', 'NO_ASISTIO' => 'Marcar que no asistió', 'POSTERGADA' => 'Postergar cita'],
        'CONFIRMADA' => ['ATENDIDA' => 'Marcar como atendida', 'CANCELADA' => 'Cancelar cita', 'NO_ASISTIO' => 'Marcar que no asistió', 'POSTERGADA' => 'Postergar cita'],
        'POSTERGADA' => ['CONFIRMADA' => 'Confirmar cita', 'CANCELADA' => 'Cancelar cita', 'POSTERGADA' => 'Cambiar fecha'],
        default => [],
    };
@endphp
<div class="main-body">
    <div class="row">
        <div class="col s12">
            <div class="card-content">
                <p class="grey-text text-darken-3 without-tb center card-title" id="modal-title"><i class="fa-regular fa-calendar-check left"></i>Detalle de atención</p>
            </div>
            <div class="card-body bg-white">
                <div class="row without-tb">
                    <div class="col s12 m8">
                        <h5 class="without-tb">{{ $cita->paciente->nombres }} {{ $cita->paciente->apellidos }}</h5>
                        <p class="grey-text text-darken-1">{{ $cita->servicio->nombre }} · {{ $cita->inicio->format('d/m/Y H:i') }} a {{ $cita->fin->format('H:i') }}</p>
                    </div>
                    <div class="col s12 m4 right-align">
                        <span class="clinica-cita-status cita-estado-{{ strtolower($cita->estado) }}">{{ str_replace('_', ' ', $cita->estado) }}</span>
                    </div>
                </div>

                <div class="row without-tb">
                    <div class="col s12 m6">
                        <h6><i class="fa-solid fa-user-injured"></i> Paciente</h6>
                        <p><b>Documento:</b> {{ $cita->paciente->numero_documento ?: 'No registrado' }}<br>
                            <b>Teléfono:</b> {{ $cita->paciente->telefono ?: 'No registrado' }}<br>
                            <b>Correo:</b> {{ $cita->paciente->email ?: 'No registrado' }}</p>
                    </div>
                    <div class="col s12 m6">
                        <h6><i class="fa-solid fa-user-doctor"></i> Profesional</h6>
                        <p>{{ $cita->profesional->nombres }} {{ $cita->profesional->apellidos }}<br>{{ $cita->profesional->especialidad }}</p>
                    </div>
                    <div class="col s12 m6">
                        <h6><i class="fa-solid fa-stethoscope"></i> Servicio</h6>
                        <p>{{ $cita->servicio->nombre }} · {{ $cita->servicio->duracion_minutos }} minutos · S/ {{ number_format((float) $cita->servicio->precio, 2) }}</p>
                    </div>
                    <div class="col s12 m6">
                        <h6><i class="fa-regular fa-clipboard"></i> Consulta</h6>
                        <p><b>Motivo:</b> {{ $cita->motivo ?: 'No especificado' }}<br>
                            <b>Notas:</b> {{ $cita->notas ?: 'Sin notas' }}</p>
                    </div>
                </div>

                @if($acciones)
                    <form id="clinica-cita-update-form" method="POST" action="{{ route('citas.estado', $cita->id) }}" data-redirect-url="{{ route('calendario-citas.index') }}">
                        @csrf @method('PATCH')
                        <h6>Actualizar cita</h6>
                        <div class="row without-tb">
                            <div class="input-field col s12 m6">
                                <select id="clinica-update-cita-estado" name="estado" required><option value="" disabled selected>Selecciona una acción</option>@foreach($acciones as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach</select>
                                <label for="clinica-update-cita-estado">Acción</label>
                            </div>
                            <div id="clinica-update-cita-fecha-wrap" class="input-field col s12 m6" style="display:none">
                                <input id="clinica-update-cita-fecha" type="datetime-local" name="nuevo_inicio" min="{{ now()->format('Y-m-d\\TH:i') }}">
                                <label for="clinica-update-cita-fecha" class="active">Nueva fecha y hora</label>
                            </div>
                            <div class="input-field col s12"><textarea id="clinica-update-cita-notas" name="notas" maxlength="2000" class="materialize-textarea">{{ $cita->notas }}</textarea><label for="clinica-update-cita-notas" class="active">Notas internas (opcional)</label></div>
                        </div>
                        <div class="modal-footer"><button type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-check left"></i>Guardar cambios</button><a href="#!" class="modal-close btn-flat">Cerrar</a></div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
