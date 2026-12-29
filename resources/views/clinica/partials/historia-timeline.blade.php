@php
    $showActions = $showActions ?? false;
@endphp
@if($timeline->isEmpty())
    <div class="clinica-history-empty">
        <i class="fa-regular fa-clipboard"></i>
        <div><strong>Sin atenciones registradas</strong><span>Este paciente aún no tiene citas ni atenciones clínicas guardadas.</span></div>
    </div>
@else
    <div class="clinica-historia-timeline">
        @foreach($timeline as $evento)
            @php
                $atencion = $evento['atencion'];
                $signos = collect([
                    'Presión arterial' => $atencion?->presion_arterial,
                    'Temperatura' => $atencion?->temperatura ? $atencion->temperatura.' °C' : null,
                    'Peso' => $atencion?->peso ? $atencion->peso.' kg' : null,
                    'Talla' => $atencion?->talla ? $atencion->talla.' cm' : null,
                    'Pulso' => $atencion?->frecuencia_cardiaca ? $atencion->frecuencia_cardiaca.' por min.' : null,
                    'Saturación O₂' => $atencion?->saturacion_oxigeno ? $atencion->saturacion_oxigeno.'%' : null,
                ])->filter();
            @endphp
            <article class="clinica-historia-entry">
                <div class="clinica-historia-entry-marker"><i class="fa-solid {{ $atencion ? 'fa-notes-medical' : 'fa-calendar-check' }}"></i></div>
                <div class="clinica-historia-entry-body">
                    <div class="clinica-historia-entry-heading">
                        <div>
                            <span class="clinica-historia-entry-type">{{ $evento['tipo'] }}</span>
                            <h5>{{ $evento['servicio'] }}</h5>
                            <p>{{ $evento['fecha']?->format('d/m/Y H:i') ?? 'Fecha no disponible' }} · {{ $evento['profesional'] }}</p>
                        </div>
                        <span class="clinica-history-status {{ $evento['estado'] === 'ATENDIDA' ? 'is-done' : '' }}">{{ $evento['estado'] }}</span>
                    </div>

                    @if($evento['motivo'])<p class="clinica-history-reason"><strong>Motivo:</strong> {{ $evento['motivo'] }}</p>@endif

                    @if($atencion)
                        @php
                            $notas = [
                                'Antecedentes' => $atencion->antecedentes,
                                'Alergias' => $atencion->alergias,
                                'Evaluación clínica' => $atencion->evaluacion,
                                'Diagnóstico' => $atencion->diagnostico,
                                'Tratamiento / procedimiento' => $atencion->tratamiento,
                                'Indicaciones' => $atencion->indicaciones,
                                'Evolución' => $atencion->evolucion,
                            ];
                        @endphp
                        <div class="clinica-historia-notes">
                            @foreach($notas as $label => $value)
                                @if($value)<div><strong>{{ $label }}</strong><p>{{ $value }}</p></div>@endif
                            @endforeach
                        </div>
                        @if($signos->isNotEmpty())
                            <p class="clinica-historia-vitals"><strong>Signos vitales:</strong> {{ $signos->map(fn ($value, $label) => $label.': '.$value)->implode(' · ') }}</p>
                        @endif
                        @if($atencion->proxima_atencion_at)
                            <p class="clinica-history-next"><strong>Próxima atención recomendada:</strong> {{ $atencion->proxima_atencion_at->format('d/m/Y H:i') }}</p>
                        @endif
                    @endif

                    @if($showActions && $evento['ticket'])
                        <div class="clinica-historia-entry-actions">
                            <a href="{{ route('tickets.show', $evento['ticket']->id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Ticket de atención"><i class="fa-solid fa-ticket left"></i>Ver ticket</a>
                            @if($atencion)<a href="{{ route('tickets.edit', $evento['ticket']->id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Editar atención clínica"><i class="fa-solid fa-pen-to-square left"></i>Editar registro</a>@endif
                            @if($evento['ticket']->venta)<a href="{{ route('movventa.edit', $evento['ticket']->venta->id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Movimientos de Caja | Venta"><i class="fa-solid fa-file-invoice-dollar left"></i>Ver venta</a>@endif
                        </div>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif
