<div class="main-body clinica-crud-page clinica-persona-form">
    <div class="row" style="margin-top:0">
        <div class="col s12">
            <div class="card-content">
                <p class="grey-text text-darken-3 without-tb center card-title clinica-form-title" id="modal-title"><i class="fa-solid {{ !empty($editing) ? 'fa-pen-to-square' : 'fa-plus' }} left"></i>Pacientes | {{ !empty($editing) ? 'Editar' : 'Nuevo' }}</p>
            </div>
            <div class="card-body bg-white">
                <form id="form" method="POST" enctype="multipart/form-data" class="clinica-form">
                    @csrf
                    <input type="hidden" id="form-action-url" value="{{ !empty($editing) ? route('persona.update', $persona->id) : route('persona.store') }}">
                    <input type="hidden" name="registro_clinico" value="1">
                    @if(!empty($seleccionarEnCita))<input type="hidden" name="seleccionar_en_cita" value="1">@endif
                    @if(!empty($seleccionarEnTicket))<input type="hidden" name="seleccionar_en_ticket" value="1">@endif
                    @if (!empty($editing)) @method('PUT') @endif
                    <div class="row without-tb" id="modal-form">
                    @include('persona.form')
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
