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
            <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title" id="modal-title"><i class="fa-solid fa-pen-to-square left"></i>Citas | Editar</p></div>
            <div class="card-body bg-white">
                @if(!$acciones)
                    <div class="card-panel amber lighten-5">Esta cita no tiene cambios de estado disponibles.</div>
                @else
                    <div class="clinica-actualizar-cita-resumen"><strong>{{ $cita->paciente->nombres }} {{ $cita->paciente->apellidos }}</strong><span>{{ $cita->servicio->nombre }} · {{ $cita->profesional->nombres }} {{ $cita->profesional->apellidos }} · {{ $cita->inicio->format('d/m/Y H:i') }}</span></div>
                    <form id="clinica-cita-update-form" method="POST" action="{{ route('citas.estado', $cita->id) }}" data-redirect-url="{{ route('citas.index', ['fecha' => $cita->inicio->toDateString()]) }}">
                        @csrf @method('PATCH')
                        <div class="modal-content">
                            <div class="row without-tb" id="modal-form">
                                <div class="input-field col s12">
                                    <select id="clinica-update-cita-estado" name="estado" required><option value="" disabled selected>Selecciona una acción</option>@foreach($acciones as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach</select>
                                    <label for="clinica-update-cita-estado">Acción</label>
                                </div>
                                <div id="clinica-update-cita-fecha-wrap" class="input-field col s12" style="display:none"><input id="clinica-update-cita-fecha" type="datetime-local" name="nuevo_inicio" min="{{ now()->format('Y-m-d\\TH:i') }}"><label for="clinica-update-cita-fecha" class="active">Nueva fecha y hora</label></div>
                                <div class="input-field col s12"><textarea id="clinica-update-cita-notas" name="notas" maxlength="2000" class="materialize-textarea">{{ $cita->notas }}</textarea><label for="clinica-update-cita-notas" class="active">Notas internas (opcional)</label></div>
                            </div>
                        </div>
                        <div class="col s12 mt20 mt-2"><div class="modal-footer"><button type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-check left"></i>Guardar cambios</button><a href="#!" class="modal-close btn-flat">Cerrar</a></div></div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
