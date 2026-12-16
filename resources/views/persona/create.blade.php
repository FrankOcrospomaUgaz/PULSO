<div class="main-body">
    <div class="row">
        <div class="col s12">
            <div class="card-content">
                <p class="grey-text text-darken-3 without-tb center card-title" id="modal-title">
                    <i class="fa-solid fa-plus left"></i>Personas | Nuevo
                </p>
            </div>
            <div class="card-body bg-white">
                <form id="form" enctype="multipart/form-data">
                    @csrf
                    @if(!empty($seleccionarEnProveedor))
                        <input type="hidden" name="seleccionar_en_proveedor" value="1">
                    @endif
                    @if(!empty($seleccionarEnProducto))
                        <input type="hidden" name="seleccionar_en_producto" value="1">
                    @endif
                    <input type="hidden" id="form-action-url" value="{{ route('persona.store') }}">
                    @include('persona.form')
                </form>
            </div>
        </div>
    </div>

</div>
