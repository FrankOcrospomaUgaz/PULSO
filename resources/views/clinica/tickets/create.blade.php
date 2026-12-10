@php($oldDetails = old('detalles', []))
<div class="modal-content ticket-modal-content">
        <p class="grey-text text-darken-3 without-tb center card-title ticket-modal-title"><i class="fa-solid fa-plus left"></i>Tickets de atención | Nuevo</p>
        <div id="ticket-errors" class="card-panel red lighten-5 red-text text-darken-3" hidden></div>
        @if($errors->any())<div class="card-panel red lighten-5 red-text text-darken-3">{{ $errors->first() }}</div>@endif
        @if($pacientes->isEmpty())<div class="card-panel amber lighten-5">Primero registra un paciente clínico para crear su ticket. <a href="{{ route('pacientes.create') }}" class="btn-cargar-crud" data-icono="fa-solid fa-user-injured" data-titulo="Nuevo paciente">Registrar paciente</a></div>@endif
        <form method="POST" action="{{ route('tickets.store') }}" id="ticket-form" data-services="{{ json_encode($serviceOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-professionals="{{ json_encode($professionalOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-old-details="{{ json_encode($oldDetails, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">
            @csrf
            <section class="ticket-form-section"><h5>Datos de admisión</h5><div class="row ticket-fields-grid">
                <div class="input-field col s12 m6 l4 ticket-field"><input id="ticket-fecha" type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required><label for="ticket-fecha" class="active">Fecha</label></div>
                <div class="input-field col s12 m6 l4 ticket-field"><input id="ticket-fecha-atencion" type="date" name="fecha_atencion" value="{{ old('fecha_atencion', now()->toDateString()) }}" required><label for="ticket-fecha-atencion" class="active">Fecha de atención</label></div>
                <div class="input-field col s12 m6 l4 ticket-field"><select id="ticket-paciente" name="paciente_id" required><option value="" disabled @selected(!old('paciente_id'))>Selecciona un paciente</option>@foreach($pacientes as $p)<option value="{{ $p->id }}" @selected(old('paciente_id')==$p->id)>{{ $p->apellidos }} {{ $p->nombres }}{{ $p->numero_documento ? ' · '.$p->numero_documento : '' }}</option>@endforeach</select><label for="ticket-paciente" class="active">Paciente</label></div>
                <div class="input-field col s12 m6 l4 ticket-field"><select id="ticket-tipo" name="tipo_paciente" required><option value="Particular" @selected(old('tipo_paciente','Particular')==='Particular')>Particular</option><option value="Convenio" @selected(old('tipo_paciente')==='Convenio')>Convenio</option></select><label for="ticket-tipo" class="active">Tipo de paciente</label></div>
                <div class="input-field col s12 m6 l4 ticket-field"><select id="ticket-condicion" name="condicion" required><option value="Consulta externa" @selected(old('condicion','Consulta externa')==='Consulta externa')>Consulta externa</option><option value="Urgencia" @selected(old('condicion')==='Urgencia')>Urgencia</option><option value="Atencion Covid" @selected(old('condicion')==='Atencion Covid')>Atención COVID</option><option value="Salud Ocupacional" @selected(old('condicion')==='Salud Ocupacional')>Salud ocupacional</option></select><label for="ticket-condicion" class="active">Condición</label></div>
                <div class="input-field col s12 m6 l4 ticket-field"><input id="ticket-plan" name="plan" maxlength="255" value="{{ old('plan') }}" placeholder="Opcional"><label for="ticket-plan" class="active">Plan o convenio</label></div>
            </div></section>

            <section class="ticket-form-section ticket-details-section"><div class="ticket-section-heading"><div><h5>Detalle de atención</h5><p>Agrega servicios, profesional y distribución del importe.</p></div><button type="button" class="btn waves-effect waves-light" id="ticket-add-detail"><i class="fa-solid fa-plus left"></i>Agregar detalle</button></div>
                <label class="ticket-split-toggle"><input type="checkbox" name="editar_reparticion" value="1" id="ticket-split" @checked(old('editar_reparticion'))><span>Editar repartición entre hospital y profesional</span></label>
                <div class="ticket-detail-table-wrap"><table class="ticket-detail-table"><thead><tr><th>Servicio</th><th>Profesional</th><th>Descripción</th><th>Cant.</th><th>Precio (S/)</th><th>Desc.</th><th>Valor desc.</th><th class="ticket-split-column">Hospital</th><th class="ticket-split-column">Profesional</th><th>Subtotal</th><th></th></tr></thead><tbody id="ticket-details"></tbody></table></div>
                <div class="ticket-total-bar"><span>Total del ticket</span><strong id="ticket-total">S/ 0.00</strong></div>
            </section>
        </form>
        </div>
<div class="modal-footer ticket-form-actions"><button type="button" class="btn-flat modal-close">Cancelar</button><button type="submit" form="ticket-form" class="btn waves-effect waves-light" @disabled($pacientes->isEmpty())><i class="fa-solid fa-check left"></i>Registrar ticket</button></div>
</div>
