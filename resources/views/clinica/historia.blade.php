@extends('layouts.app')

@section('template_title') Historia clínica | {{ $patient->nombres }} {{ $patient->apellidos }} @endsection

@section('content')
<div class="main-body clinica-crud-page clinica-historia-page">
    <div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content"><div class="card-content">
            <div class="clinica-historia-heading">
                <div>
                    <span class="clinica-historia-eyebrow"><i class="fa-solid fa-file-medical"></i> Registro del paciente</span>
                    <h4>Historia clínica</h4>
                    <h5>{{ $patient->nombres }} {{ $patient->apellidos }}</h5>
                    <p class="grey-text">Documento: {{ $patient->numero_documento ?: 'No registrado' }} · Teléfono: {{ $patient->telefono ?: 'No registrado' }}</p>
                </div>
                <a href="{{ url()->previous() }}" class="btn-flat waves-effect"><i class="fa-solid fa-arrow-left left"></i>Volver</a>
            </div>

            @if($timeline->isEmpty())
                <div class="card-panel blue-grey lighten-5 center-align">Este paciente aún no tiene citas ni atenciones registradas.</div>
            @else
                <div class="clinica-historia-timeline">
                    @foreach($timeline as $evento)
                        <article class="clinica-historia-entry">
                            <div class="clinica-historia-entry-marker"><i class="fa-solid {{ $evento['atencion'] ? 'fa-notes-medical' : 'fa-calendar-check' }}"></i></div>
                            <div class="clinica-historia-entry-body">
                                <div class="clinica-historia-entry-heading">
                                    <div>
                                        <span class="clinica-historia-entry-type">{{ $evento['tipo'] }}</span>
                                        <h5>{{ $evento['servicio'] }}</h5>
                                        <p>{{ $evento['fecha']?->format('d/m/Y H:i') ?? 'Fecha no disponible' }} · {{ $evento['profesional'] }}</p>
                                    </div>
                                    <span class="new badge {{ $evento['estado'] === 'ATENDIDA' ? 'green' : 'blue-grey' }}" data-badge-caption="">{{ $evento['estado'] }}</span>
                                </div>

                                @if($evento['motivo'])
                                    <p><strong>Motivo:</strong> {{ $evento['motivo'] }}</p>
                                @endif

                                @if($evento['atencion'])
                                    @php($atencion = $evento['atencion'])
                                    <div class="clinica-historia-notes">
                                        @foreach([
                                            'Antecedentes' => $atencion->antecedentes,
                                            'Alergias' => $atencion->alergias,
                                            'Evaluación clínica' => $atencion->evaluacion,
                                            'Diagnóstico' => $atencion->diagnostico,
                                            'Tratamiento / procedimiento' => $atencion->tratamiento,
                                            'Indicaciones' => $atencion->indicaciones,
                                            'Evolución' => $atencion->evolucion,
                                        ] as $label => $value)
                                            @if($value)<div><strong>{{ $label }}:</strong><p>{{ $value }}</p></div>@endif
                                        @endforeach
                                    </div>
                                    @php
                                        $signos = collect([
                                            'Presión arterial' => $atencion->presion_arterial,
                                            'Temperatura' => $atencion->temperatura ? $atencion->temperatura.' °C' : null,
                                            'Peso' => $atencion->peso ? $atencion->peso.' kg' : null,
                                            'Talla' => $atencion->talla ? $atencion->talla.' cm' : null,
                                            'Pulso' => $atencion->frecuencia_cardiaca ? $atencion->frecuencia_cardiaca.' por min.' : null,
                                            'Saturación O₂' => $atencion->saturacion_oxigeno ? $atencion->saturacion_oxigeno.'%' : null,
                                        ])->filter();
                                    @endphp
                                    @if($signos->isNotEmpty())
                                        <p class="clinica-historia-vitals"><strong>Signos vitales:</strong> {{ $signos->map(fn ($value, $label) => $label.': '.$value)->implode(' · ') }}</p>
                                    @endif
                                    @if($atencion->proxima_atencion_at)
                                        <p><strong>Próxima atención recomendada:</strong> {{ $atencion->proxima_atencion_at->format('d/m/Y H:i') }}</p>
                                    @endif
                                @endif

                                <div class="clinica-historia-entry-actions">
                                    @if($evento['ticket'])
                                        <a href="{{ route('tickets.show', $evento['ticket']->id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Ticket de atención"><i class="fa-solid fa-ticket left"></i>Ver ticket</a>
                                        @if($evento['atencion'])
                                            <a href="{{ route('tickets.edit', $evento['ticket']->id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Editar atención clínica"><i class="fa-solid fa-pen-to-square left"></i>Editar registro</a>
                                        @endif
                                        @if($evento['ticket']->venta)
                                            <a href="{{ route('movventa.edit', $evento['ticket']->venta->id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Movimientos de Caja | Venta"><i class="fa-solid fa-file-invoice-dollar left"></i>Ver venta</a>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div></div>
    </div></div>
</div>
@endsection
