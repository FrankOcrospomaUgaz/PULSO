@php
    $acciones = match ($cita->estado) {
        'RESERVADA' => [
            ['estado' => 'CONFIRMADA', 'etiqueta' => 'Confirmar cita', 'color' => 'light-blue darken-1', 'icono' => 'fa-check'],
            ['estado' => 'POSTERGADA', 'etiqueta' => 'Postergar cita', 'color' => 'amber darken-2', 'icono' => 'fa-calendar-plus'],
            ['estado' => 'NO_ASISTIO', 'etiqueta' => 'Marcar que no asistió', 'color' => 'blue-grey darken-1', 'icono' => 'fa-user-xmark'],
            ['estado' => 'CANCELADA', 'etiqueta' => 'Anular cita', 'color' => 'red', 'icono' => 'fa-ban'],
        ],
        'CONFIRMADA' => [
            ['estado' => 'POSTERGADA', 'etiqueta' => 'Postergar cita', 'color' => 'amber darken-2', 'icono' => 'fa-calendar-plus'],
            ['estado' => 'NO_ASISTIO', 'etiqueta' => 'Marcar que no asistió', 'color' => 'blue-grey darken-1', 'icono' => 'fa-user-xmark'],
            ['estado' => 'CANCELADA', 'etiqueta' => 'Anular cita', 'color' => 'red', 'icono' => 'fa-ban'],
        ],
        'POSTERGADA' => [
            ['estado' => 'CONFIRMADA', 'etiqueta' => 'Confirmar cita', 'color' => 'light-blue darken-1', 'icono' => 'fa-check'],
            ['estado' => 'POSTERGADA', 'etiqueta' => 'Cambiar fecha', 'color' => 'amber darken-2', 'icono' => 'fa-calendar-plus'],
            ['estado' => 'CANCELADA', 'etiqueta' => 'Anular cita', 'color' => 'red', 'icono' => 'fa-ban'],
        ],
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
                        <a href="{{ route('pacientes-clinicos.historia', $cita->paciente_id) }}" class="btn-flat waves-effect btn-cargar-crud" data-titulo="Historia clínica | {{ $cita->paciente->nombres }} {{ $cita->paciente->apellidos }}"><i class="fa-solid fa-file-medical left"></i>Ver historia clínica</a>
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

                <div class="modal-footer clinica-cita-modal-actions" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap">
                        @if($cita->estado === 'CONFIRMADA')
                            <a href="{{ route('tickets.create', ['cita_id' => $cita->id]) }}" class="btn light-blue darken-1 waves-effect waves-light btn-cargar-crud" data-titulo="Registrar atención y cobrar" data-tooltip="Atender y cobrar"><i class="fa-solid fa-check left"></i>Atender y cobrar</a>
                        @endif
                        @foreach($acciones as $accion)
                            <button type="button" class="btn {{ $accion['color'] }} waves-effect waves-light cita-estado-swal" data-url="{{ route('citas.estado', $cita->id) }}" data-redirect-url="{{ route('calendario-citas.index') }}" data-estado-actual="{{ $cita->estado }}" data-estado-destino="{{ $accion['estado'] }}" data-etiqueta="{{ $accion['etiqueta'] }}"><i class="fa-solid {{ $accion['icono'] }} left"></i>{{ $accion['etiqueta'] }}</button>
                        @endforeach
                        @if($cita->estado === 'ATENDIDA' && $cita->ticket?->venta)
                            <a href="{{ route('movventa.edit', $cita->ticket->venta->id) }}" class="btn light-blue darken-1 waves-effect waves-light btn-cargar-crud" data-titulo="Movimientos de Caja | Venta" data-icono="fa-solid fa-EDIT left"><i class="fa-solid fa-file-invoice-dollar left"></i>Ver venta</a>
                        @endif
                        <a href="#!" class="btn-flat modal-close">Cerrar</a>
                </div>
            </div>
        </div>
    </div>
</div>
