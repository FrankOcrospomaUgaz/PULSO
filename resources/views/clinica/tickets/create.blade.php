@php
    $editing = $editing ?? false;
    $ticket = $ticket ?? null;
    $cita = $cita ?? null;
    $atencionClinica = $atencionClinica ?? null;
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
    ])->values()->all() : ($cita ? [[
        'servicio_id' => $cita->servicio_id,
        'profesional_id' => $cita->profesional_id,
        'descripcion' => $cita->servicio->nombre,
        'cantidad' => 1,
        'precio' => $cita->servicio->precio,
        'descuento_tipo' => 'PORCENTAJE',
        'descuento' => 0,
        'participacion_hospital' => $cita->servicio->participacion_hospital,
        'participacion_profesional' => $cita->servicio->participacion_profesional,
    ]] : []));
    $formUrl = $editing ? route('tickets.update', $ticket->id) : route('tickets.store');
    $pacienteId = old('paciente_id', $ticket?->paciente_id ?? $cita?->paciente_id);
    $pacienteSeleccionado = $pacientes->firstWhere('id', $pacienteId);
    $billeterasActivas = collect($billeteras ?? [])->filter(fn ($wallet) => Str::contains(Str::lower($wallet->descripcion), ['yape', 'plin']));
@endphp
@extends('layouts.app')

@section('template_title') Tickets de atención | {{ $editing ? 'Editar' : 'Nuevo' }} @endsection

@section('content')
<div class="main-body clinica-crud-page">
    <div class="row"><div class="col s12"><div class="card main-content">
        <div class="card-content ticket-create-content">
    <div class="row">
        <div class="col s12">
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
                @if(!$editing && $cajas->isEmpty())
                    <div class="card-panel amber lighten-5">No hay una caja con turno abierto en esta sucursal. Abre un turno de caja para registrar el cobro.</div>
                @endif

                <form method="POST" action="{{ $formUrl }}" id="ticket-form" data-crud-ajax
                    data-has-patients="{{ $pacientes->isNotEmpty() ? '1' : '0' }}"
                    data-services="{{ json_encode($serviceOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                    data-professionals="{{ json_encode($professionalOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                    data-old-details="{{ json_encode($oldDetails, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                    data-default-professional-id="{{ $cita?->profesional_id ?? '' }}">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    @if($cita)<input type="hidden" name="cita_id" value="{{ $cita->id }}">@endif
                    <input type="hidden" id="form-action-url" value="{{ $formUrl }}">
                    <div class="ticket-page-form">
                        <div class="row without-tb ticket-fields-grid" id="modal-form">
                            <div class="col s12">
                                <div class="row">
                                    <div class="col s12 m6 l4 input-field">
                                        <input id="ticket-fecha" type="date" name="fecha" value="{{ old('fecha', $ticket?->fecha?->toDateString() ?? $cita?->inicio?->toDateString() ?? now()->toDateString()) }}" required>
                                        <label for="ticket-fecha">Fecha</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field">
                                        <input id="ticket-fecha-atencion" type="date" name="fecha_atencion" value="{{ old('fecha_atencion', $ticket?->fecha_atencion?->toDateString() ?? $cita?->inicio?->toDateString() ?? now()->toDateString()) }}" required>
                                        <label for="ticket-fecha-atencion">Fecha de atención</label>
                                    </div>
                                    <div class="col s12 m6 l4 input-field clinica-selection-field">
                                        <input type="text" id="ticket-paciente-autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.pacientes-clinicos') }}" data-id-target="#ticket-paciente-id" placeholder="Buscar paciente por nombre o documento" value="{{ $pacienteSeleccionado ? trim($pacienteSeleccionado->apellidos.' '.$pacienteSeleccionado->nombres).($pacienteSeleccionado->numero_documento ? ' · '.$pacienteSeleccionado->numero_documento : '') : '' }}" autocomplete="off">
                                        <input type="hidden" id="ticket-paciente-id" name="paciente_id" value="{{ $pacienteId }}" required>
                                        <a href="{{ route('pacientes.create', ['seleccionar_en_ticket' => 1]) }}" class="btn-floating teal btn-crear btn-agregar-clinico" data-target-input="ticket-paciente-autocomplete" aria-label="Crear paciente" title="Crear paciente"><i class="fa-solid fa-plus"></i></a>
                                        <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="ticket-paciente-autocomplete" style="display:{{ $pacienteSeleccionado ? 'inline-flex' : 'none' }}" aria-label="Quitar paciente" title="Quitar paciente"><i class="fa-solid fa-xmark"></i></button>
                                        <label for="ticket-paciente-autocomplete" class="active">Paciente</label>
                                    </div>
                                    <div class="col s12" id="ticket-patient-history" @if(!$pacienteSeleccionado) hidden @endif>
                                        <div class="card-panel blue lighten-5" style="margin-top:0">
                                            <strong><i class="fa-solid fa-file-medical"></i> Historia base del paciente</strong>
                                            <div class="row" style="margin:8px 0 0">
                                                <div class="col s12 m4"><strong>N.º historia:</strong> <span id="ticket-patient-history-code">{{ $pacienteSeleccionado?->codigo_historia ?: 'Se genera al guardar' }}</span></div>
                                                <div class="col s12 m4"><strong>Ocupación:</strong> <span id="ticket-patient-occupation">{{ $pacienteSeleccionado?->ocupacion ?: 'No registrada' }}</span></div>
                                                <div class="col s12 m4"><strong>Estado civil:</strong> <span id="ticket-patient-civil-status">{{ $pacienteSeleccionado?->estado_civil ?: 'No especificado' }}</span></div>
                                                <div class="col s12 m4"><strong>Teléfono alternativo:</strong> <span id="ticket-patient-phone">{{ $pacienteSeleccionado?->telefono_secundario ?: 'No registrado' }}</span></div>
                                                <div class="col s12 m4"><strong>Familiar responsable:</strong> <span id="ticket-patient-responsible">{{ $pacienteSeleccionado?->familiar_responsable ?: 'No registrado' }}</span></div>
                                                <div class="col s12 m4"><strong>Derivado por:</strong> <span id="ticket-patient-referral">{{ $pacienteSeleccionado?->derivado_por ?: 'No registrado' }}</span></div>
                                                <div class="col s12 m6"><strong>Antecedentes:</strong> <span id="ticket-patient-antecedents">{{ $pacienteSeleccionado?->antecedentes ?: 'Sin antecedentes registrados' }}</span></div>
                                                <div class="col s12 m6"><strong>Alergias:</strong> <span id="ticket-patient-allergies">{{ $pacienteSeleccionado?->alergias ?: 'Sin alergias registradas' }}</span></div>
                                            </div>
                                        </div>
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
                                        <table id="ticket-details-table" class="ticket-detail-table highlight striped centered data-table-2" style="width:100%">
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

                                @if(!$editing)
                                <div class="row ticket-billing-section">
                                    <div class="col s12 l3 m3 ticket-document-block">
                                        <input type="hidden" id="tipodocumento_id" name="tipodocumento_id" value="{{ old('tipodocumento_id', $tipoDocumentoPredeterminado?->id) }}">
                                        <div class="ticket-document-options">
                                            @foreach($tiposDocumento as $tipoDocumento)
                                                <button type="button" data-document-id="{{ $tipoDocumento->id }}" class="btn tipodocumento {{ (string)old('tipodocumento_id', $tipoDocumentoPredeterminado?->id) === (string)$tipoDocumento->id ? 'ticket-document-selected' : '' }}" onclick="seleccionarDocumentoTicket(this)" aria-label="{{ $tipoDocumento->nombre }}">{{ Str::upper($tipoDocumento->abreviatura) }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    @php $personaTicket = $pacienteSeleccionado?->persona; @endphp
                                    <div class="input-field col s12 m6 l6 clinica-selection-field ticket-billing-person">
                                        <input type="text" id="ticket-persona-autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.personas') }}" data-id-target="#ticket-persona-id" placeholder="Buscar persona por nombre o documento" value="{{ $personaTicket ? trim(($personaTicket->personamaestro?->nrodoc ?? '').' - '.$personaTicket->apellidos.' '.$personaTicket->nombres) : '' }}" autocomplete="off">
                                        <input type="hidden" id="ticket-persona-id" name="persona_id" value="{{ old('persona_id', $personaTicket?->id) }}">
                                        <a href="{{ route('cliente.create', [$branch, 'VENTA']) }}?es_principal=true&amp;seleccionar_en_ticket=1" class="btn-floating teal btn-crear btn-cliente-ticket" data-target-input="ticket-persona-autocomplete" data-tooltip="Crear persona" aria-label="Crear persona" title="Crear persona"><i class="fa-solid fa-plus"></i></a>
                                        <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="ticket-persona-autocomplete" style="display:{{ $personaTicket ? 'inline-flex' : 'none' }}" aria-label="Quitar persona"><i class="fa-solid fa-xmark"></i></button>
                                        <label for="ticket-persona-autocomplete" class="active">Persona para comprobante</label>
                                    </div>
                                    <div class="input-field col s12 m3 l3">
                                        <select id="caja_id" name="caja_id" required>
                                            @foreach($cajas as $caja)<option value="{{ $caja->id }}" @selected((string)old('caja_id', $cajaSeleccionada?->id)===(string)$caja->id)>Caja {{ $caja->numero }}</option>@endforeach
                                        </select>
                                        <label for="caja_id">Caja</label>
                                    </div>
                                    <input type="hidden" id="modalidad-det_movcaja" value="reemplazar">
                                    <input type="hidden" id="detalles_movimientos_json" name="detalles_movimientos_json" value="{{ old('detalles_movimientos_json', '[]') }}">
                                    <input type="hidden" id="total" value="0.00">
                                    <div class="col s12"><div class="row ticket-payment-layout">
                                    <div class="col s12 l8 ticket-payment-toolbar">
                                        @php
                                            $iconosMediosPago = [1=>'fa-money-bill-wave',2=>'fa-credit-card',3=>'fa-comments-dollar',4=>'fa-piggy-bank'];
                                            $coloresMediosPago = [1=>'green',2=>'blue',3=>'pink',4=>'orange'];
                                        @endphp
                                            @foreach($medio_pagos as $medioPago)
                                            @if((int)$medioPago->id === 5 && $billeterasActivas->isNotEmpty())
                                                @foreach($billeterasActivas as $wallet)
                                                    @php $walletIsYape = Str::contains(Str::lower($wallet->descripcion), 'yape'); @endphp
                                                    <button type="button" data-payment-id="5" class="btn btn-floating {{ $walletIsYape ? 'purple darken-2' : 'green' }} white-text tooltipped btn-todo-det_movcaja" data-tooltip="{{ $wallet->descripcion }}" onclick="seleccionarMedioPagoTicket(this, () => actualizarTodoDet_MovCaja(5, @js($wallet->descripcion)))">
                                                        <img src="{{ asset($walletIsYape ? 'img/white-yape.png' : 'img/white-plin.png') }}" class="yape-icon" alt="{{ $wallet->descripcion }}">
                                                    </button>
                                                @endforeach
                                            @else
                                                <button type="button" data-payment-id="{{ $medioPago->id }}" class="btn btn-floating {{ $coloresMediosPago[$medioPago->id] ?? 'grey' }} white-text tooltipped btn-todo-det_movcaja" data-tooltip="{{ $medioPago->descripcion }}" onclick="seleccionarMedioPagoTicket(this, () => actualizarTodoDet_MovCaja({{ $medioPago->id }}))">
                                                    <i class="fa-solid {{ $iconosMediosPago[$medioPago->id] ?? 'fa-mobile-screen-button' }}"></i>
                                                </button>
                                            @endif
                                        @endforeach
                                        <button type="button" class="btn btn-floating grey darken-3 white-text tooltipped" id="btn-reemplazar" data-tooltip="Reemplazar el medio de pago" onclick="cambiarreemplazar()"><i class="fa-solid fa-right-left"></i></button>
                                        <button type="button" class="btn btn-floating bg-primary white-text tooltipped" id="boton-agregar" data-tooltip="Agregar medio de pago" onclick="cambiaragregar()" style="display:none"><i class="fa-solid fa-plus"></i></button>
                                    </div>
                                    <div class="col s12 l8 ticket-payment-table-column">
                                        <div class="table-wrapper"><div class="table-scroll">
                                        <table class="highlight striped centered data-table-2 ticket-payment-table" id="tabla-medios-pago" style="width:100%">
                                            <thead class="thead-custom"><tr style="color:white"><th>Tipo</th><th>Monto</th><th>Medio</th><th>Detalles</th><th>F. venc.</th><th>Notas</th><th><button type="button" class="btn btn-small green white ticket-add-payment" style="border-radius:50%;color:black;position:relative" onclick="cambiaragregar()" aria-label="Agregar medio de pago"><i class="material-icons" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%)">add</i></button></th></tr></thead>
                                            <tbody id="detalle-movcaja"></tbody>
                                        </table>
                                        </div></div>
                                    </div>
                                    <div class="col s12 l4 ticket-payment-total"><i class="fa-solid fa-money-bill-wave"></i><div><label>Total</label><strong id="ticket-total-payment">S/ 0.00</strong></div></div>
                                    </div></div>
                                </div>
                                @endif
                                @if($editing)
                                    <div class="card-panel blue-grey lighten-5">Comprobante asociado: {{ $ticket->venta?->movimiento?->tipodocumento?->nombre ?? 'Sin comprobante asociado' }} · La edición del ticket conserva su registro de venta y caja.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="ticket-page-actions">
                        <a href="{{ route('tickets.index') }}" class="btn-flat">Cancelar</a>
                        <button type="submit" class="btn waves-effect waves-light" @disabled($pacientes->isEmpty() || (!$editing && ($cajas->isEmpty() || $medio_pagos->isEmpty() || $tiposDocumento->isEmpty())))>
                            <i class="fa-solid fa-check left"></i>{{ $editing ? 'Actualizar ticket' : 'Registrar ticket y cobrar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div></div></div></div>
<div id="ticket-payment-edit-modal" class="modal bottom-sheet ticket-payment-edit-sheet">
    <div class="modal-content">
        <h4 class="center">Detalle de caja</h4>
        <div class="row">
            <div class="input-field col s12 m2">
                <select id="ticket-payment-edit-type" onchange="cambiarTipoPagoTicket()"><option value="Pagado">Pagado</option><option value="Deuda">Deuda</option></select>
                <label for="ticket-payment-edit-type">Tipo</label>
            </div>
            <div class="input-field col s12 m2">
                <input id="ticket-payment-edit-amount" type="number" min="0.01" step="0.01" inputmode="decimal">
                <label for="ticket-payment-edit-amount" class="active">Monto</label>
            </div>
            <div class="input-field col s12 m2 custom-dropdown" id="ticket-payment-edit-method-wrap">
                <select id="ticket-payment-edit-method" onchange="mostrarSelectsTicketPago(this)">
                    @foreach ($medio_pagos as $medio_pago)<option value="{{ $medio_pago->id }}" data-descripcion="{{ $medio_pago->descripcion }}">{{ $medio_pago->descripcion }}</option>@endforeach
                </select>
                <label for="ticket-payment-edit-method">Medio de pago</label>
            </div>
            <div class="input-field col s12 m2 custom-dropdown" id="ticket-payment-edit-pos-wrap" style="display:none">
                <select id="ticket-payment-edit-pos">@foreach ($pos as $item)<option value="{{ $item->id }}">{{ $item->descripcion }}</option>@endforeach</select>
                <label for="ticket-payment-edit-pos">P.O.S.</label>
            </div>
            <div class="input-field col s12 m2 custom-dropdown" id="ticket-payment-edit-card-wrap" style="display:none">
                <select id="ticket-payment-edit-card">@foreach ($tarjetas as $item)<option value="{{ $item->id }}">{{ $item->descripcion }} - {{ $item->tipo === 'C' ? 'Crédito' : 'Débito' }}</option>@endforeach</select>
                <label for="ticket-payment-edit-card">Tarjeta</label>
            </div>
            <div class="input-field col s12 m2 custom-dropdown" id="ticket-payment-edit-bank-wrap" style="display:none">
                <select id="ticket-payment-edit-bank">@foreach ($bancos as $item)<option value="{{ $item->id }}">{{ $item->descripcion }}</option>@endforeach</select>
                <label for="ticket-payment-edit-bank">Banco</label>
            </div>
            <div class="input-field col s12 m2 custom-dropdown" id="ticket-payment-edit-wallet-wrap" style="display:none">
                <select id="ticket-payment-edit-wallet">@foreach ($billeteras as $item)<option value="{{ $item->id }}">{{ $item->descripcion }}</option>@endforeach</select>
                <label for="ticket-payment-edit-wallet">Billetera</label>
            </div>
            <div class="input-field col s12 m2" id="ticket-payment-edit-number-wrap" style="display:none">
                <input id="ticket-payment-edit-number" type="text">
                <label for="ticket-payment-edit-number">Nro. operación</label>
            </div>
            <div class="input-field col s12 m2" id="ticket-payment-edit-due-wrap" style="display:none">
                <input id="ticket-payment-edit-due" type="date">
                <label for="ticket-payment-edit-due" class="active">Fecha de vencimiento</label>
            </div>
            <div class="input-field col s12 m4">
                <textarea id="ticket-payment-edit-notes" class="materialize-textarea"></textarea>
                <label for="ticket-payment-edit-notes">Notas</label>
            </div>
        </div>
    </div>
    <div class="modal-footer right-align">
        <button type="button" class="btn" onclick="guardarPagoTicketClinico()"><i class="material-icons left">save</i>Guardar</button>
        <button type="button" class="modal-close btn-flat">Cancelar</button>
    </div>
</div>
@endsection
