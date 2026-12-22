<div class="main-body">
    <div class="row">
        <div class="col s12">
            <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title" id="modal-title"><i class="fa-solid fa-calendar-plus left"></i>Agenda clínica | Nueva cita</p></div>
            <div class="card-body bg-white">
                @include('clinica.partials.reserva-form', ['redirectUrl' => $redirectUrl, 'origen' => $origen])
                <div class="modal-footer">
                    <button type="submit" form="cita-reserva-form" class="btn waves-effect waves-light"><i class="fa-solid fa-check left"></i>Confirmar reserva</button>
                    <a href="#!" class="modal-close btn-flat">Cerrar</a>
                </div>
            </div>
        </div>
    </div>
</div>
