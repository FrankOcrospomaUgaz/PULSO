@php
    $editing = $editing ?? false;
    $ticket = $ticket ?? null;
    $oldDetails = old('detalles', $ticket ? $ticket->detalles->map(fn ($detail) => [
        'servicio_id' => $detail->servicio_id,
        'producto_id' => $detail->producto_id,
        'producto_nombre' => $detail->producto?->descripcion,
        'profesional_id' => $detail->profesional_id,
        'descripcion' => $detail->descripcion,
        'cantidad' => $detail->cantidad,
        'precio' => $detail->precio,
        'descuento_tipo' => $detail->descuento_tipo,
        'descuento' => $detail->descuento,
        'participacion_hospital' => $detail->participacion_hospital,
        'participacion_profesional' => $detail->participacion_profesional,
    ])->values()->all() : []);
    $formUrl = $editing ? route('tickets.update', $ticket->id) : route('tickets.store');
    $pacienteId = old('paciente_id', $ticket?->paciente_id);
    $pacienteSeleccionado = $pacientes->firstWhere('id', $pacienteId);
@endphp
<div class="main-body">
    <div class="row">
        <div class="col s12">
            <div class="card-content">
                <p class="grey-text text-darken-3 without-tb center card-title" id="modal-title">
                    <i class="fa-solid fa-{{ $editing ? 'pencil' : 'plus' }} left"></i>Tickets de atención | {{ $editing ? 'Editar' : 'Nuevo' }}
                </p>
            </div>
            <div class="card-body bg-white">
                <div id="ticket-errors" class="card-panel red lighten-5 red-text text-darken-3" hidden></div>
                @if($errors->any())
                    <div class="card-panel red lighten-5 red-text text-darken-3">{{ $errors->first() }}</div>
                @endif
                @if($pacientes->isEmpty())
                    <div class="card-panel amber lighten-5">
                        Primero registra un paciente clínico para crear su ticket.
                        <a href="{{ route('pacientes.create') }}" class="btn-cargar-crud" data-icono="fa-solid fa-user-injured" data-titulo="Nuevo paciente">Registrar paciente</a>
                    </div>
                @endif

                <form method="POST" action="{{ $formUrl }}" id="ticket-form" data-crud-ajax
                    data-has-patients="{{ $pacientes->isNotEmpty() ? '1' : '0' }}"
                    data-services="{{ json_encode($serviceOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                    data-professionals="{{ json_encode($professionalOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                    data-old-details="{{ json_encode($oldDetails, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    <input type="hidden" id="form-action-url" value="{{ $formUrl }}">
                    <div class="modal-content">
                        <div class="row without-tb" id="modal-form">
                            <div class="col s12">
                                <div class="row">
                                    <div class="col s12 m6 l4 input-field">
                                        <input id="ticket-fecha" type="date" name="fecha" value="{{ old('fecha', $ticket?->fecha?->toDateString() ?? now()->toDateString()) }}" required>
                                        <label for="ticket-fecha">Fecha</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field">
                                        <input id="ticket-fecha-atencion" type="date" name="fecha_atencion" value="{{ old('fecha_atencion', $ticket?->fecha_atencion?->toDateString() ?? now()->toDateString()) }}" required>
                                        <label for="ticket-fecha-atencion">Fecha de atención</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field clinica-selection-field">
                                        <input type="text" id="ticket-paciente-autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.pacientes-clinicos') }}" data-id-target="#ticket-paciente-id" placeholder="Buscar paciente por nombre o documento" value="{{ $pacienteSeleccionado ? trim($pacienteSeleccionado->apellidos.' '.$pacienteSeleccionado->nombres).($pacienteSeleccionado->numero_documento ? ' · '.$pacienteSeleccionado->numero_documento : '') : '' }}" autocomplete="off">
                                        <input type="hidden" id="ticket-paciente-id" name="paciente_id" value="{{ $pacienteId }}" required>
                                        <a href="{{ route('pacientes.create', ['seleccionar_en_ticket' => 1]) }}" class="btn-floating teal btn-crear btn-agregar-clinico" data-target-input="ticket-paciente-autocomplete" aria-label="Crear paciente" title="Crear paciente"><i class="fa-solid fa-plus"></i></a>
                                        <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="ticket-paciente-autocomplete" style="display:{{ $pacienteSeleccionado ? 'inline-flex' : 'none' }}" aria-label="Quitar paciente" title="Quitar paciente"><i class="fa-solid fa-xmark"></i></button>
                                        <label for="ticket-paciente-autocomplete" class="active">Paciente</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field">
                                        <select id="ticket-tipo" name="tipo_paciente" required>
                                            <option value="Particular" @selected(old('tipo_paciente', $ticket?->tipo_paciente ?? 'Particular') === 'Particular')>Particular</option>
                                            <option value="Convenio" @selected(old('tipo_paciente', $ticket?->tipo_paciente) === 'Convenio')>Convenio</option>
                                        </select>
                                        <label for="ticket-tipo">Tipo de paciente</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field">
                                        <select id="ticket-condicion" name="condicion" required>
                                            <option value="Consulta externa" @selected(old('condicion', $ticket?->condicion ?? 'Consulta externa') === 'Consulta externa')>Consulta externa</option>
                                            <option value="Urgencia" @selected(old('condicion', $ticket?->condicion) === 'Urgencia')>Urgencia</option>
                                            <option value="Atencion Covid" @selected(old('condicion', $ticket?->condicion) === 'Atencion Covid')>Atención COVID</option>
                                            <option value="Salud Ocupacional" @selected(old('condicion', $ticket?->condicion) === 'Salud Ocupacional')>Salud ocupacional</option>
                                        </select>
                                        <label for="ticket-condicion">Condición</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field">
                                        <input type="text" id="ticket-service-autocomplete" class="autocomplete" data-autocomplete-url="{{ route('autocomplete.ticket-clinico-items') }}" placeholder="Buscar servicio o producto por nombre o código" autocomplete="off">
                                        <label for="ticket-service-autocomplete" class="active">Agregar servicio o producto</label>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col s12">
                                <input type="hidden" name="editar_reparticion" value="1" id="ticket-split">
                                    </div>
                                    <div class="col s12 ticket-detail-table-wrap">
                                        <table class="ticket-detail-table highlight striped centered responsive-table" style="width:max-content;min-width:100%">
                                            <thead class="thead-custom">
                                                <tr>
                                                    <th>Tipo / servicio o producto</th><th>Profesional</th><th hidden>Descripción</th>
                                                    <th width="70" nowrap>Cant.</th>
                                                    <th width="115" nowrap>Precio (S/)</th>
                                                    <th width="78" nowrap>DESC. <select id="ticket-descuento-tipo" class="browser-default" aria-label="Tipo de descuento" style="display:inline-block;width:42px;min-width:42px;margin:0;padding:0;color:inherit;background:transparent;border:0"><option value="PORCENTAJE">%</option><option value="MONTO">S/</option></select></th>
                                                    <th class="ticket-split-column" width="115" nowrap>Hospital</th>
                                                    <th class="ticket-split-column" width="125" nowrap>Profesional</th>
                                                    <th width="125" nowrap>Subtotal</th><th width="55"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="ticket-details"></tbody>
                                        </table>
                                    </div>
                                    <div class="col s12">
                                        <p>Total del ticket <strong id="ticket-total">S/ 0.00</strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col s12 mt20 mt-2">
                        <div class="modal-footer">
                            <button type="submit" class="btn waves-effect waves-light" @disabled($pacientes->isEmpty())>
                                <i class="fa-solid fa-check left"></i>{{ $editing ? 'Actualizar ticket' : 'Registrar ticket' }}
                            </button>
                            <a href="#!" class="modal-close waves-effect waves-green btn-flat">Cerrar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
