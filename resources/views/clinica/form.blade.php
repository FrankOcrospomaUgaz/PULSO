@php($editing = (bool) $row)
@php($formTitle = $type === 'servicios-clinicos' ? 'Servicios de atención' : $title)
<div class="main-body {{ $type === 'servicios-clinicos' ? '' : 'clinica-crud-page' }}">
        <div class="row" @if($type !== 'servicios-clinicos') style="margin-top:0" @endif>
            <div class="col s12">
                <div class="card-content"><p class="grey-text text-darken-3 without-tb center card-title clinica-form-title" id="modal-title"><i class="fa-solid {{ $editing ? 'fa-pen-to-square' : 'fa-plus' }} left"></i>{{ $formTitle }} | {{ $editing ? 'Editar' : 'Nuevo' }}</p></div>
                <div class="card-body bg-white">

                        @if($errors->any())
                            <div class="card-panel red lighten-5 red-text text-darken-3">Revisa los campos indicados antes de guardar.</div>
                        @endif

                        <form id="form" method="POST" class="{{ $type === 'servicios-clinicos' ? '' : 'clinica-form' }}">
                            <input type="hidden" id="form-action-url" value="{{ $editing ? route($type.'.update',$row->id) : route($type.'.store') }}">
                            @if(!empty($seleccionarEnCita))<input type="hidden" name="seleccionar_en_cita" value="1">@endif
                            @csrf @if($editing) @method('PUT') @endif

                            <div class="modal-content">
                            <div class="row without-tb" id="modal-form">
                            <div class="col s12">
                            @if($type==='servicios-clinicos')
                                <div class="row">
                                    <div class="input-field col s12">
                                        <input id="nombre" name="nombre" required maxlength="150" value="{{ old('nombre',$row->nombre??'') }}">
                                        <label for="nombre" class="{{ old('nombre',$row->nombre??'') ? 'active' : '' }}">Nombre del servicio</label>
                                        @error('nombre')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="input-field col s12 m4">
                                        <select id="especialidad" name="especialidad" required><option value="" disabled @selected(!old('especialidad',$row->especialidad??''))>Selecciona una especialidad</option>@foreach($especialidades ?? [] as $especialidad)<option value="{{ $especialidad }}" @selected(old('especialidad',$row->especialidad??'') === $especialidad)>{{ $especialidad }}</option>@endforeach</select>
                                        <label for="especialidad">Especialidad asociada</label>
                                        @if(empty($especialidades))<small class="grey-text">Registra primero un profesional con especialidad.</small>@endif
                                        @error('especialidad')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="input-field col s12 m4">
                                        <input id="duracion_minutos" type="number" min="5" max="480" name="duracion_minutos" required value="{{ old('duracion_minutos',$row->duracion_minutos??30) }}">
                                        <label for="duracion_minutos" class="active">Duración (minutos)</label>
                                        @error('duracion_minutos')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="input-field col s12 m4">
                                        <input id="precio" type="number" min="0" step="0.01" name="precio" required value="{{ old('precio',$row->precio??'0.00') }}">
                                        <label for="precio" class="active">Precio (S/)</label>
                                        @error('precio')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="input-field col s12 m6">
                                        <input id="participacion_hospital" type="number" min="0" step="0.01" name="participacion_hospital" required value="{{ old('participacion_hospital',$row->participacion_hospital??'0.00') }}">
                                        <label for="participacion_hospital" class="active">Precio para Hospital (S/)</label>
                                        @error('participacion_hospital')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="input-field col s12 m6">
                                        <input id="participacion_profesional" type="number" min="0" step="0.01" name="participacion_profesional" required value="{{ old('participacion_profesional',$row->participacion_profesional??'0.00') }}">
                                        <label for="participacion_profesional" class="active">Precio para Profesional (S/)</label>
                                        @error('participacion_profesional')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="col s12"><small class="grey-text">La suma de ambos importes debe ser igual al precio del servicio.</small></div>
                                </div>
                                <div class="row">
                                    <div class="input-field col s12">
                                        <textarea id="descripcion" name="descripcion" class="materialize-textarea">{{ old('descripcion',$row->descripcion??'') }}</textarea>
                                        <label for="descripcion" class="{{ old('descripcion',$row->descripcion??'') ? 'active' : '' }}">Descripción</label>
                                        @error('descripcion')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col s12">
                                        <p class="left-align p-checkbox" style="margin-block-start:0 !important;">
                                            <label><input class="filled-in" type="checkbox" name="activo" value="1" @checked(old('activo',$row->activo??true))><span>Servicio activo</span></label>
                                        </p>
                                    </div>
                                </div>
                            @elseif($type==='profesionales')
                                <div class="row">
                                    <div class="input-field col s12 m3"><select id="tipo_documento" name="tipo_documento">@foreach(['DNI'=>'DNI','CE'=>'Carné de extranjería','PASAPORTE'=>'Pasaporte'] as $value=>$label)<option value="{{ $value }}" @selected(old('tipo_documento',$row->tipo_documento??'DNI')===$value)>{{ $label }}</option>@endforeach</select><label for="tipo_documento">Tipo de documento</label></div>
                                    <div class="input-field col s10 m3"><input id="numero_documento" name="numero_documento" maxlength="30" value="{{ old('numero_documento',$row->numero_documento??'') }}"><label for="numero_documento" class="{{ old('numero_documento',$row->numero_documento??'') ? 'active' : '' }}">Número de documento</label>@error('numero_documento')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="col s2 m1 clinica-document-search-wrap"><button type="button" class="btn-floating waves-effect waves-light clinica-document-search" data-tooltip="Buscar datos por DNI" aria-label="Buscar datos por DNI"><i class="fa-solid fa-magnifying-glass"></i></button></div>
                                    <div class="input-field col s12 m5"><input id="registro_profesional" name="registro_profesional" maxlength="40" value="{{ old('registro_profesional',$row->registro_profesional??'') }}"><label for="registro_profesional" class="{{ old('registro_profesional',$row->registro_profesional??'') ? 'active' : '' }}">CMP / colegiatura (opcional)</label>@error('registro_profesional')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="rne" name="rne" maxlength="60" value="{{ old('rne',$row->rne??'') }}"><label for="rne" class="{{ old('rne',$row->rne??'') ? 'active' : '' }}">RNE (opcional)</label>@error('rne')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="nombres" name="nombres" required maxlength="120" value="{{ old('nombres',$row->nombres??'') }}"><label for="nombres" class="{{ old('nombres',$row->nombres??'') ? 'active' : '' }}">Nombres</label>@error('nombres')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="apellidos" name="apellidos" required maxlength="120" value="{{ old('apellidos',$row->apellidos??'') }}"><label for="apellidos" class="{{ old('apellidos',$row->apellidos??'') ? 'active' : '' }}">Apellidos</label>@error('apellidos')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6">
                                        <select id="especialidad" name="especialidad">
                                            <option value="" @selected(!old('especialidad',$row->especialidad??''))>Sin especialidad</option>
                                            @foreach($especialidades ?? [] as $especialidad)
                                                <option value="{{ $especialidad }}" @selected(old('especialidad',$row->especialidad??'') === $especialidad)>{{ $especialidad }}</option>
                                            @endforeach
                                        </select>
                                        <label for="especialidad">Especialidad (opcional)</label>
                                        @error('especialidad')<small class="red-text">{{ $message }}</small>@enderror
                                    </div>
                                    <div class="input-field col s12 m3"><input id="telefono" name="telefono" maxlength="40" value="{{ old('telefono',$row->telefono??'') }}"><label for="telefono" class="{{ old('telefono',$row->telefono??'') ? 'active' : '' }}">Teléfono</label>@error('telefono')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m3"><input id="email" type="email" name="email" maxlength="150" value="{{ old('email',$row->email??'') }}"><label for="email" class="{{ old('email',$row->email??'') ? 'active' : '' }}">Correo</label>@error('email')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="col s12" style="padding-top:8px"><label><input type="checkbox" name="activo" value="1" @checked(old('activo',$row->activo??true))><span>Profesional activo</span></label></div>
                                </div>
                            @else
                                <div class="row">
                                    <div class="input-field col s12 m3"><select id="tipo_documento" name="tipo_documento">@foreach(['DNI'=>'DNI','CE'=>'Carné de extranjería','PASAPORTE'=>'Pasaporte','SIN_DOCUMENTO'=>'Sin documento'] as $value=>$label)<option value="{{ $value }}" @selected(old('tipo_documento',$row->tipo_documento??'DNI')===$value)>{{ $label }}</option>@endforeach</select><label for="tipo_documento" class="active">Tipo de documento</label></div>
                                    <div class="input-field col s12 m3"><input id="numero_documento" name="numero_documento" maxlength="30" value="{{ old('numero_documento',$row->numero_documento??'') }}"><label for="numero_documento" class="active">N.º de documento</label>@error('numero_documento')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m3"><input id="fecha_nacimiento" type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento',isset($row->fecha_nacimiento) ? $row->fecha_nacimiento->format('Y-m-d') : '') }}"><label for="fecha_nacimiento" class="active">Fecha de nacimiento</label>@error('fecha_nacimiento')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m3"><select id="sexo" name="sexo">@foreach([''=>'No especificado','F'=>'Femenino','M'=>'Masculino','OTRO'=>'Otro'] as $value=>$label)<option value="{{ $value }}" @selected(old('sexo',$row->sexo??'')===$value)>{{ $label }}</option>@endforeach</select><label for="sexo" class="active">Sexo</label>@error('sexo')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="nombres" name="nombres" required maxlength="120" value="{{ old('nombres',$row->nombres??'') }}"><label for="nombres" class="{{ old('nombres',$row->nombres??'') ? 'active' : '' }}">Nombres</label>@error('nombres')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="apellidos" name="apellidos" required maxlength="120" value="{{ old('apellidos',$row->apellidos??'') }}"><label for="apellidos" class="{{ old('apellidos',$row->apellidos??'') ? 'active' : '' }}">Apellidos</label>@error('apellidos')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m4"><input id="telefono" name="telefono" maxlength="40" value="{{ old('telefono',$row->telefono??'') }}"><label for="telefono" class="{{ old('telefono',$row->telefono??'') ? 'active' : '' }}">Teléfono</label>@error('telefono')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m4"><input id="email" type="email" name="email" maxlength="150" value="{{ old('email',$row->email??'') }}"><label for="email" class="{{ old('email',$row->email??'') ? 'active' : '' }}">Correo</label>@error('email')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m4"><input id="direccion" name="direccion" maxlength="255" value="{{ old('direccion',$row->direccion??'') }}"><label for="direccion" class="{{ old('direccion',$row->direccion??'') ? 'active' : '' }}">Dirección</label>@error('direccion')<small class="red-text">{{ $message }}</small>@enderror</div>
                                </div>
                                <div class="divider"></div>
                                <div class="row" style="padding-top:14px">
                                    <div class="col s12"><span class="card-title">Datos del padre, madre o tutor</span></div>
                                    <div class="input-field col s12 m6"><input id="tutor_nombres" name="tutor_nombres" maxlength="180" value="{{ old('tutor_nombres',$row->tutor_nombres??'') }}"><label for="tutor_nombres" class="{{ old('tutor_nombres',$row->tutor_nombres??'') ? 'active' : '' }}">Nombre completo</label>@error('tutor_nombres')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="tutor_documento" name="tutor_documento" maxlength="30" value="{{ old('tutor_documento',$row->tutor_documento??'') }}"><label for="tutor_documento" class="{{ old('tutor_documento',$row->tutor_documento??'') ? 'active' : '' }}">Documento</label>@error('tutor_documento')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="tutor_telefono" name="tutor_telefono" maxlength="40" value="{{ old('tutor_telefono',$row->tutor_telefono??'') }}"><label for="tutor_telefono" class="{{ old('tutor_telefono',$row->tutor_telefono??'') ? 'active' : '' }}">Teléfono</label>@error('tutor_telefono')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="tutor_email" type="email" name="tutor_email" maxlength="150" value="{{ old('tutor_email',$row->tutor_email??'') }}"><label for="tutor_email" class="{{ old('tutor_email',$row->tutor_email??'') ? 'active' : '' }}">Correo</label>@error('tutor_email')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="col s12"><input type="hidden" name="acepta_notificaciones" value="0"><label><input type="checkbox" name="acepta_notificaciones" value="1" @checked(old('acepta_notificaciones',$row->acepta_notificaciones??false))><span>Autoriza recibir recordatorios de citas y saludos de cumple-mes</span></label>@error('acepta_notificaciones')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12" style="margin-top:24px"><textarea id="observaciones" name="observaciones" class="materialize-textarea">{{ old('observaciones',$row->observaciones??'') }}</textarea><label for="observaciones" class="{{ old('observaciones',$row->observaciones??'') ? 'active' : '' }}">Observaciones</label>@error('observaciones')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="codigo_historia" name="codigo_historia" maxlength="20" value="{{ old('codigo_historia',$row->codigo_historia??'') }}" placeholder="Se genera automáticamente si se deja vacío"><label for="codigo_historia" class="{{ old('codigo_historia',$row->codigo_historia??'') ? 'active' : '' }}">N.º de historia clínica</label><span class="helper-text">Puedes conservar el número automático o escribir uno propio.</span>@error('codigo_historia')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="ocupacion" name="ocupacion" maxlength="150" value="{{ old('ocupacion',$row->ocupacion??'') }}"><label for="ocupacion" class="{{ old('ocupacion',$row->ocupacion??'') ? 'active' : '' }}">Ocupación</label>@error('ocupacion')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><select id="estado_civil" name="estado_civil"><option value="">No especificado</option>@foreach(['SOLTERO(A)','CASADO(A)','CONVIVIENTE','DIVORCIADO(A)','VIUDO(A)'] as $estadoCivil)<option value="{{ $estadoCivil }}" @selected(old('estado_civil',$row->estado_civil??'')===$estadoCivil)>{{ $estadoCivil }}</option>@endforeach</select><label for="estado_civil">Estado civil</label>@error('estado_civil')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><input id="telefono_secundario" name="telefono_secundario" maxlength="40" value="{{ old('telefono_secundario',$row->telefono_secundario??'') }}"><label for="telefono_secundario" class="{{ old('telefono_secundario',$row->telefono_secundario??'') ? 'active' : '' }}">Teléfono alternativo</label></div>
                                    <div class="input-field col s12 m6"><input id="familiar_responsable" name="familiar_responsable" maxlength="180" value="{{ old('familiar_responsable',$row->familiar_responsable??'') }}"><label for="familiar_responsable" class="{{ old('familiar_responsable',$row->familiar_responsable??'') ? 'active' : '' }}">Familiar responsable</label></div>
                                    <div class="input-field col s12 m6"><input id="derivado_por" name="derivado_por" maxlength="180" value="{{ old('derivado_por',$row->derivado_por??'') }}"><label for="derivado_por" class="{{ old('derivado_por',$row->derivado_por??'') ? 'active' : '' }}">Derivado por</label></div>
                                    <div class="input-field col s12 m6"><textarea id="antecedentes" name="antecedentes" maxlength="10000" class="materialize-textarea">{{ old('antecedentes',$row->antecedentes??'') }}</textarea><label for="antecedentes" class="{{ old('antecedentes',$row->antecedentes??'') ? 'active' : '' }}">Antecedentes médicos</label>@error('antecedentes')<small class="red-text">{{ $message }}</small>@enderror</div>
                                    <div class="input-field col s12 m6"><textarea id="alergias" name="alergias" maxlength="5000" class="materialize-textarea">{{ old('alergias',$row->alergias??'') }}</textarea><label for="alergias" class="{{ old('alergias',$row->alergias??'') ? 'active' : '' }}">Alergias conocidas</label>@error('alergias')<small class="red-text">{{ $message }}</small>@enderror</div>
                                </div>
                            @endif
                            </div>
                            </div>
                            </div>

                            <div class="col s12 mt20 mt-2"><div class="modal-footer">
                                <button type="submit" class="btn waves-effect waves-light"><i class="fa-solid fa-floppy-disk left"></i>Guardar</button>
                                <a href="#!" class="modal-close waves-effect waves-green btn-flat">Cerrar</a>
                            </div></div>
                        </form>
                </div>
            </div>
        </div>
    </div>
