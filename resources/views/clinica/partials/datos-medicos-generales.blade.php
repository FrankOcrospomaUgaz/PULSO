@php
    $ticketMode = $ticketMode ?? false;
    $historyFields = [
        ['N.º historia', $patient->codigo_historia ?: ($ticketMode ? 'Se genera al guardar' : 'No asignado'), 'ticket-patient-history-code'],
        ['Ocupación', $patient->ocupacion ?: 'No registrada', 'ticket-patient-occupation'],
        ['Estado civil', $patient->estado_civil ?: 'No especificado', 'ticket-patient-civil-status'],
        ['Teléfono alternativo', $patient->telefono_secundario ?: 'No registrado', 'ticket-patient-phone'],
        ['Familiar responsable', $patient->familiar_responsable ?: 'No registrado', 'ticket-patient-responsible'],
        ['Derivado por', $patient->derivado_por ?: 'No registrado', 'ticket-patient-referral'],
        ['Antecedentes', $patient->antecedentes ?: 'Sin antecedentes registrados', 'ticket-patient-antecedents'],
        ['Alergias', $patient->alergias ?: 'Sin alergias registradas', 'ticket-patient-allergies'],
    ];
@endphp

<section class="clinica-medical-summary" aria-label="Datos médicos generales">
    <div class="clinica-medical-summary-heading">
        <span class="clinica-medical-summary-icon"><i class="fa-solid fa-file-medical"></i></span>
        <div>
            <h6>{{ $ticketMode ? 'Historia base del paciente' : 'Datos médicos generales' }}</h6>
            <p>Información importante para la atención</p>
        </div>
    </div>
    <div class="clinica-medical-summary-grid">
        @foreach($historyFields as [$label, $value, $id])
            <div class="clinica-medical-summary-item {{ in_array($label, ['Antecedentes', 'Alergias'], true) ? 'is-long' : '' }}">
                <span>{{ $label }}</span>
                <strong @if($ticketMode) id="{{ $id }}" @endif>{{ $value }}</strong>
            </div>
        @endforeach
    </div>
</section>
