<div class="modal-content">
    <div class="row without-tb" id="modal-form">
        <div class="col s12">
            <div class="row">
                <div class="input-field col s12 m6">
                    <input type="text" name="descripcion" id="descripcion" maxlength="255" required class="validate @error('descripcion') invalid @enderror"
                        value="{{ old('descripcion', $marca?->descripcion) }}">
                    <label for="descripcion" class="{{ old('descripcion', $marca?->descripcion) ? 'active' : '' }}">Descripción</label>
                    @error('descripcion')<small class="red-text">{{ $message }}</small>@enderror
                </div>
                <div class="input-field col s12 m6">
                    <input type="text" name="abreviatura" id="abreviatura" maxlength="255" required class="validate @error('abreviatura') invalid @enderror"
                        value="{{ old('abreviatura', $marca?->abreviatura) }}">
                    <label for="abreviatura" class="{{ old('abreviatura', $marca?->abreviatura) ? 'active' : '' }}">Abreviatura</label>
                    @error('abreviatura')<small class="red-text">{{ $message }}</small>@enderror
                </div>
            </div>
        </div>
    </div>
</div>

<div class="col s12 mt20 mt-2">
    <div class="modal-footer">
        <button type="submit" class="btn waves-effect waves-light">
            <i class="fa-solid fa-floppy-disk left"></i>Guardar
        </button>
        <a href="#!" class="modal-close waves-effect waves-green btn-flat">Cerrar</a>
    </div>
</div>
