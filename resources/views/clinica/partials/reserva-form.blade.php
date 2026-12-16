<form id="cita-reserva-form" method="POST" action="{{ route('citas.store') }}" class="form-reserva-clinica" data-availability-url="{{ route('citas.disponibilidad') }}" @isset($redirectUrl) data-redirect-url="{{ $redirectUrl }}" @endisset>
    @csrf
    @isset($origen)<input type="hidden" name="origen" value="{{ $origen }}">@endisset
    <div class="row without-tb" id="modal-form">
        <div class="col s12">
            <div class="row">
                <div class="input-field col s12 m6 clinica-selection-field">
                    <input type="text" id="paciente_autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.pacientes-clinicos') }}" data-id-target="#paciente_id" placeholder="Buscar paciente por nombre o documento" autocomplete="off">
                    <input type="hidden" id="paciente_id" name="paciente_id" required>
                    <a href="{{ route('pacientes.create', ['seleccionar_en_cita' => 1]) }}" class="btn-floating teal btn-crear btn-agregar-clinico" data-target-input="paciente_autocomplete" aria-label="Agregar paciente" title="Agregar paciente"><i class="fa-solid fa-plus"></i></a>
                    <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="paciente_autocomplete" style="display:none" aria-label="Quitar paciente"><i class="fa-solid fa-xmark"></i></button>
                    <label for="paciente_autocomplete" class="active">Paciente</label>
                </div>
                <div class="input-field col s12 m6 clinica-selection-field">
                    <input type="text" id="profesional_autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.profesionales-clinicos') }}" data-id-target="#profesional_id" placeholder="Buscar profesional por nombre o especialidad" autocomplete="off">
                    <input type="hidden" id="profesional_id" name="profesional_id" required>
                    <a href="{{ route('profesionales.create', ['seleccionar_en_cita' => 1]) }}" class="btn-floating teal btn-crear btn-agregar-clinico" data-target-input="profesional_autocomplete" aria-label="Agregar profesional" title="Agregar profesional"><i class="fa-solid fa-plus"></i></a>
                    <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="profesional_autocomplete" style="display:none" aria-label="Quitar profesional"><i class="fa-solid fa-xmark"></i></button>
                    <label for="profesional_autocomplete" class="active">Profesional</label>
                </div>
            </div>

            <div class="row">
                <div class="input-field col s12 m6">
                    <select id="servicio_id" name="servicio_id" required disabled>
                        <option value="" disabled selected>Selecciona primero un profesional</option>
                        @foreach($servicios as $s)
                            <option value="{{ $s->id }}" data-especialidad="{{ $s->especialidad }}">{{ $s->nombre }} · {{ $s->duracion_minutos }} min · S/ {{ number_format($s->precio, 2) }}</option>
                        @endforeach
                    </select>
                    <label for="servicio_id">Servicio</label>
                </div>
                <div class="input-field col s12 m6">
                    <input id="availability_date" type="date" min="{{ now()->toDateString() }}" value="{{ $date }}" required>
                    <label for="availability_date" class="active">Fecha para consultar disponibilidad</label>
                </div>
            </div>

            <div class="row">
                <div class="col s12" id="availability" aria-live="polite">
                    <small class="grey-text">Elige un profesional y una fecha para consultar su disponibilidad.</small>
                </div>
            </div>

            <div class="row">
                <div class="input-field col s12 m6">
                    <input id="inicio" type="datetime-local" name="inicio" min="{{ now()->format('Y-m-d\\TH:i') }}" required>
                    <label for="inicio" class="active">Fecha y hora de la cita</label>
                </div>
                <div class="input-field col s12 m6">
                    <input id="motivo" name="motivo" maxlength="1000">
                    <label for="motivo">Motivo de consulta (opcional)</label>
                </div>
            </div>
        </div>
    </div>
</form>
