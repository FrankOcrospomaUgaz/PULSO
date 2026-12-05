<div class="producto-form">
    <input type="hidden" name="empresa_id" value="{{ $empresa_id }}">
    <input type="hidden" name="sucursal_id" value="{{ $sucursal_id }}">
    <input type="hidden" name="unidad_id" id="unidad_id" value="{{ old('unidad_id', $producto?->unidadbase_id) }}">

    <section class="producto-form-section">
        <div class="producto-form-heading">
            <span class="producto-form-icon"><i class="fa-solid fa-capsules"></i></span>
            <div><h5>Información del producto</h5><p>Datos básicos para identificar el medicamento o producto.</p></div>
        </div>
        <div class="row">
            <div class="input-field col s12 m3">
                <input type="text" name="codigo" id="codigo" maxlength="50" value="{{ old('codigo', $producto?->codigo ?? $ultimo_codigo ?? '') }}" required>
                <label for="codigo" class="active">Código</label>
                @error('codigo')<small class="red-text">{{ $message }}</small>@enderror
            </div>
            <div class="input-field col s12 m9">
                <input type="text" name="descripcion" id="descripcion" maxlength="255" value="{{ old('descripcion', $producto?->descripcion) }}" required>
                <label for="descripcion" class="active">Nombre del medicamento o producto</label>
                @error('descripcion')<small class="red-text">{{ $message }}</small>@enderror
            </div>
            <div class="input-field col s12 m6">
                <select name="categoria_id" id="categoria_id" required>
                    <option value="" disabled @selected(!old('categoria_id', $producto?->categoria_id))>Selecciona una categoría</option>
                    @foreach($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto?->categoria_id) == $categoria->id)>{{ $categoria->descripcion }}</option>
                    @endforeach
                </select>
                <label for="categoria_id" class="active">Categoría</label>
                @error('categoria_id')<small class="red-text">{{ $message }}</small>@enderror
            </div>
            <div class="input-field col s12 m3">
                <select name="marca_id" id="marca_id">
                    <option value="">Sin marca</option>
                    @foreach($marcas as $marca)
                        <option value="{{ $marca->id }}" @selected(old('marca_id', $producto?->marca_id) == $marca->id)>{{ $marca->nombre }}</option>
                    @endforeach
                </select>
                <label for="marca_id" class="active">Marca</label>
            </div>
            <div class="input-field col s12 m3">
                <select name="unidadbase_id" id="unidadbase_id" required>
                    <option value="" disabled @selected(!old('unidadbase_id', $producto?->unidadbase_id))>Selecciona unidad</option>
                    @foreach($unidades_base as $unidad)
                        <option value="{{ $unidad->id }}" @selected(old('unidadbase_id', $producto?->unidadbase_id) == $unidad->id)>{{ $unidad->descripcion }}</option>
                    @endforeach
                </select>
                <label for="unidadbase_id" class="active">Unidad de inventario</label>
                @error('unidadbase_id')<small class="red-text">{{ $message }}</small>@enderror
            </div>
        </div>
    </section>

    <section class="producto-form-section">
        <div class="producto-form-heading">
            <span class="producto-form-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
            <div><h5>Inventario y abastecimiento</h5><p>Configura el stock de referencia y dónde se almacena.</p></div>
        </div>
        <div class="row">
            <div class="input-field col s12 m4">
                <select name="proveedor_id" id="proveedor_id">
                    <option value="">Sin proveedor asignado</option>
                    @foreach($proveedores as $proveedor)
                        <option value="{{ $proveedor->id }}" @selected(old('proveedor_id', $producto?->relProductosucursal?->proveedor_id) == $proveedor->id)>{{ $proveedor->nombre }}</option>
                    @endforeach
                </select>
                <label for="proveedor_id" class="active">Proveedor</label>
            </div>
            <div class="input-field col s12 m4">
                <select name="ubicacion_id" id="ubicacion_id">
                    <option value="">Sin ubicación asignada</option>
                    @foreach($ubicaciones as $ubicacion)
                        <option value="{{ $ubicacion->id }}" @selected(old('ubicacion_id', $producto?->relProductosucursal?->ubicacion_id) == $ubicacion->id)>{{ $ubicacion->nombre }}</option>
                    @endforeach
                </select>
                <label for="ubicacion_id" class="active">Ubicación</label>
            </div>
            <div class="input-field col s12 m4">
                <select name="subalmacen_id" id="subalmacen_id">
                    <option value="">Almacén principal</option>
                    @foreach($subalmacenes as $subalmacen)
                        <option value="{{ $subalmacen->id }}" @selected(old('subalmacen_id', $producto?->relProductosucursal?->subalmacen_id) == $subalmacen->id)>{{ $subalmacen->nombre }}</option>
                    @endforeach
                </select>
                <label for="subalmacen_id" class="active">Almacén</label>
            </div>
            <div class="input-field col s12 m3">
                <input type="number" min="0" step="0.001" name="stockminimo" id="stockminimo" value="{{ old('stockminimo', $producto?->relProductosucursal?->stockminimo ?? 0) }}">
                <label for="stockminimo" class="active">Stock mínimo</label>
            </div>
            <div class="input-field col s12 m3">
                <input type="number" min="0" step="0.001" name="stockmaximo" id="stockmaximo" value="{{ old('stockmaximo', $producto?->relProductosucursal?->stockmaximo ?? 0) }}">
                <label for="stockmaximo" class="active">Stock máximo</label>
            </div>
            <div class="col s12 m6 producto-kardex-field">
                <label><input type="checkbox" name="kardex" value="S" @checked(old('kardex', $producto?->kardex ?? 'S') === 'S')><span>Controlar existencias en kárdex</span></label>
            </div>
        </div>
    </section>

    <section class="producto-form-section">
        <div class="producto-form-heading">
            <span class="producto-form-icon"><i class="fa-solid fa-tags"></i></span>
            <div><h5>Precios e impuestos</h5><p>Precios de compra y venta para esta sucursal.</p></div>
        </div>
        <div class="row">
            <div class="input-field col s12 m3">
                <input type="number" min="0" step="0.01" name="preciocompra" id="preciocompra" value="{{ old('preciocompra', $producto?->relListaUnidadSucursal?->preciocompra ?? 0) }}">
                <label for="preciocompra" class="active">Precio de compra</label>
            </div>
            <div class="input-field col s12 m3">
                <input type="number" min="0" step="0.01" name="precioventa" id="precioventa" value="{{ old('precioventa', $producto?->relListaUnidadSucursal?->precioventa ?? 0) }}">
                <label for="precioventa" class="active">Precio de venta</label>
            </div>
            <div class="input-field col s12 m3">
                <select name="moneda" id="moneda">
                    <option value="PEN" @selected(old('moneda', $producto?->relListaUnidadSucursal?->moneda ?? 'PEN') === 'PEN')>Soles (S/)</option>
                    <option value="USD" @selected(old('moneda', $producto?->relListaUnidadSucursal?->moneda ?? 'PEN') === 'USD')>Dólares ($)</option>
                </select>
                <label for="moneda" class="active">Moneda</label>
            </div>
            <div class="input-field col s12 m3">
                <select name="igv_id" id="igv_id">
                    <option value="0" @selected(old('igv_id', $producto?->relProductosucursal?->igv_id ?? 0) == 0)>Por defecto</option>
                    @foreach($igvs as $igv)
                        <option value="{{ $igv->id }}" @selected(old('igv_id', $producto?->relProductosucursal?->igv_id) == $igv->id)>{{ $igv->descripcion }}</option>
                    @endforeach
                </select>
                <label for="igv_id" class="active">Impuesto (IGV)</label>
            </div>
            <div class="col s12 producto-kardex-field">
                <label><input type="checkbox" name="venta_unitaria" value="S" @checked(old('venta_unitaria', $producto?->relProductosucursal?->venta_unitaria ?? 'N') === 'S')><span>Permitir venta por unidad</span></label>
            </div>
        </div>
    </section>

    <div class="producto-form-footer">
        <button type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-floppy-disk left"></i>Guardar producto</button>
        <a href="#!" class="modal-close waves-effect waves-green btn-flat">Cancelar</a>
    </div>
</div>
