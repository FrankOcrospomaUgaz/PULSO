<div class="col s12">
    <div class="row without-bottom" style="margin-bottom: -20px;">
        <!-- Condicionar la visibilidad de estos campos según la opción seleccionada -->
        @if ($opcion == 'documento')
            <div class="input-field col s12 m2">
                <select name="tipopersona" id="tipopersona" class="validate @error('tipopersona') invalid @enderror"
                    onchange="cambiarId(this)">
                    <option value="Natural"
                        {{ old('tipopersona', $persona->personamaestro?->tipopersona) == 'Natural' ? 'selected' : '' }}>
DNI
                    </option>
                    <option value="Juridico"
                        {{ old('tipopersona', $persona->personamaestro?->tipopersona) == 'Juridico' ? 'selected' : '' }}>
RUC
                    </option>
                    <option value="Carnet de Extranjería"
                        {{ old('tipopersona', $persona->personamaestro?->tipopersona) == 'Carnet de Extranjería' ? 'selected' : '' }}>
Carnet de Extranjería
                    </option>
                    <option value="Pasaporte"
                        {{ old('tipopersona', $persona->personamaestro?->tipopersona) == 'Pasaporte' ? 'selected' : '' }}>
Pasaporte
                    </option>
                </select>


                <label for="tipopersona">{{ __('Tipo') }}</label>
                {!! $errors->first(
                    'tipopersona',
                    '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
                ) !!}
            </div>
            <div class="input-field col s12 m2" style="position: relative;">
                <input type="text" name="nrodoc" id="nrodoc" class="validate @error('nrodoc') invalid @enderror"
                    value="{{ old('nrodoc', $persona->personamaestro?->nrodoc ?? '') }}" autocomplete="off">

                <label for="nrodoc" class="{{ $persona->personamaestro?->nrodoc ? 'active' : '' }}">
                    {{ __('DNI') }}
                </label>



                {!! $errors->first('nrodoc', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
            </div>
            <div class="input-field col s12 m1" style="position: relative;">

                <a href="#!" id="buscarDNI" class="btn pulse darken-2 white-text tooltipped "
                    data-tooltip="Buscar en la web"
                    style="padding: 0 1.2rem; height: 40px; width: 60px; line-height: 40px; position: absolute;  top: 10px;">
                    <i class="material-icons">search</i>
                </a>
            </div>
        @endif

        <!-- Campo de texto para 'nombres' -->
        <div class="input-field col s12 m4">
            <input type="text" name="nombres" id="nombres" class="validate @error('nombres') invalid @enderror"
                value="{{ old('nombres', $persona?->nombres) }}">
            <label for="nombres" class="{{ $persona?->nombres ? 'active' : '' }}">{{ __('Nombres') }}</label>
            {!! $errors->first(
                'nombres',
                '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
            ) !!}
        </div>
        <!-- Campo de fecha nac -->
        <div class="col s12 m6 l2" id="divFechaIns" style="display: none">
            <div class="input-field">
                <input class="submit-form validate @error('fechanac') invalid @enderror" id="fechains" name="fechains"
                    type="date" value="{{ old('fechains', $persona->personamaestro?->fechanac) }}">
                <label for="fechains"
                    class="{{ $persona->personamaestro?->fechains ? 'active' : '' }}">{{ __('Fecha de Inscrip.') }}</label>
                {!! $errors->first(
                    'fechains',
                    '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
                ) !!}
            </div>
        </div>

        <!-- Campo de texto para 'apellidos' -->
        <div class="input-field col s12 m3" id="apellidos-div">
            <input type="text" name="apellidos" id="apellidos"
                value="{{ old('apellidos', $persona?->apellidos ?? ' ') }}">
            <label for="apellidos" class="{{ $persona?->apellidos ? 'active' : '' }}">{{ __('Apellidos') }}</label>
            {!! $errors->first(
                'apellidos',
                '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
            ) !!}
        </div>
    </div>

    <input type="hidden" name="opcion" value="{{ $opcion }}">

    <div class="row without-bottom" id="divDatosAdicionales" style=" display: flex; flex-wrap: wrap; align-items: flex-end;">
        @if ($opcion == 'documento')
            <div class="col s12 m6 l2" id="divGenero" >
                
                <p class="without-top">
                    <label for="sexoM">
                        <input id="sexoM" name="sexo" type="radio" value="M" checked
                            {{ old('sexo', $persona->personamaestro?->sexo) == 'M' ? 'checked' : '' }}>
                        <span>Masculino</span>
                    </label>
                </p>
                <p class="without-top">
                    <label for="sexoF">
                        <input id="sexoF" name="sexo" type="radio" value="F"
                            {{ old('sexo', $persona->personamaestro?->sexo) == 'F' ? 'checked' : '' }}>
                        <span>Femenino</span>
                    </label>
                </p>
            </div>
            <div class="col s12 m6 l2" id="divFechaNac">
                <div class="input-field">
                    <input class="submit-form validate @error('fechanac') invalid @enderror" id="fechanac"
                        name="fechanac" type="date"
                        value="{{ old('fechanac', $persona->personamaestro?->fechanac) }}">
                    <label for="fechanac"
                        class="{{ $persona->personamaestro?->fechanac ? 'active' : '' }}">{{ __('Fecha nac.') }}</label>
                    {!! $errors->first(
                        'fechanac',
                        '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
                    ) !!}
                </div>
            </div>
        @endif
        <!-- Campo de texto para 'direccion' -->
        <div class="input-field col s12 m4">
            <input type="text" name="direccion" id="direccion" class="validate @error('direccion') invalid @enderror"
                value="{{ old('direccion', $persona?->direccion) }}">
            <label for="direccion" class="{{ $persona?->direccion ? 'active' : '' }}">{{ __('Dirección') }}</label>
            {!! $errors->first(
                'direccion',
                '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
            ) !!}
        </div>

        <!-- Campo de texto para 'email' -->
        <div class="input-field col s12 m4">
            <input type="email" name="email" id="email" class="validate @error('email') invalid @enderror"
                value="{{ old('email', $persona?->email) }}">
            <label for="email" class="{{ $persona?->email ? 'active' : '' }}">{{ __('E-mail') }}</label>
            {!! $errors->first('email', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>

    </div>

    <div class="row without-bottom" id="divOtrosDatos">
        <!-- Campo de texto para 'telefonofijo' -->
        <div class="input-field col s12 m2">
            <input type="text" name="telefonofijo" id="telefonofijo"
                class="validate @error('telefonofijo') invalid @enderror"
                value="{{ old('telefonofijo', $persona?->telefonofijo) }}">
            <label for="telefonofijo"
                class="{{ $persona?->telefonofijo ? 'active' : '' }}">{{ __('Tel. fijo') }}</label>
            {!! $errors->first(
                'telefonofijo',
                '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
            ) !!}
        </div>

        <!-- Campo de texto para 'telefonomovil' -->
        <div class="input-field col s12 m2">
            <input type="text" name="telefonomovil" id="telefonomovil"
                class="validate @error('telefonomovil') invalid @enderror"
                value="{{ old('telefonomovil', $persona?->telefonomovil) }}">
            <label for="telefonomovil"
                class="{{ $persona?->telefonomovil ? 'active' : '' }}">{{ __('Tel. móvil') }}</label>
            {!! $errors->first(
                'telefonomovil',
                '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
            ) !!}
        </div>


        <input type="hidden" name="sucursal_id" id="sucursal_id" value="{{ $sucursal_id }}">

        <input type="hidden" name="accion" id="accion" value="{{ $accion }}">
        @if ($accion == 'CHECKIN')
        @endif
        @if ($accion == 'EDITCHECKIN')
        @endif
        @if ($accion == 'CHECKOUT')
        @endif

        <!-- Departamento -->
        <div class="input-field col s12 m2">
            <select name="departamento" id="departamento">
                @foreach ($departamentos as $dep)
                    <option value="{{ $dep->id }}"
                        {{ (old('ubigeo_id') !== null
                            ? old('ubigeo_id')
                            : ($persona?->distrito_id
                                ? $persona->ubigeo->ubigeo->ubigeo_id
                                : $sucursal?->ubigeo->ubigeo->ubigeo_id)) == $dep->id
                            ? 'selected'
                            : '' }}>
{{ $dep->descripcion }}
                    </option>
                @endforeach
            </select>
            <label for="departamento">{{ __('Departamento') }}</label>
        </div>

        <!-- Provincia -->
        <div class="input-field col s12 m2">
            <select name="provincia" id="provincia">
                @foreach ($provincias as $prov)
                    <option value="{{ $prov->id }}"
                        {{ (old('ubigeo_id') !== null
                            ? old('ubigeo_id')
                            : ($persona?->ubigeo?->ubigeo?->ubigeo_id
                                ? $persona->ubigeo->ubigeo->ubigeo_id
                                : $sucursal?->ubigeo->ubigeo_id)) == $prov->id
                            ? 'selected'
                            : '' }}>
{{ $prov->descripcion }}
                    </option>
                @endforeach
            </select>
            <label for="provincia">{{ __('Provincia') }}</label>
        </div>
        <!-- Distrito -->
        <div class="input-field col s12 m2">
            <select name="distrito_id" id="distrito" class="validate @error('distrito_id') invalid @enderror">
                @foreach ($distritos as $dist)
                    <option value="{{ $dist->id }}"
                        {{ (old('distrito_id') !== null
                            ? old('distrito_id')
                            : ($persona?->distrito_id
                                ? $persona->distrito_id
                                : $sucursal?->ubigeo_id)) == $dist->id
                            ? 'selected'
                            : '' }}>
{{ $dist->descripcion }}
                    </option>
                @endforeach
            </select>
            <label for="ubigeo_id">{{ __('Distrito') }}</label>
            {!! $errors->first(
                'ubigeo_id',
                '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>',
            ) !!}
        </div>
    </div>
    {{-- Roles de la persona --}}
    @isset($roles)
        @if ($accion === 'CHECKIN' || $accion === 'CRUD' || $accion === 'CLINICA')
            @if ($accion === 'CLINICA')
                <input type="hidden" name="rol_id[]" value="{{ $rolPacienteClinico->id }}">
                <div class="row without-bottom" style="margin-bottom: -10px;">
                    <div class="col s12 m6 l2">
                        <p class="without-tb left-align">
                            <label class="truncate">
                                <input class="filled-in" type="checkbox" checked disabled>
                                <span>Paciente</span>
                            </label>
                        </p>
                    </div>
                </div>
            @else
            @php
                $rolProveedorId = $roles->first(fn ($rol) => mb_strtolower(trim($rol->descripcion)) === 'proveedor')?->id;
                $selectedRoles = old('rol_id');

                if (!$selectedRoles && !empty($rolesPreseleccionados ?? [])) {
                    $selectedRoles = $rolesPreseleccionados;
                }

                if (!$selectedRoles && !empty($seleccionarEnProveedor ?? false) && $rolProveedorId) {
                    $selectedRoles = [$rolProveedorId];
                }

                if (!$selectedRoles && isset($persona) && $persona->roles) {
                    $selectedRoles = $persona->roles->pluck('id')->toArray();
                }

                if (empty($selectedRoles)) {
                    $selectedRoles = [3];
                }

                $rolesVisibles = array_filter([3, 4, 5, 2, $rolProveedorId]);
            @endphp
                @if (!empty($seleccionarEnProveedor ?? false) && $rolProveedorId)
                    <input type="hidden" name="rol_id[]" value="{{ $rolProveedorId }}">
                    <div class="row without-bottom" style="margin-bottom: -10px;">
                        <div class="col s12 m6 l2">
                            <p class="without-tb left-align">
                                <label class="truncate">
                                    <input class="filled-in" type="checkbox" checked disabled>
                                    <span>Proveedor</span>
                                </label>
                            </p>
                        </div>
                    </div>
                @else
                    <div class="row without-bottom" style="margin-bottom: -10px;">
                        @foreach ($roles as $rol)
                            @if (in_array((int) $rol->id, $rolesVisibles, true))
                                <div class="col s12 m6 l2">
                                    <p class="without-tb left-align">
                                        <label class="truncate" for="rol_id{{ $rol->id }}">
                                            <input class="filled-in"
                                                id="rol_id{{ $rol->id }}"
                                                name="rol_id[]"
                                                type="checkbox"
                                                value="{{ $rol->id }}"
                                                {{ in_array($rol->id, $selectedRoles) ? 'checked' : '' }}
                                                @if ($rol->id == 2) onchange="toggleUsuario(this)" @endif>
                                            <span>{{ $rol->descripcion }}</span>
                                        </label>
                                    </p>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            @endif
        @endif
    @endisset

    @if (!empty($registroClinico))
        <input type="hidden" name="acepta_notificaciones" value="0">
        <div class="divider" style="margin: 12px 0 18px"></div>
        <div class="col s12"><span class="card-title">Datos clínicos del paciente</span></div>
        <div class="input-field col s12 m6">
            <input type="text" name="codigo_historia" id="codigo_historia" maxlength="20" value="{{ old('codigo_historia', $row?->codigo_historia ?? ($codigoHistoriaSugerido ?? '')) }}">
            <label for="codigo_historia" class="{{ old('codigo_historia', $row?->codigo_historia ?? ($codigoHistoriaSugerido ?? '')) ? 'active' : '' }}">N.º de historia clínica</label>
            {!! $errors->first('codigo_historia', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="tutor_nombres" id="tutor_nombres" value="{{ old('tutor_nombres', $row?->tutor_nombres) }}" maxlength="180">
            <label for="tutor_nombres">Padre, madre o tutor</label>
            {!! $errors->first('tutor_nombres', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="tutor_documento" id="tutor_documento" value="{{ old('tutor_documento', $row?->tutor_documento) }}" maxlength="30">
            <label for="tutor_documento">Documento del tutor</label>
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="tutor_telefono" id="tutor_telefono" value="{{ old('tutor_telefono', $row?->tutor_telefono) }}" maxlength="40">
            <label for="tutor_telefono">Teléfono del tutor</label>
        </div>
        <div class="input-field col s12 m6">
            <input type="email" name="tutor_email" id="tutor_email" value="{{ old('tutor_email', $row?->tutor_email) }}" maxlength="150">
            <label for="tutor_email">Correo del tutor</label>
        </div>
        <div class="col s12" style="padding: 8px 0 14px">
            <label><input type="checkbox" name="acepta_notificaciones" value="1" {{ old('acepta_notificaciones', $row?->acepta_notificaciones) ? 'checked' : '' }}><span>Autoriza recordatorios de citas y saludos de cumple-mes</span></label>
        </div>
        <div class="input-field col s12">
            <textarea name="observaciones" id="observaciones" class="materialize-textarea">{{ old('observaciones', $row?->observaciones) }}</textarea>
            <label for="observaciones">Observaciones clínicas</label>
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="ocupacion" id="ocupacion" maxlength="150" value="{{ old('ocupacion', $row?->ocupacion) }}">
            <label for="ocupacion">Ocupación</label>
            {!! $errors->first('ocupacion', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>
        <div class="input-field col s12 m6">
            <select name="estado_civil" id="estado_civil">
                <option value="">No especificado</option>
                @foreach(['SOLTERO(A)', 'CASADO(A)', 'CONVIVIENTE', 'DIVORCIADO(A)', 'VIUDO(A)'] as $estadoCivil)
                    <option value="{{ $estadoCivil }}" @selected(old('estado_civil', $row?->estado_civil) === $estadoCivil)>{{ $estadoCivil }}</option>
                @endforeach
            </select>
            <label for="estado_civil">Estado civil</label>
            {!! $errors->first('estado_civil', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="telefono_secundario" id="telefono_secundario" maxlength="40" value="{{ old('telefono_secundario', $row?->telefono_secundario) }}">
            <label for="telefono_secundario">Teléfono alternativo</label>
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="familiar_responsable" id="familiar_responsable" maxlength="180" value="{{ old('familiar_responsable', $row?->familiar_responsable) }}">
            <label for="familiar_responsable">Familiar responsable</label>
        </div>
        <div class="input-field col s12 m6">
            <input type="text" name="derivado_por" id="derivado_por" maxlength="180" value="{{ old('derivado_por', $row?->derivado_por) }}">
            <label for="derivado_por">Derivado por</label>
        </div>
        <div class="input-field col s12 m6">
            <textarea name="antecedentes" id="antecedentes" maxlength="10000" class="materialize-textarea">{{ old('antecedentes', $row?->antecedentes) }}</textarea>
            <label for="antecedentes">Antecedentes médicos del paciente</label>
            {!! $errors->first('antecedentes', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>
        <div class="input-field col s12 m6">
            <textarea name="alergias" id="alergias" maxlength="5000" class="materialize-textarea">{{ old('alergias', $row?->alergias) }}</textarea>
            <label for="alergias">Alergias conocidas</label>
            {!! $errors->first('alergias', '<span class="helper-text red-text" role="alert"><strong>:message</strong></span>') !!}
        </div>
    @endif


<div class="row without-bottom"  id="divUsuario" style="display:none;">

    <div class="col s12 m6 l2">
        <div class="input-field">
            <input class="submit-form" id="username" name="username" type="text" value="">
            <label class="" for="username">Nombre de usuario</label>
            <span class="helper-text" id="username_spn" data-error="" data-success=""></span>
        </div>
    </div>
    <div class="col s12 m6 l2">
        <div class="input-field">
            <input class="submit-form" id="password" name="password" type="password">
            <label for="password">Contraseña</label>
            <span class="helper-text" id="password_spn" data-error="" data-success=""></span>
        </div>
    </div>
    <div class="col s12 m6 l3">
        <div class="input-field">
            <select name="perfil_id" id="perfil_id" data-sucursal-id="{{ $sucursal_id }}">
                <option value="" disabled selected>Seleccionar perfil</option>
                @foreach ($perfiles as $perfil)
                    <option value="{{ $perfil->id }}">{{ $perfil->descripcion }}</option>
                @endforeach
            </select>
            <label for="perfil_id">Perfil</label>
            <span class="helper-text" id="perfil_id_spn" data-error="" data-success=""></span>
        </div>
    </div>

    <div class="col s12 m6 l3">
        <div class="input-field">
            <select id="opcionmenu_id" name="opcionmenu_id">
                <option>Seleccionar opción</option>
            </select>
            <label for="opcionmenu_id">Opción de menú</label>
            <span class="helper-text" id="opcionmenu_id_spn" data-error="" data-success=""></span>
        </div>
    </div>
</div>



</div>

<!-- Botones de Acción -->
<div class="col s12 mt20 mt-2">
    <div class="modal-footer">
        <button type="submit" class="btn waves-effect waves-light"><i
                class="material-icons left">send</i>{{ __('Guardar') }}</button>
        <a href="#!" class="modal-close waves-effect waves-green btn-flat">Cerrar</a>
    </div>
</div>
