<input type="hidden" name="empresa_id" value="{{ $empresa_id }}">
<input type="hidden" name="sucursal_id" value="{{ $sucursal_id }}">
<input type="hidden" name="unidad_id" id="unidad_id" value="{{ old('unidad_id', $producto?->unidadbase_id) }}">
<input type="hidden" name="venta_unitaria" value="S">

<div class="modal-content">
    <div class="row without-tb" id="modal-form">
        <div class="col s12">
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

            </div>

            <div class="row">
                <div class="input-field col s12 m3">
                    <select name="categoria_id" id="categoria_id" required>
                        <option value="" disabled @selected(!old('categoria_id', $producto?->categoria_id))>Selecciona una categoría</option>
                        @foreach($categorias as $categoria)
                            <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto?->categoria_id) == $categoria->id)>{{ $categoria->descripcion }}</option>
                        @endforeach
                    </select>
                    <label for="categoria_id">Categoría</label>
                    @error('categoria_id')<small class="red-text">{{ $message }}</small>@enderror
                    @if($categorias->isEmpty())
                        <a class="btn-small waves-effect" href="{{ route('categoria.create') }}"><i class="fa-solid fa-plus left"></i>Agregar categoría</a>
                    @endif
                </div>
                <div class="input-field col s12 m2">
                    <select name="marca_id" id="marca_id">
                        <option value="">Sin laboratorio</option>
                        @foreach($marcas as $marca)
                            <option value="{{ $marca->id }}" @selected(old('marca_id', $producto?->marca_id) == $marca->id)>{{ $marca->descripcion }}</option>
                        @endforeach
                    </select>
                    <label for="marca_id">Laboratorio</label>
                    @if($marcas->isEmpty())
                        <a class="btn-small waves-effect" href="{{ route('marca.create') }}"><i class="fa-solid fa-plus left"></i>Agregar laboratorio</a>
                    @endif
                </div>
                <div class="input-field col s12 m2">
                    <select name="unidadbase_id" id="unidadbase_id" required>
                        <option value="" disabled @selected(!old('unidadbase_id', $producto?->unidadbase_id))>Selecciona unidad</option>
                        @foreach($unidades_base as $unidad)
                            <option value="{{ $unidad->id }}" @selected(old('unidadbase_id', $producto?->unidadbase_id) == $unidad->id)>{{ $unidad->descripcion }}</option>
                        @endforeach
                    </select>
                    <label for="unidadbase_id">Unidad de inventario</label>
                    @error('unidadbase_id')<small class="red-text">{{ $message }}</small>@enderror
                </div>

                <div class="input-field col s12 m3 clinica-selection-field">
                    @php
                        $proveedorSeleccionado = $proveedores->firstWhere('id', old('proveedor_id', $producto?->relProductosucursal?->proveedor_id));
                        $proveedorLabel = $proveedorSeleccionado
                            ? trim(($proveedorSeleccionado->personamaestro?->nrodoc ? $proveedorSeleccionado->personamaestro->nrodoc.' - ' : '').$proveedorSeleccionado->apellidos.' '.$proveedorSeleccionado->nombres)
                            : '';
                    @endphp
                    <input type="text" id="producto-proveedor-autocomplete" class="autocomplete clinica-autocomplete" data-autocomplete-url="{{ route('autocomplete.proveedores') }}" data-id-target="#producto-proveedor-id" placeholder="Buscar proveedor por nombre o RUC" value="{{ $proveedorLabel }}" autocomplete="off">
                    <input type="hidden" name="proveedor_id" id="producto-proveedor-id" value="{{ old('proveedor_id', $producto?->relProductosucursal?->proveedor_id) }}">
                    <a href="{{ route('persona.create', [$sucursal_id, 'CRUD', 'opcion' => 'documento', 'rol_id' => $rolProveedorId ? [$rolProveedorId] : [], 'seleccionar_en_proveedor' => 1, 'seleccionar_en_producto' => 1]) }}" class="btn-floating teal btn-crear btn-agregar-clinico" data-target-input="producto-proveedor-autocomplete" aria-label="Agregar proveedor" title="Agregar proveedor"><i class="fa-solid fa-plus"></i></a>
                    <button type="button" class="btn-floating red clinica-autocomplete-clear" data-target-input="producto-proveedor-autocomplete" style="display:{{ $proveedorSeleccionado ? 'inline-flex' : 'none' }}" aria-label="Quitar proveedor" title="Quitar proveedor"><i class="fa-solid fa-xmark"></i></button>
                    <label for="producto-proveedor-autocomplete" class="active">Proveedor</label>
                </div>
                <div class="input-field col s12 m2">
                    <select name="subalmacen_id" id="subalmacen_id">
                        <option value="">Almacén principal</option>
                        @foreach($subalmacenes as $subalmacen)
                            <option value="{{ $subalmacen->id }}" @selected(old('subalmacen_id', $producto?->relProductosucursal?->subalmacen_id) == $subalmacen->id)>{{ $subalmacen->nombre }}</option>
                        @endforeach
                    </select>
                    <label for="subalmacen_id">Almacén</label>
                </div>

            </div>

            <div class="row">
                <div class="input-field col s12 m3">
                    <input type="number" min="0" step="0.001" name="stockminimo" id="stockminimo" value="{{ old('stockminimo', $producto?->relProductosucursal?->stockminimo ?? 0) }}">
                    <label for="stockminimo" class="active">Stock mínimo</label>
                </div>
                <div class="input-field col s12 m3">
                    <input type="number" min="0" step="0.001" name="stockmaximo" id="stockmaximo" value="{{ old('stockmaximo', $producto?->relProductosucursal?->stockmaximo ?? 0) }}">
                    <label for="stockmaximo" class="active">Stock máximo</label>
                </div>
                <div class="col s12 m6">
                    <p class="left-align p-checkbox" style="margin-block-start:0 !important;">
                        <label><input class="filled-in" type="checkbox" name="kardex" value="S" @checked(old('kardex', $producto?->kardex ?? 'S') === 'S')><span>Controlar existencias en kárdex</span></label>
                    </p>
                </div>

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
                    <label for="moneda">Moneda</label>
                </div>
                <div class="input-field col s12 m3">
                    <select name="igv_id" id="igv_id">
                        <option value="0" @selected(old('igv_id', $producto?->relProductosucursal?->igv_id ?? 0) == 0)>Por defecto</option>
                        @foreach($igvs as $igv)
                            <option value="{{ $igv->id }}" @selected(old('igv_id', $producto?->relProductosucursal?->igv_id) == $igv->id)>{{ $igv->descripcion }}</option>
                        @endforeach
                    </select>
                    <label for="igv_id">Impuesto (IGV)</label>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="col s12 mt20 mt-2">
    <div class="modal-footer">
        <button type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-floppy-disk left"></i>Guardar</button>
        <a href="#!" class="modal-close waves-effect waves-green btn-flat">Cerrar</a>
    </div>
</div>
