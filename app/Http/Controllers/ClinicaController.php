<?php

namespace App\Http\Controllers;

use App\Models\CitaClinica;
use App\Models\HorarioProfesionalClinico;
use App\Models\NotificacionClinica;
use App\Models\Persona;
use App\Models\PacienteClinico;
use App\Models\Personamaestro;
use App\Models\ProfesionalClinico;
use App\Models\Perfile;
use App\Models\Menuopcione;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\ServicioClinico;
use App\Models\Ubigeo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\ClinicalReminderService;
use App\Exports\ClinicaAvisosExport;
use App\Exports\GenericReportExport;
use Barryvdh\Snappy\Facades\SnappyPdf as Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ClinicaController extends Controller
{
    private function sucursal(Request $request): int
    {
        $id = $request->user()->persona?->sucursal_id;
        abort_unless($id, 403, 'Tu usuario no tiene una sucursal asignada.');
        return (int) $id;
    }

    private function codigoHistoriaSugerido(): string
    {
        $nextId = (int) (PacienteClinico::max('id') ?? 0) + 1;

        if (DB::getDriverName() === 'pgsql') {
            $sequence = DB::selectOne("SELECT pg_get_serial_sequence('paciente_clinico', 'id') AS sequence")?->sequence;
            if ($sequence && preg_match('/^[a-zA-Z0-9_\."$]+$/', $sequence)) {
                $state = DB::selectOne("SELECT last_value, is_called FROM {$sequence}");
                if ($state) $nextId = (int) $state->last_value + ($state->is_called ? 1 : 0);
            }
        }

        return 'P'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function servicioParaProfesional(int $sucursalId, int $profesionalId, int $servicioId): ServicioClinico
    {
        $profesional = ProfesionalClinico::where('sucursal_id', $sucursalId)->where('activo', true)->findOrFail($profesionalId);
        $servicio = ServicioClinico::where('sucursal_id', $sucursalId)->where('activo', true)->findOrFail($servicioId);
        $especialidadProfesional = Str::lower(Str::ascii(trim((string) $profesional->especialidad)));
        $especialidadServicio = Str::lower(Str::ascii(trim((string) $servicio->especialidad)));

        if ($especialidadProfesional !== '' && $especialidadServicio !== $especialidadProfesional) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'servicio_id' => 'El servicio seleccionado no corresponde a la especialidad del profesional.',
            ]);
        }

        return $servicio;
    }

    private function catalog(string $type): array
    {
        return match ($type) {
            'pacientes' => [PacienteClinico::class, 'Pacientes', 'pacientes', [
                'tipo_documento' => 'required|string|max:30', 'numero_documento' => 'nullable|string|max:30',
                'nombres' => 'required|string|max:120', 'apellidos' => 'required|string|max:120',
                'fecha_nacimiento' => 'nullable|date|before_or_equal:today', 'sexo' => 'nullable|string|max:20',
                'telefono' => 'nullable|string|max:40', 'email' => 'nullable|email|max:150', 'direccion' => 'nullable|string|max:255',
                'tutor_nombres' => 'nullable|string|max:180', 'tutor_documento' => 'nullable|string|max:30',
                'tutor_telefono' => 'nullable|string|max:40', 'tutor_email' => 'nullable|email|max:150', 'observaciones' => 'nullable|string|max:2000',
                'antecedentes' => 'nullable|string|max:10000', 'alergias' => 'nullable|string|max:5000',
                'ocupacion' => 'nullable|string|max:150', 'telefono_secundario' => 'nullable|string|max:40',
                'estado_civil' => 'nullable|string|max:40', 'familiar_responsable' => 'nullable|string|max:180',
                'derivado_por' => 'nullable|string|max:180',
                'acepta_notificaciones' => 'nullable|boolean',
            ]],
            'profesionales' => [ProfesionalClinico::class, 'Profesionales', 'profesionales', [
                'tipo_documento' => 'required|string|max:30', 'numero_documento' => 'nullable|string|max:30',
                'nombres' => 'required|string|max:120', 'apellidos' => 'required|string|max:120',
                'especialidad' => 'nullable|string|max:120', 'registro_profesional' => 'nullable|string|max:40',
                'rne' => 'nullable|string|max:60',
                'telefono' => 'nullable|string|max:40', 'email' => 'nullable|email|max:150', 'activo' => 'nullable|boolean',
            ]],
            default => [ServicioClinico::class, 'Servicios clínicos', 'servicios-clinicos', [
                'nombre' => 'required|string|max:150', 'especialidad' => 'required|string|max:150', 'descripcion' => 'nullable|string|max:1000',
                'duracion_minutos' => 'required|integer|min:5|max:480', 'precio' => 'required|numeric|min:0|max:999999.99',
                'participacion_hospital' => 'required|numeric|min:0|max:999999.99',
                'participacion_profesional' => 'required|numeric|min:0|max:999999.99', 'activo' => 'nullable|boolean',
            ]],
        };
    }

    private function especialidadesClinicas(int $sucursalId): array
    {
        $profesionales = ProfesionalClinico::where('sucursal_id', $sucursalId)
            ->whereNotNull('especialidad')
            ->pluck('especialidad');
        $servicios = ServicioClinico::where('sucursal_id', $sucursalId)
            ->whereNotNull('especialidad')
            ->pluck('especialidad');

        return $profesionales->merge($servicios)
            ->map(fn ($especialidad) => trim((string) $especialidad))
            ->filter()
            ->unique(fn ($especialidad) => Str::lower(Str::ascii($especialidad)))
            ->sort()
            ->values()
            ->all();
    }

    public function index(Request $request, string $type)
    {
        [$model, $title] = $this->catalog($type);
        $filters = $request->validate([
            'q' => 'nullable|string|max:150',
            'perPage' => 'nullable|integer|in:10,25,50,100',
            'activo' => 'nullable|in:1,0',
            'notificaciones' => 'nullable|in:1,0',
        ]);
        $query = $model::where('sucursal_id', $this->sucursal($request));
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search, $type) {
                foreach ($type === 'servicios-clinicos' ? ['nombre', 'descripcion'] : ['nombres', 'apellidos', 'numero_documento', 'telefono', 'email'] as $column) $q->orWhere($column, 'ilike', "%{$search}%");
            });
        }
        if (in_array($type, ['profesionales', 'servicios-clinicos'], true) && isset($filters['activo']) && $filters['activo'] !== '') {
            $query->where('activo', $filters['activo'] === '1');
        }
        if ($type === 'pacientes' && isset($filters['notificaciones']) && $filters['notificaciones'] !== '') {
            $query->where('acepta_notificaciones', $filters['notificaciones'] === '1');
        }
        $perPage = (int) ($filters['perPage'] ?? 10);
        $rows = $query->latest('id')->paginate($perPage)->withQueryString();
        return view('clinica.index', compact('rows', 'title', 'type', 'search', 'filters', 'perPage'));
    }

    public function create(Request $request, string $type)
    {
        [, $title] = $this->catalog($type);
        $seleccionarEnCita = $request->boolean('seleccionar_en_cita');
        $seleccionarEnTicket = $request->boolean('seleccionar_en_ticket');
        if ($type === 'pacientes') {
            $rolPacienteClinico = Rol::whereRaw('LOWER(TRIM(descripcion)) = ?', ['paciente'])->first()
                ?? Rol::whereRaw('LOWER(TRIM(descripcion)) = ?', ['cliente'])->first()
                ?? Rol::create(['descripcion' => 'Paciente']);
            $sucursal_id = $this->sucursal($request);
            $sucursal = Sucursal::findOrFail($sucursal_id);
            $persona = new Persona();
            $personamaestros = Personamaestro::get();
            $departamentos = Ubigeo::where('tipo', '2')->get();
            $provincias = Ubigeo::where('tipo', '3')->where('ubigeo_id', $sucursal->ubigeo->ubigeo->ubigeo_id)->get();
            $distritos = Ubigeo::where('tipo', '4')->where('ubigeo_id', $sucursal->ubigeo->ubigeo_id)->get();
            $perfiles = Perfile::where('id', '!=', 9)->get();
            $opciones = Menuopcione::where('estado', true)->get();
            $roles = Rol::get();
            $opcion = 'documento';
            $accion = 'CLINICA';
            $registroClinico = true;
            $row = null;
            $codigoHistoriaSugerido = $this->codigoHistoriaSugerido();

            return view('clinica.persona-form', compact(
                'persona', 'personamaestros', 'departamentos', 'provincias', 'distritos',
                'sucursal_id', 'sucursal', 'perfiles', 'opciones', 'roles', 'opcion',
                'accion', 'registroClinico', 'row', 'title', 'type', 'seleccionarEnCita', 'seleccionarEnTicket', 'rolPacienteClinico', 'codigoHistoriaSugerido'
            ));
        }
        $especialidades = in_array($type, ['servicios-clinicos', 'profesionales'], true)
            ? $this->especialidadesClinicas($this->sucursal($request))
            : [];
        $view = $type === 'servicios-clinicos' ? 'clinica.create' : 'clinica.form';
        return view($view, ['row' => null, 'title' => $title, 'type' => $type, 'seleccionarEnCita' => $seleccionarEnCita, 'especialidades' => $especialidades]);
    }

    public function store(Request $request, string $type)
    {
        [$model, $title, $route, $rules] = $this->catalog($type);
        if (in_array($type, ['pacientes', 'profesionales'], true)) {
            $rules['numero_documento'] = ['nullable', 'string', 'max:30', Rule::unique($type === 'pacientes' ? 'paciente_clinico' : 'profesional_clinico', 'numero_documento')
                ->where('sucursal_id', $this->sucursal($request))->where('tipo_documento', $request->input('tipo_documento'))];
        }
        if ($type === 'pacientes') {
            $rules['codigo_historia'] = ['nullable', 'string', 'max:20', Rule::unique('paciente_clinico', 'codigo_historia')];
        }
        if ($type === 'servicios-clinicos') {
            $rules['especialidad'] = ['required', 'string', 'max:150', Rule::in($this->especialidadesClinicas($this->sucursal($request)))];
        } elseif ($type === 'profesionales') {
            $rules['especialidad'] = ['nullable', 'string', 'max:120', Rule::in($this->especialidadesClinicas($this->sucursal($request)))];
        }
        $data = $request->validate($rules);
        if ($type === 'servicios-clinicos' && abs((float) $data['participacion_hospital'] + (float) $data['participacion_profesional'] - (float) $data['precio']) > 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'participacion_profesional' => 'El precio para Hospital y Profesional debe sumar el precio total del servicio.',
            ]);
        }
        if ($type === 'pacientes' && !empty($data['fecha_nacimiento']) && Carbon::parse($data['fecha_nacimiento'])->age < 18 && empty($data['tutor_nombres'])) {
            return back()->withErrors(['tutor_nombres' => 'Registra al padre, madre o tutor para pacientes menores de edad.'])->withInput();
        }
        if ($type === 'pacientes') {
            $data['codigo_historia'] = filled($data['codigo_historia'] ?? null) ? trim($data['codigo_historia']) : null;
            $data['acepta_notificaciones'] = $request->boolean('acepta_notificaciones');
            $data['acepta_notificaciones_at'] = $data['acepta_notificaciones'] ? now() : null;
        }
        if (in_array($type, ['profesionales', 'servicios-clinicos'], true)) $data['activo'] = $request->boolean('activo');
        $created = $model::create($data + ['sucursal_id' => $this->sucursal($request)]);
        if ($request->boolean('seleccionar_en_cita') && $type === 'profesionales') {
            return response()->json([
                'success' => true,
                'message' => 'Profesional registrado correctamente.',
                'selection_type' => 'profesionales',
                'selection_item' => [
                    'id' => $created->id,
                    'label' => trim($created->nombres.' '.$created->apellidos).' · '.$created->especialidad,
                    'especialidad' => $created->especialidad,
                ],
            ]);
        }
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => "$title registrado correctamente.", 'redirect_url' => route($route . '.index')]);
        }
        return redirect()->route($route . '.index')->with('success', "$title registrado correctamente.");
    }

    public function edit(Request $request, int $id, string $type)
    {
        [$model, $title] = $this->catalog($type);
        $row = $model::where('sucursal_id', $this->sucursal($request))->findOrFail($id);
        if ($type === 'pacientes' && $row->persona_id && ($persona = Persona::where('sucursal_id', $row->sucursal_id)->find($row->persona_id))) {
            $rolPacienteClinico = Rol::whereRaw('LOWER(TRIM(descripcion)) = ?', ['paciente'])->first()
                ?? Rol::whereRaw('LOWER(TRIM(descripcion)) = ?', ['cliente'])->first()
                ?? Rol::create(['descripcion' => 'Paciente']);
            $sucursal_id = $row->sucursal_id;
            $sucursal = Sucursal::findOrFail($sucursal_id);
            $personamaestros = Personamaestro::get();
            $departamentos = Ubigeo::where('tipo', '2')->get();
            $provincias = Ubigeo::where('tipo', '3')->where('ubigeo_id', $sucursal->ubigeo->ubigeo->ubigeo_id)->get();
            $distritos = Ubigeo::where('tipo', '4')->where('ubigeo_id', $sucursal->ubigeo->ubigeo_id)->get();
            $perfiles = Perfile::where('id', '!=', 9)->get();
            $opciones = Menuopcione::where('estado', true)->get();
            $roles = Rol::get();
            $opcion = 'documento';
            $accion = 'CLINICA';
            $registroClinico = true;
            $editing = true;

            return view('clinica.persona-form', compact(
                'persona', 'personamaestros', 'departamentos', 'provincias', 'distritos',
                'sucursal_id', 'sucursal', 'perfiles', 'opciones', 'roles', 'opcion',
                'accion', 'registroClinico', 'row', 'title', 'type', 'editing', 'rolPacienteClinico'
            ));
        }
        $especialidades = in_array($type, ['servicios-clinicos', 'profesionales'], true)
            ? $this->especialidadesClinicas($this->sucursal($request))
            : [];
        if (in_array($type, ['servicios-clinicos', 'profesionales'], true) && $row->especialidad && !in_array($row->especialidad, $especialidades, true)) $especialidades[] = $row->especialidad;
        $view = $type === 'servicios-clinicos' ? 'clinica.edit' : 'clinica.form';
        return view($view, compact('row', 'title', 'type', 'especialidades'));
    }

    public function update(Request $request, int $id, string $type)
    {
        [$model, $title, $route, $rules] = $this->catalog($type);
        $row = $model::where('sucursal_id', $this->sucursal($request))->findOrFail($id);
        if (in_array($type, ['pacientes', 'profesionales'], true)) {
            $rules['numero_documento'] = ['nullable', 'string', 'max:30', Rule::unique($type === 'pacientes' ? 'paciente_clinico' : 'profesional_clinico', 'numero_documento')
                ->where('sucursal_id', $this->sucursal($request))->where('tipo_documento', $request->input('tipo_documento'))->ignore($id)];
        }
        if ($type === 'pacientes') {
            $rules['codigo_historia'] = ['nullable', 'string', 'max:20', Rule::unique('paciente_clinico', 'codigo_historia')->ignore($row->id)];
        }
        if ($type === 'servicios-clinicos') {
            $allowed = $this->especialidadesClinicas($this->sucursal($request));
            if ($row->especialidad && !in_array($row->especialidad, $allowed, true)) $allowed[] = $row->especialidad;
            $rules['especialidad'] = ['required', 'string', 'max:150', Rule::in($allowed)];
        } elseif ($type === 'profesionales') {
            $allowed = $this->especialidadesClinicas($this->sucursal($request));
            if ($row->especialidad && !in_array($row->especialidad, $allowed, true)) $allowed[] = $row->especialidad;
            $rules['especialidad'] = ['nullable', 'string', 'max:120', Rule::in($allowed)];
        }
        $data = $request->validate($rules);
        if ($type === 'servicios-clinicos' && abs((float) $data['participacion_hospital'] + (float) $data['participacion_profesional'] - (float) $data['precio']) > 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'participacion_profesional' => 'El precio para Hospital y Profesional debe sumar el precio total del servicio.',
            ]);
        }
        if ($type === 'pacientes' && !empty($data['fecha_nacimiento']) && Carbon::parse($data['fecha_nacimiento'])->age < 18 && empty($data['tutor_nombres'])) {
            return back()->withErrors(['tutor_nombres' => 'Registra al padre, madre o tutor para pacientes menores de edad.'])->withInput();
        }
        if ($type === 'pacientes') {
            if (empty($data['codigo_historia'])) unset($data['codigo_historia']);
            else $data['codigo_historia'] = trim($data['codigo_historia']);
            $authorized = $request->boolean('acepta_notificaciones');
            $data['acepta_notificaciones'] = $authorized;
            if ($authorized && !$row->acepta_notificaciones) $data['acepta_notificaciones_at'] = now();
            if (!$authorized) $data['acepta_notificaciones_at'] = null;
        }
        if (in_array($type, ['profesionales', 'servicios-clinicos'], true)) $data['activo'] = $request->boolean('activo');
        $row->update($data);
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => "$title actualizado correctamente.", 'redirect_url' => route($route . '.index')]);
        }
        return redirect()->route($route . '.index')->with('success', "$title actualizado correctamente.");
    }

    public function destroy(Request $request, int $id, string $type)
    {
        [$model, $title, $route] = $this->catalog($type);
        $row = $model::where('sucursal_id', $this->sucursal($request))->findOrFail($id);
        if ($row->citas()->exists()) return back()->with('error', 'No se puede eliminar: tiene citas relacionadas.');
        $row->delete();
        return redirect()->route($route . '.index')->with('success', "$title eliminado.");
    }

    private function citaQuery(Request $request)
    {
        return CitaClinica::with(['paciente', 'profesional', 'servicio', 'ticket.venta'])
            ->where('sucursal_id', $this->sucursal($request));
    }

    public function citas(Request $request)
    {
        $filters = $request->validate([
            'fecha' => 'nullable|date',
            'fecha_desde' => 'nullable|date',
            'fecha_hasta' => 'nullable|date',
            'profesional_id' => ['nullable', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $this->sucursal($request))],
            'servicio_id' => ['nullable', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $this->sucursal($request))],
            'perPage' => 'nullable|integer|in:10,25,50,100',
        ]);
        $dateFrom = $filters['fecha_desde'] ?? $filters['fecha'] ?? now()->toDateString();
        $dateTo = $filters['fecha_hasta'] ?? $filters['fecha'] ?? $dateFrom;
        if ($dateTo < $dateFrom) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'fecha_hasta' => 'La fecha hasta debe ser igual o posterior a la fecha desde.',
            ]);
        }
        $branch = $this->sucursal($request);
        $query = $this->citaQuery($request)
            ->whereDate('inicio', '>=', $dateFrom)
            ->whereDate('inicio', '<=', $dateTo);
        if (!empty($filters['profesional_id'])) $query->where('profesional_id', $filters['profesional_id']);
        if (!empty($filters['servicio_id'])) $query->where('servicio_id', $filters['servicio_id']);
        $perPage = (int) ($filters['perPage'] ?? 10);
        $rows = $query->orderBy('inicio')->paginate($perPage)->withQueryString();
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('nombres')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $profesionalFiltrado = !empty($filters['profesional_id'])
            ? $profesionales->firstWhere('id', (int) $filters['profesional_id'])
            : null;
        return view('clinica.citas', compact('rows', 'pacientes', 'profesionales', 'servicios', 'dateFrom', 'dateTo', 'profesionalFiltrado', 'perPage'));
    }

    public function createCita(Request $request)
    {
        $branch = $this->sucursal($request);
        $filters = $request->validate(['fecha' => 'nullable|date', 'origen' => 'nullable|in:calendario,listado']);
        $date = $filters['fecha'] ?? now()->toDateString();
        $origen = $filters['origen'] ?? 'listado';
        $redirectUrl = $origen === 'calendario'
            ? route('calendario-citas.index')
            : route('citas.index', ['fecha' => $date]);
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('nombres')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        return view('clinica.citas.create', compact('date', 'origen', 'redirectUrl', 'pacientes', 'profesionales', 'servicios'));
    }

    public function editCita(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $cita = $this->citaQuery($request)->with(['paciente', 'profesional', 'servicio'])->findOrFail($id);
        abort_unless(in_array($cita->estado, ['RESERVADA', 'CONFIRMADA', 'POSTERGADA'], true), 422, 'Solo se pueden editar citas activas.');
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('nombres')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $date = $cita->inicio->toDateString();
        $origen = 'listado';
        $redirectUrl = route('citas.index', ['fecha_desde' => $date, 'fecha_hasta' => $date]);
        return view('clinica.citas.edit', compact('cita', 'pacientes', 'profesionales', 'servicios', 'date', 'origen', 'redirectUrl'));
    }

    public function showCita(Request $request, int $id)
    {
        $cita = $this->citaQuery($request)->findOrFail($id);
        return view('clinica.citas.show', compact('cita'));
    }

    public function autocompletePacientes(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $query = PacienteClinico::where('sucursal_id', $this->sucursal($request));
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->where('nombres', 'ilike', "%{$term}%")
                    ->orWhere('apellidos', 'ilike', "%{$term}%")
                    ->orWhere('numero_documento', 'ilike', "%{$term}%")
                    ->orWhere('telefono', 'ilike', "%{$term}%");
            });
        }

        $items = $query->with('persona.personamaestro')->orderBy('apellidos')->orderBy('nombres')->get()
            ->map(fn ($paciente) => [
                'id' => $paciente->id,
                'label' => trim(($paciente->numero_documento ? $paciente->numero_documento.' - ' : '').$paciente->apellidos.' '.$paciente->nombres),
                'persona_id' => $paciente->persona_id,
                'persona_label' => $paciente->persona ? trim(($paciente->persona->personamaestro?->nrodoc ? $paciente->persona->personamaestro->nrodoc.' - ' : '').$paciente->persona->apellidos.' '.$paciente->persona->nombres) : '',
                'antecedentes' => $paciente->antecedentes,
                'alergias' => $paciente->alergias,
                'codigo_historia' => $paciente->codigo_historia,
                'ocupacion' => $paciente->ocupacion,
                'telefono_secundario' => $paciente->telefono_secundario,
                'estado_civil' => $paciente->estado_civil,
                'familiar_responsable' => $paciente->familiar_responsable,
                'derivado_por' => $paciente->derivado_por,
            ]);

        return response()->json($items);
    }

    public function autocompleteProfesionales(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $query = ProfesionalClinico::where('sucursal_id', $this->sucursal($request))->where('activo', true);
        $especialidad = trim((string) $request->query('especialidad', ''));
        if ($especialidad !== '') {
            $query->where('especialidad', $especialidad);
        }
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->where('nombres', 'ilike', "%{$term}%")
                    ->orWhere('apellidos', 'ilike', "%{$term}%")
                    ->orWhere('especialidad', 'ilike', "%{$term}%")
                    ->orWhere('numero_documento', 'ilike', "%{$term}%");
            });
        }

        $items = $query->orderBy('apellidos')->orderBy('nombres')->get()
            ->map(fn ($profesional) => [
                'id' => $profesional->id,
                'label' => trim($profesional->nombres.' '.$profesional->apellidos).($profesional->especialidad ? ' · '.$profesional->especialidad : ''),
                'especialidad' => $profesional->especialidad ?? '',
            ]);

        return response()->json($items);
    }

    public function autocompleteServicios(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $query = ServicioClinico::where('sucursal_id', $this->sucursal($request))->where('activo', true);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->where('nombre', 'ilike', "%{$term}%")
                    ->orWhere('descripcion', 'ilike', "%{$term}%")
                    ->orWhere('especialidad', 'ilike', "%{$term}%");
            });
        }

        $items = $query->orderBy('nombre')->limit(10000)->get()
            ->map(fn ($servicio) => [
                'id' => $servicio->id,
                'label' => $servicio->nombre.' · '.$servicio->especialidad.' · S/ '.number_format((float) $servicio->precio, 2),
                'precio' => (float) $servicio->precio,
                'participacion_hospital' => (float) $servicio->participacion_hospital,
                'participacion_profesional' => (float) $servicio->participacion_profesional,
            ]);

        return response()->json($items);
    }

    public function reservar(Request $request)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'paciente_id' => ['required', 'integer', Rule::exists('paciente_clinico', 'id')->where('sucursal_id', $branch)],
            'profesional_id' => ['required', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'servicio_id' => ['required', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'inicio' => 'required|date|after_or_equal:now', 'motivo' => 'nullable|string|max:1000', 'notas' => 'nullable|string|max:2000',
            'origen' => 'nullable|in:calendario,listado',
        ], [
            'inicio.after_or_equal' => 'La fecha y hora de la cita debe ser igual o posterior al momento actual.',
        ]);
        $origen = $data['origen'] ?? 'listado';
        unset($data['origen']);
        $service = $this->servicioParaProfesional($branch, (int) $data['profesional_id'], (int) $data['servicio_id']);
        $start = Carbon::parse($data['inicio']);
        $end = $start->copy()->addMinutes((int) $service->duracion_minutos);
        DB::transaction(function () use ($data, $branch, $start, $end) {
            $professional = ProfesionalClinico::where('sucursal_id', $branch)->whereKey($data['profesional_id'])->lockForUpdate()->firstOrFail();
            PacienteClinico::where('sucursal_id', $branch)->whereKey($data['paciente_id'])->lockForUpdate()->firstOrFail();
            if (!$this->dentroDeHorario($branch, $professional->id, $start, $end)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['inicio' => 'El profesional no atiende en ese horario. Revisa sus horarios configurados.']);
            }
            if ($this->hayConflicto($branch, $data['profesional_id'], $data['paciente_id'], $start, $end)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['inicio' => 'El profesional o el paciente ya tienen una cita en ese horario.']);
            }
            CitaClinica::create($data + ['sucursal_id' => $branch, 'inicio' => $start, 'fin' => $end, 'estado' => 'RESERVADA']);
        });
        $redirectUrl = $origen === 'calendario'
            ? route('calendario-citas.index')
            : route('citas.index', ['fecha' => $start->toDateString()]);
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cita reservada correctamente.',
                'redirect_url' => $redirectUrl,
            ]);
        }
        return redirect()->to($redirectUrl)->with('success', 'Cita reservada.');
    }

    public function actualizarCita(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'paciente_id' => ['required', 'integer', Rule::exists('paciente_clinico', 'id')->where('sucursal_id', $branch)],
            'profesional_id' => ['required', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'servicio_id' => ['required', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'inicio' => 'required|date|after_or_equal:now',
            'motivo' => 'nullable|string|max:1000',
            'notas' => 'nullable|string|max:2000',
        ], [
            'inicio.after_or_equal' => 'La fecha y hora de la cita debe ser igual o posterior al momento actual.',
        ]);

        $service = $this->servicioParaProfesional($branch, (int) $data['profesional_id'], (int) $data['servicio_id']);
        $start = Carbon::parse($data['inicio']);
        $end = $start->copy()->addMinutes((int) $service->duracion_minutos);

        DB::transaction(function () use ($request, $id, $data, $branch, $start, $end) {
            $cita = $this->citaQuery($request)->lockForUpdate()->findOrFail($id);
            if (!in_array($cita->estado, ['RESERVADA', 'CONFIRMADA', 'POSTERGADA'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cita' => 'Solo se pueden editar citas activas.']);
            }

            $professional = ProfesionalClinico::where('sucursal_id', $branch)->whereKey($data['profesional_id'])->lockForUpdate()->firstOrFail();
            PacienteClinico::where('sucursal_id', $branch)->whereKey($data['paciente_id'])->lockForUpdate()->firstOrFail();
            if (!$this->dentroDeHorario($branch, $professional->id, $start, $end)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['inicio' => 'El profesional no atiende en ese horario. Revisa sus horarios configurados.']);
            }
            if ($this->hayConflicto($branch, (int) $data['profesional_id'], (int) $data['paciente_id'], $start, $end, $cita->id)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['inicio' => 'El profesional o el paciente ya tienen una cita en ese horario.']);
            }

            $cita->update($data + ['fin' => $end]);
        });

        $redirectUrl = route('citas.index', ['fecha_desde' => $start->toDateString(), 'fecha_hasta' => $start->toDateString()]);
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Cita actualizada correctamente.', 'redirect_url' => $redirectUrl]);
        }
        return redirect()->to($redirectUrl)->with('success', 'Cita actualizada correctamente.');
    }

    public function disponibilidad(Request $request)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'profesional_id' => ['required', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'servicio_id' => ['nullable', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'fecha' => 'required|date|after_or_equal:today',
            'paciente_id' => ['nullable', 'integer', Rule::exists('paciente_clinico', 'id')->where('sucursal_id', $branch)],
            'cita_id' => ['nullable', 'integer', Rule::exists('cita_clinica', 'id')->where('sucursal_id', $branch)],
        ], [
            'fecha.after_or_equal' => 'La fecha debe ser igual o posterior al día de hoy.',
        ]);

        $service = !empty($data['servicio_id'])
            ? $this->servicioParaProfesional($branch, (int) $data['profesional_id'], (int) $data['servicio_id'])
            : null;
        $date = Carbon::parse($data['fecha'])->startOfDay();
        $day = $date->dayOfWeekIso;
        $windows = HorarioProfesionalClinico::where('sucursal_id', $branch)
            ->where('profesional_id', $data['profesional_id'])
            ->whereIn('dia_semana', $day === 7 ? [7, 0] : [$day])
            ->where('activo', true)->orderBy('hora_inicio')->get();

        if (!$service) {
            $appointments = CitaClinica::where('sucursal_id', $branch)
                ->when(!empty($data['cita_id']), fn ($query) => $query->where('id', '<>', $data['cita_id']))
                ->where('profesional_id', $data['profesional_id'])
                ->whereDate('inicio', $date->toDateString())
                ->whereNotIn('estado', ['CANCELADA', 'ANULADA'])
                ->orderBy('inicio')->get(['inicio', 'fin']);

            return response()->json([
                'fecha' => $date->toDateString(),
                'modo' => 'horario',
                'tiene_horario' => $windows->isNotEmpty(),
                'ventanas' => $windows->map(fn ($window) => [
                    'inicio' => substr((string) $window->hora_inicio, 0, 5),
                    'fin' => substr((string) $window->hora_fin, 0, 5),
                ])->values(),
                'ocupadas' => $appointments->map(fn ($appointment) => [
                    'inicio' => Carbon::parse($appointment->inicio)->format('H:i'),
                    'fin' => Carbon::parse($appointment->fin)->format('H:i'),
                ])->values(),
                'horarios' => [],
            ]);
        }

        $duration = (int) $service->duracion_minutos;

        $slots = [];
        foreach ($windows as $window) {
            $start = $date->copy()->setTimeFromTimeString($window->hora_inicio);
            $windowEnd = $date->copy()->setTimeFromTimeString($window->hora_fin);
            while ($start->copy()->addMinutes($duration)->lte($windowEnd)) {
                $end = $start->copy()->addMinutes($duration);
                $isFuture = !$start->isPast();
                $conflict = CitaClinica::where('sucursal_id', $branch)
                    ->when(!empty($data['cita_id']), fn ($query) => $query->where('id', '<>', $data['cita_id']))
                    ->whereNotIn('estado', ['CANCELADA', 'ANULADA'])
                    ->where('inicio', '<', $end)->where('fin', '>', $start)
                    ->where(function ($query) use ($data) {
                        $query->where('profesional_id', $data['profesional_id']);
                        if (!empty($data['paciente_id'])) $query->orWhere('paciente_id', $data['paciente_id']);
                    })->exists();
                if ($isFuture && !$conflict) $slots[] = ['inicio' => $start->toIso8601String(), 'fin' => $end->toIso8601String(), 'hora' => $start->format('H:i')];
                $start->addMinutes($duration);
            }
        }

        return response()->json([
            'fecha' => $date->toDateString(),
            'duracion_minutos' => $duration,
            'ventanas' => $windows->map(fn ($window) => [
                'inicio' => substr((string) $window->hora_inicio, 0, 5),
                'fin' => substr((string) $window->hora_fin, 0, 5),
            ])->values(),
            'horarios' => $slots,
        ]);
    }

    public function estado(Request $request, int $id)
    {
        $data = $request->validate(['estado' => 'required|in:CONFIRMADA,CANCELADA,NO_ASISTIO,POSTERGADA', 'notas' => 'nullable|string|max:2000', 'nuevo_inicio' => 'nullable|date|after_or_equal:now'], [
            'nuevo_inicio.after_or_equal' => 'La nueva fecha y hora debe ser igual o posterior al momento actual.',
        ]);
        if ($data['estado'] === 'POSTERGADA' && empty($data['nuevo_inicio'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['nuevo_inicio' => 'Indica la nueva fecha y hora para postergar.']);
        }
        DB::transaction(function () use ($request, $id, $data) {
            $cita = $this->citaQuery($request)->lockForUpdate()->findOrFail($id);
            $allowed = [
                'RESERVADA' => ['CONFIRMADA', 'CANCELADA', 'POSTERGADA', 'NO_ASISTIO'],
                'CONFIRMADA' => ['CANCELADA', 'POSTERGADA', 'NO_ASISTIO'],
                'POSTERGADA' => ['CONFIRMADA', 'CANCELADA', 'POSTERGADA'],
            ];
            abort_unless(in_array($data['estado'], $allowed[$cita->estado] ?? [], true), 422, 'Transición de estado no permitida.');
            $changes = ['estado' => $data['estado'], 'notas' => $data['notas'] ?? $cita->notas];
            if ($data['estado'] === 'POSTERGADA') {
                $newStart = Carbon::parse($data['nuevo_inicio']);
                $newEnd = $newStart->copy()->addMinutes($cita->servicio->duracion_minutos);
                $branch = $this->sucursal($request);
                $professional = ProfesionalClinico::where('sucursal_id', $branch)->whereKey($cita->profesional_id)->lockForUpdate()->firstOrFail();
                PacienteClinico::where('sucursal_id', $branch)->whereKey($cita->paciente_id)->lockForUpdate()->firstOrFail();
                if (!$this->dentroDeHorario($branch, $professional->id, $newStart, $newEnd)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['nuevo_inicio' => 'El profesional no atiende en ese horario.']);
                }
                if ($this->hayConflicto($branch, $cita->profesional_id, $cita->paciente_id, $newStart, $newEnd, $cita->id)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['nuevo_inicio' => 'El profesional o el paciente ya tienen otra cita en ese horario.']);
                }
                $changes['inicio'] = $newStart;
                $changes['fin'] = $newEnd;
            }
            $cita->update($changes);
        });
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Estado de la cita actualizado.']);
        }
        return back()->with('success', 'Estado de la cita actualizado.');
    }

    private function hayConflicto(int $branch, int $professionalId, int $patientId, Carbon $start, Carbon $end, ?int $ignoreId = null): bool
    {
        return CitaClinica::where('sucursal_id', $branch)->whereNotIn('estado', ['CANCELADA', 'ANULADA'])
            ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))
            ->where('inicio', '<', $end)->where('fin', '>', $start)
            ->where(function ($q) use ($professionalId, $patientId) {
                $q->where('profesional_id', $professionalId)->orWhere('paciente_id', $patientId);
            })->exists();
    }

    private function dentroDeHorario(int $branch, int $professionalId, Carbon $start, Carbon $end): bool
    {
        return HorarioProfesionalClinico::where('sucursal_id', $branch)->where('profesional_id', $professionalId)
            ->whereIn('dia_semana', $start->dayOfWeekIso === 7 ? [7, 0] : [$start->dayOfWeekIso])->where('activo', true)
            ->where('hora_inicio', '<=', $start->format('H:i:s'))
            ->where('hora_fin', '>=', $end->format('H:i:s'))->exists();
    }

    public function horarios(Request $request)
    {
        $branch = $this->sucursal($request);
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombres')->get();
        $filters = $request->validate([
            'q' => 'nullable|string|max:150',
            'profesional_id' => ['nullable', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)],
            'dia_semana' => 'nullable|integer|between:1,7',
            'activo' => 'nullable|in:1,0',
            'perPage' => 'nullable|integer|in:10,25,50,100',
            'vista' => 'nullable|in:table,calendar',
        ]);
        $query = HorarioProfesionalClinico::with('profesional')->where('sucursal_id', $branch);
        if (!empty($filters['profesional_id'])) $query->where('profesional_id', $filters['profesional_id']);
        if (!empty($filters['dia_semana'])) {
            $day = (int) $filters['dia_semana'];
            $query->whereIn('dia_semana', $day === 7 ? [7, 0] : [$day]);
        }
        if (isset($filters['activo']) && $filters['activo'] !== '') $query->where('activo', $filters['activo'] === '1');
        if (!empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->whereHas('profesional', function ($q) use ($search) {
                $q->where('nombres', 'ilike', "%{$search}%")
                    ->orWhere('apellidos', 'ilike', "%{$search}%")
                    ->orWhere('especialidad', 'ilike', "%{$search}%");
            });
        }
        $calendarRows = (clone $query)->orderBy('dia_semana')->orderBy('hora_inicio')
            ->with('profesional')->get();
        $calendarEvents = $calendarRows->map(fn ($slot) => [
            'id' => (string) $slot->id,
            'title' => trim(($slot->profesional?->nombres ?? '').' '.($slot->profesional?->apellidos ?? '')) ?: 'Profesional',
            'daysOfWeek' => [(int) $slot->dia_semana === 7 ? 0 : (int) $slot->dia_semana],
            'startTime' => substr((string) $slot->hora_inicio, 0, 8),
            'endTime' => substr((string) $slot->hora_fin, 0, 8),
            'backgroundColor' => $slot->activo ? '#168379' : '#8591a5',
            'borderColor' => $slot->activo ? '#168379' : '#8591a5',
            'textColor' => '#ffffff',
            'extendedProps' => [
                'especialidad' => $slot->profesional?->especialidad ?: 'Especialidad no registrada',
                'activo' => (bool) $slot->activo,
                'profesional_id' => $slot->profesional_id,
            ],
        ])->values();
        $vista = $filters['vista'] ?? 'table';
        $perPage = (int) ($filters['perPage'] ?? 10);
        $rows = $query->orderBy('profesional_id')->orderBy('dia_semana')->orderBy('hora_inicio')
            ->paginate($perPage)->withQueryString();
        return view('clinica.horarios', compact('profesionales', 'rows', 'filters', 'perPage', 'calendarRows', 'calendarEvents', 'vista'));
    }

    public function guardarHorario(Request $request)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'profesional_id' => ['required', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'dia_semana' => 'required|integer|between:1,7', 'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i|after:hora_inicio', 'activo' => 'nullable|boolean',
        ]);
        $data['activo'] = $request->has('activo') ? $request->boolean('activo') : true;
        DB::transaction(function () use ($data, $branch) {
            ProfesionalClinico::where('sucursal_id', $branch)->whereKey($data['profesional_id'])->lockForUpdate()->firstOrFail();
            $overlap = $data['activo'] && HorarioProfesionalClinico::where('sucursal_id', $branch)->where('profesional_id', $data['profesional_id'])
                ->whereIn('dia_semana', (int) $data['dia_semana'] === 7 ? [7, 0] : [(int) $data['dia_semana']])->where('activo', true)
                ->where('hora_inicio', '<', $data['hora_fin'])->where('hora_fin', '>', $data['hora_inicio'])->exists();
            if ($overlap) throw \Illuminate\Validation\ValidationException::withMessages(['hora_inicio' => 'Ese horario se cruza con otro turno del profesional.']);
            HorarioProfesionalClinico::create($data + ['sucursal_id' => $branch, 'activo' => true]);
        });
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Horario registrado.', 'redirect_url' => route('horarios-clinicos.index')]);
        }
        return back()->with('success', 'Horario registrado.');
    }

    public function actualizarHorario(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'profesional_id' => ['required', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)],
            'dia_semana' => 'required|integer|between:1,7',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i|after:hora_inicio',
            'activo' => 'nullable|boolean',
        ]);
        $data['activo'] = $request->has('activo') ? $request->boolean('activo') : true;

        DB::transaction(function () use ($data, $branch, $id) {
            $horario = HorarioProfesionalClinico::where('sucursal_id', $branch)->lockForUpdate()->findOrFail($id);
            ProfesionalClinico::where('sucursal_id', $branch)->whereKey($data['profesional_id'])->lockForUpdate()->firstOrFail();
            $overlap = $data['activo'] && HorarioProfesionalClinico::where('sucursal_id', $branch)->where('profesional_id', $data['profesional_id'])
                ->whereIn('dia_semana', (int) $data['dia_semana'] === 7 ? [7, 0] : [(int) $data['dia_semana']])->where('activo', true)->where('id', '<>', $horario->id)
                ->where('hora_inicio', '<', $data['hora_fin'])->where('hora_fin', '>', $data['hora_inicio'])->exists();
            if ($overlap) throw \Illuminate\Validation\ValidationException::withMessages(['hora_inicio' => 'Ese horario se cruza con otro turno del profesional.']);
            $horario->fill($data)->save();
        });

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Horario actualizado.', 'redirect_url' => route('horarios-clinicos.index')]);
        }
        return back()->with('success', 'Horario actualizado.');
    }

    public function eliminarHorario(Request $request, int $id)
    {
        HorarioProfesionalClinico::where('sucursal_id', $this->sucursal($request))->findOrFail($id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Horario eliminado.', 'redirect_url' => route('horarios-clinicos.index')]);
        }
        return back()->with('success', 'Horario eliminado.');
    }

    public function calendario(Request $request)
    {
        $branch = $this->sucursal($request);
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $date = now()->toDateString();
        return view('clinica.calendario', compact('servicios', 'date'));
    }

    public function eventosCalendario(Request $request)
    {
        $range = $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $from = Carbon::parse($range['start']);
        $to = Carbon::parse($range['end']);
        $events = $this->citaQuery($request)->where('inicio', '<', $to)->where('fin', '>', $from)->get()->map(fn ($c) => [
            'id' => $c->id,
            'title' => trim($c->paciente->nombres.' '.$c->paciente->apellidos),
            'start' => $c->inicio->toIso8601String(),
            'end' => $c->fin->toIso8601String(),
            'classNames' => ['cita-evento', 'cita-estado-'.strtolower($c->estado)],
            'extendedProps' => [
                'estado' => $c->estado,
                'paciente' => trim($c->paciente->nombres.' '.$c->paciente->apellidos),
                'documento' => $c->paciente->numero_documento,
                'telefono' => $c->paciente->telefono,
                'email' => $c->paciente->email,
                'profesional' => trim($c->profesional->nombres.' '.$c->profesional->apellidos),
                'especialidad' => $c->profesional->especialidad,
                'servicio' => $c->servicio->nombre,
                'duracion' => $c->servicio->duracion_minutos,
                'precio' => $c->servicio->precio,
                'motivo' => $c->motivo,
                'notas' => $c->notas,
            ],
        ]);
        return response()->json($events);
    }

    public function reporte(Request $request)
    {
        $branch = $this->sucursal($request);
        [$from, $to] = $this->rangoReporteCitas($request);
        $filters = $this->validarFiltrosReporteCitas($request);
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        return view('clinica.reporte', compact('from', 'to', 'filters', 'profesionales', 'servicios'));
    }

    public function exportarReporteCitas(Request $request, string $reporte, string $formato)
    {
        abort_unless(in_array($formato, ['pdf', 'excel'], true), 404);
        $titles = [
            'citas' => 'Agenda de citas',
            'asistencia' => 'Asistencia por estado',
            'profesionales' => 'Actividad por profesional',
            'servicios' => 'Demanda por servicio',
            'pacientes' => 'Frecuencia de atención por paciente',
        ];
        abort_unless(isset($titles[$reporte]), 404);

        [$from, $to] = $this->rangoReporteCitas($request);
        $filters = $this->validarFiltrosReporteCitas($request);
        $citas = $this->citasDelReporte($request, $from, $to, $filters)->get();
        if ($reporte === 'citas') {
            $citas = $citas->sortBy(fn ($cita) => Str::lower(trim(($cita->profesional?->nombres ?? '').' '.($cita->profesional?->apellidos ?? ''))).'|'.($cita->inicio?->format('YmdHis') ?? ''))->values();
        }
        $total = $citas->count();
        $atendidas = $citas->where('estado', 'ATENDIDA')->count();
        $resumen = "Citas: {$total} | Atendidas: {$atendidas} | Periodo: ".Carbon::parse($from)->format('d/m/Y')." al ".Carbon::parse($to)->format('d/m/Y');

        [$columns, $rows] = match ($reporte) {
            'asistencia' => $this->filasReporteAsistencia($citas),
            'profesionales' => $this->filasReporteProfesionales($citas),
            'servicios' => $this->filasReporteServicios($citas),
            'pacientes' => $this->filasReportePacientes($citas),
            default => [$this->columnasReporteCitas(), $this->filasDetalleCitasAgrupadas($citas)],
        };
        $sucursal = Sucursal::findOrFail($this->sucursal($request));
        $filename = 'REPORTE_'.Str::upper(Str::ascii(str_replace(' ', '_', $titles[$reporte])));

        if ($formato === 'excel') {
            return Excel::download(new GenericReportExport(
                $titles[$reporte], $resumen.' | Sucursal: '.$sucursal->nombrecomercial, $columns, $rows
            ), $filename.'.xlsx');
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('clinica.reporte-pdf', compact('sucursal', 'from', 'to', 'total', 'atendidas', 'resumen', 'columns', 'rows') + ['title' => $titles[$reporte]])
            ->setPaper('a4', 'landscape')->stream($filename.'.pdf');
    }

    private function columnasReporteCitas(): array
    {
        return ['N.º', 'Fecha', 'Hora', 'Paciente', 'Documento', 'Teléfono', 'Servicio', 'Profesional', 'Estado', 'Motivo'];
    }

    private function filasDetalleCitas($citas, int $startNumber = 1): array
    {
        return $citas->values()->map(fn ($cita, $index) => [
            $startNumber + $index,
            $cita->inicio?->format('d/m/Y'), $cita->inicio?->format('H:i'),
            trim(($cita->paciente?->nombres ?? '').' '.($cita->paciente?->apellidos ?? '')) ?: '—',
            $cita->paciente?->numero_documento ?? '—', $cita->paciente?->telefono ?? '—',
            $cita->servicio?->nombre ?? '—',
            trim(($cita->profesional?->nombres ?? '').' '.($cita->profesional?->apellidos ?? '')) ?: '—',
            str_replace('_', ' ', $cita->estado), $cita->motivo ?? '—',
        ])->all();
    }

    private function filasDetalleCitasAgrupadas($citas): array
    {
        $number = 1;
        return $citas->groupBy('profesional_id')->flatMap(function ($group) use (&$number) {
            $professional = $group->first()->profesional;
            $name = trim(($professional?->nombres ?? '').' '.($professional?->apellidos ?? '')) ?: 'Profesional no disponible';
            $heading = array_merge(['PROFESIONAL: '.$name], array_fill(0, count($this->columnasReporteCitas()) - 1, ''));
            $detailRows = $this->filasDetalleCitas($group, $number);
            $number += $group->count();
            return array_merge([$heading], $detailRows);
        })->values()->all();
    }

    private function filasReporteAsistencia($citas): array
    {
        $base = $citas->count();
        $rows = $citas->groupBy('estado')->map(fn ($group, $estado) => [
            str_replace('_', ' ', $estado), $group->count(), $base ? number_format($group->count() * 100 / $base, 1).'%' : '0.0%',
        ])->values()->all();
        return [['Estado', 'Cantidad de citas', 'Porcentaje del total'], $rows];
    }

    private function filasReporteProfesionales($citas): array
    {
        $rows = $citas->groupBy('profesional_id')->map(function ($group) {
            $professional = $group->first()->profesional;
            $eligible = $group->whereNotIn('estado', ['CANCELADA', 'ANULADA'])->count();
            $attended = $group->where('estado', 'ATENDIDA')->count();
            return [trim(($professional?->nombres ?? '').' '.($professional?->apellidos ?? '')) ?: 'Profesional no disponible', $group->count(), $attended, $group->where('estado', 'NO_ASISTIO')->count(), $group->where('estado', 'CANCELADA')->count(), $eligible ? number_format($attended * 100 / $eligible, 1).'%' : '0.0%'];
        })->values()->all();
        return [['Profesional', 'Citas registradas', 'Atendidas', 'No asistió', 'Canceladas', 'Tasa de asistencia'], $rows];
    }

    private function filasReporteServicios($citas): array
    {
        $rows = $citas->groupBy('servicio_id')->map(function ($group) {
            return [$group->first()->servicio?->nombre ?? 'Servicio no disponible', $group->count(), $group->where('estado', 'ATENDIDA')->count(), $group->where('estado', 'NO_ASISTIO')->count(), $group->where('estado', 'CANCELADA')->count()];
        })->values()->all();
        return [['Servicio', 'Citas registradas', 'Atendidas', 'No asistió', 'Canceladas'], $rows];
    }

    private function filasReportePacientes($citas): array
    {
        $rows = $citas->groupBy('paciente_id')->map(function ($group) {
            $patient = $group->first()->paciente;
            return [trim(($patient?->nombres ?? '').' '.($patient?->apellidos ?? '')) ?: 'Paciente no disponible', $patient?->numero_documento ?? '—', $patient?->telefono ?? '—', $group->count(), $group->where('estado', 'ATENDIDA')->count(), $group->max('inicio')?->format('d/m/Y H:i') ?? '—'];
        })->values()->all();
        return [['Paciente', 'Documento', 'Teléfono', 'Citas', 'Atendidas', 'Última cita'], $rows];
    }

    private function rangoReporteCitas(Request $request): array
    {
        $filters = $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);
        return [$filters['desde'] ?? now()->startOfMonth()->toDateString(), $filters['hasta'] ?? now()->toDateString()];
    }

    private function validarFiltrosReporteCitas(Request $request): array
    {
        $branch = $this->sucursal($request);
        return $request->validate([
            'profesional_id' => ['nullable', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)],
            'servicio_id' => ['nullable', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $branch)],
            'estado' => 'nullable|in:RESERVADA,CONFIRMADA,POSTERGADA,ATENDIDA,CANCELADA,ANULADA,NO_ASISTIO',
            'paciente' => 'nullable|string|max:150',
        ]);
    }

    private function citasDelReporte(Request $request, string $from, string $to, array $filters)
    {
        return $this->citaQuery($request)
            ->whereBetween('inicio', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when(!empty($filters['profesional_id']), fn ($query) => $query->where('profesional_id', $filters['profesional_id']))
            ->when(!empty($filters['servicio_id']), fn ($query) => $query->where('servicio_id', $filters['servicio_id']))
            ->when(!empty($filters['estado']), fn ($query) => $query->where('estado', $filters['estado']))
            ->when(!empty($filters['paciente']), function ($query) use ($filters) {
                $search = trim($filters['paciente']);
                $query->whereHas('paciente', function ($patient) use ($search) {
                    $patient->where('nombres', 'ilike', "%{$search}%")
                        ->orWhere('apellidos', 'ilike', "%{$search}%")
                        ->orWhere('numero_documento', 'ilike', "%{$search}%")
                        ->orWhere('telefono', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('inicio');
    }

    public function avisos(Request $request)
    {
        $filters = $this->validarFiltrosAvisos($request, true);
        $perPage = (int) ($filters['perPage'] ?? 10);
        $rows = $this->consultaAvisosClinicos($this->sucursal($request), $filters)
            ->paginate($perPage)->withQueryString();
        return view('clinica.avisos', compact('rows', 'filters', 'perPage'));
    }

    private function validarFiltrosAvisos(Request $request, bool $withPerPage = false): array
    {
        $rules = [
            'q' => 'nullable|string|max:150',
            'tipo' => 'nullable|in:CITA,CUMPLEMES',
            'estado' => 'nullable|in:PENDIENTE,ENVIANDO,ENVIADO,FALLIDO,INCIERTO',
        ];
        if ($withPerPage) $rules['perPage'] = 'nullable|integer|in:10,25,50,100';
        return $request->validate($rules);
    }

    private function consultaAvisosClinicos(int $sucursalId, array $filters)
    {
        $query = NotificacionClinica::with(['paciente', 'cita.servicio', 'cita.profesional'])
            ->where('sucursal_id', $sucursalId);
        if (!empty($filters['tipo'])) $query->where('tipo', $filters['tipo']);
        if (!empty($filters['estado'])) $query->where('estado', $filters['estado']);
        if (!empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(function ($q) use ($search) {
                $q->where('telefono', 'ilike', "%{$search}%")
                    ->orWhere('error', 'ilike', "%{$search}%")
                    ->orWhereHas('paciente', fn ($patient) => $patient->where('nombres', 'ilike', "%{$search}%")
                        ->orWhere('apellidos', 'ilike', "%{$search}%"));
            });
        }
        return $query->latest('fecha_evento')->latest('id');
    }

    public function exportarAvisosExcel(Request $request)
    {
        $filters = $this->validarFiltrosAvisos($request);
        $rows = $this->consultaAvisosClinicos($this->sucursal($request), $filters)->get();
        return Excel::download(new ClinicaAvisosExport($rows, $filters), 'REPORTE_AVISOS_CLINICOS.xlsx');
    }

    public function exportarAvisosPdf(Request $request)
    {
        $filters = $this->validarFiltrosAvisos($request);
        $rows = $this->consultaAvisosClinicos($this->sucursal($request), $filters)->get();
        $sucursal = Sucursal::with('empresa')->findOrFail($this->sucursal($request));
        return Pdf::loadView('clinica.avisos-pdf', compact('rows', 'filters', 'sucursal'))
            ->setPaper('a4', 'landscape')->stream('REPORTE_AVISOS_CLINICOS.pdf');
    }

    public function resolverAviso(Request $request, int $id)
    {
        $data = $request->validate(['resolucion' => 'required|in:ENTREGADO,NO_ENVIADO']);
        $branch = $this->sucursal($request);
        $notice = DB::transaction(function () use ($branch, $id, $data, $request) {
            $notice = NotificacionClinica::where('sucursal_id', $branch)->lockForUpdate()->findOrFail($id);
            $envioEstancado = $notice->estado === 'ENVIANDO' && $notice->updated_at?->lt(now()->subMinutes(2));
            abort_unless($notice->estado === 'INCIERTO' || $envioEstancado, 409, 'Solo se pueden resolver avisos inciertos o envíos detenidos.');

            $respuesta = $notice->respuesta ?? [];
            $respuesta['resolucion_manual'] = [
                'estado' => $data['resolucion'], 'usuario_id' => $request->user()->id,
                'usuario' => $request->user()->name, 'fecha' => now()->toIso8601String(),
            ];
            $notice->update([
                'estado' => $data['resolucion'] === 'ENTREGADO' ? 'ENVIADO' : 'FALLIDO',
                'respuesta' => $respuesta,
                'error' => $data['resolucion'] === 'ENTREGADO' ? null : 'Operador confirmó que WhatsApp no entregó el mensaje; se permite un reintento.',
                'enviado_at' => $data['resolucion'] === 'ENTREGADO' ? ($notice->enviado_at ?? now()) : null,
            ]);
            return $notice->fresh();
        });

        $message = $notice->estado === 'ENVIADO'
            ? 'Aviso marcado como entregado según la verificación del proveedor.'
            : 'Aviso marcado como no enviado; ahora se permite reintentar.';
        if ($request->expectsJson()) return response()->json(['success' => true, 'message' => $message]);
        return back()->with('success', $message);
    }

    public function reenviarAviso(Request $request, int $id, ClinicalReminderService $service)
    {
        $notice = NotificacionClinica::where('sucursal_id', $this->sucursal($request))->findOrFail($id);
        abort_unless(in_array($notice->estado, ['PENDIENTE', 'FALLIDO'], true), 409, 'Solo se pueden enviar manualmente avisos pendientes o rechazados por WhatsApp.');
        foreach (['token', 'phone_number_id', $notice->tipo === 'CITA' ? 'appointment_template' : 'birthday_template'] as $setting) {
            abort_if(blank(config('services.meta_whatsapp.'.$setting)), 503, 'Falta configurar WhatsApp o la plantilla correspondiente para enviar este aviso.');
        }
        $candidate = collect($service->candidates(Carbon::parse($notice->fecha_evento)))
            ->firstWhere('key', $notice->clave);
        abort_unless($candidate, 422, 'El aviso ya no está pendiente o el paciente no tiene autorización y un teléfono disponible.');
        $updated = $service->send($candidate, true);
        $message = match ($updated->estado) {
            'ENVIADO' => 'WhatsApp aceptó el recordatorio para su envío.',
            'INCIERTO' => 'No se pudo confirmar la entrega. Verifica WhatsApp antes de volver a intentarlo.',
            default => $updated->error ?: 'WhatsApp no aceptó el aviso.',
        };
        if ($request->expectsJson()) return response()->json([
            'success' => true,
            'message' => $message,
            'estado' => $updated->estado,
        ]);
        return back()->with($updated->estado === 'ENVIADO' ? 'success' : 'error', $message);
    }
}
