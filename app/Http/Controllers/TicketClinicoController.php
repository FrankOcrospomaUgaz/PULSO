<?php

namespace App\Http\Controllers;

use App\Models\PacienteClinico;
use App\Models\AtencionClinica;
use App\Models\CitaClinica;
use App\Models\ProfesionalClinico;
use App\Models\ServicioClinico;
use App\Models\Sucursal;
use App\Models\TicketClinico;
use App\Models\TicketClinicoDetalle;
use App\Models\Caja;
use App\Models\Tipodocumento;
use App\Models\Mediopago;
use App\Models\Banco;
use App\Models\Tarjetum;
use App\Models\Pasarelapago;
use App\Models\Billeteradigital;
use App\Models\RelTurnocaja;
use App\Models\Turno;
use App\Models\Movimiento;
use App\Models\Movventum;
use App\Models\DetMovventum;
use App\Models\Movcaja;
use App\Models\DetMovcaja;
use App\Models\Conceptopago;
use App\Models\RelParametrosucursal;
use App\Models\Igv;
use App\Models\Unidad;
use App\Models\Producto;
use App\Models\Facturador;
use App\Services\CorrelativoService;
use App\Services\CuentaCobrarpagarService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class TicketClinicoController extends Controller
{
    private function sucursal(Request $request): int
    {
        $id = $request->user()->persona?->sucursal_id;
        abort_unless($id, 403, 'Tu usuario no tiene una sucursal asignada.');
        return (int) $id;
    }

    public function autocompleteItems(Request $request)
    {
        $branch = $this->sucursal($request);
        $term = trim((string) $request->query('q', ''));

        $services = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)
            ->when($term !== '' && stripos('SERVICIO', $term) === false, fn ($query) => $query->where(function ($query) use ($term) {
                $query->where('nombre', 'ilike', "%{$term}%")
                    ->orWhere('descripcion', 'ilike', "%{$term}%")
                    ->orWhere('especialidad', 'ilike', "%{$term}%");
            }))
            ->orderBy('nombre')->limit(100)->get()
            ->map(fn ($service) => [
                'id' => $service->id,
                'tipo' => 'SERVICIO',
                'name' => $service->nombre,
                'description' => $service->descripcion,
                'price' => (float) $service->precio,
            'specialty' => $service->especialidad,
            'participacion_hospital' => (float) $service->participacion_hospital,
            'participacion_profesional' => (float) $service->participacion_profesional,
                'label' => 'SERVICIO · '.$service->nombre.' · '.$service->especialidad.' · S/ '.number_format((float) $service->precio, 2),
            ]);

        $products = DB::table('producto as p')
            ->join('rel_productosucursal as r', function ($join) use ($branch) {
                $join->on('r.producto_id', '=', 'p.id')->where('r.sucursal_id', '=', $branch);
            })
            ->whereNull('p.deleted_at')->whereNull('r.deleted_at')
            ->where('r.situacion', 'A')->whereRaw('UPPER(p.clasificacion) = ?', ['BIEN'])
            ->when($term !== '' && stripos('PRODUCTO', $term) === false, fn ($query) => $query->where(function ($query) use ($term) {
                $query->where('p.codigo', 'ilike', "%{$term}%")
                    ->orWhere('p.descripcion', 'ilike', "%{$term}%");
            }))
            ->select('p.id', 'p.codigo', 'p.descripcion')
            ->selectSub(function ($query) use ($branch) {
                $query->from('listaunidad as lu')
                    ->join('rel_listaunidadsucursal as lus', function ($join) use ($branch) {
                        $join->on('lus.listaunidad_id', '=', 'lu.id')->where('lus.sucursal_id', '=', $branch);
                    })
                    ->whereColumn('lu.producto_id', 'p.id')
                    ->whereNull('lu.deleted_at')->whereNull('lus.deleted_at')
                    ->orderBy('lu.id')->limit(1)->select('lus.precioventa');
            }, 'precio')
            ->orderBy('p.descripcion')->limit(100)->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'tipo' => 'PRODUCTO',
                'name' => $product->descripcion,
                'description' => $product->descripcion,
                'code' => $product->codigo,
                'price' => (float) ($product->precio ?? 0),
                'label' => 'PRODUCTO · '.$product->codigo.' - '.$product->descripcion.' · S/ '.number_format((float) ($product->precio ?? 0), 2),
            ]);

        return response()->json($services->concat($products)->values());
    }

    private function validateProductDetails(array $details, int $branch): void
    {
        foreach ($details as $index => $line) {
            $serviceId = $line['servicio_id'] ?? null;
            $productId = $line['producto_id'] ?? null;
            if ((bool) $serviceId === (bool) $productId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "detalles.{$index}.servicio_id" => 'Cada fila debe corresponder a un solo servicio o producto.',
                ]);
            }
            if ($productId && !DB::table('producto as p')
                ->join('rel_productosucursal as r', function ($join) use ($branch) {
                    $join->on('r.producto_id', '=', 'p.id')->where('r.sucursal_id', '=', $branch);
                })
                ->where('p.id', $productId)->whereRaw('UPPER(p.clasificacion) = ?', ['BIEN'])
                ->whereNull('p.deleted_at')->whereNull('r.deleted_at')->where('r.situacion', 'A')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "detalles.{$index}.producto_id" => 'El producto no está activo en esta sucursal.',
                ]);
            }
        }
    }

    private function guardarAtencionClinica(TicketClinico $ticket, array $prepared, array $clinicalData, int $branch, int $userId): void
    {
        $serviceDetail = collect($prepared)->first(fn ($detail) => !empty($detail['servicio_id']));
        $existing = AtencionClinica::where('ticket_id', $ticket->id)->first();
        if (!$serviceDetail && !$ticket->cita_id && !$existing) return;

        $appointment = $ticket->cita;
        $record = $existing ?? new AtencionClinica();
        $field = fn (string $name, $fallback = null) => array_key_exists($name, $clinicalData)
            ? $clinicalData[$name]
            : $fallback;
        $record->fill([
            'sucursal_id' => $branch,
            'paciente_id' => $ticket->paciente_id,
            'profesional_id' => $serviceDetail['profesional_id'] ?? $appointment?->profesional_id ?? $existing?->profesional_id,
            'servicio_id' => $serviceDetail['servicio_id'] ?? $appointment?->servicio_id ?? $existing?->servicio_id,
            'cita_id' => $ticket->cita_id,
            'ticket_id' => $ticket->id,
            'usuario_id' => $userId,
            'atendido_at' => $existing?->atendido_at ?? now(),
            'motivo_consulta' => $field('motivo_consulta', $appointment?->motivo ?? $existing?->motivo_consulta),
            'antecedentes' => $field('antecedentes', $existing?->antecedentes),
            'alergias' => $field('alergias', $existing?->alergias),
            'evaluacion' => $field('evaluacion', $existing?->evaluacion),
            'diagnostico' => $field('diagnostico', $existing?->diagnostico),
            'tratamiento' => $field('tratamiento', $existing?->tratamiento),
            'indicaciones' => $field('indicaciones', $existing?->indicaciones),
            'evolucion' => $field('evolucion', $existing?->evolucion),
            'presion_arterial' => $field('presion_arterial', $existing?->presion_arterial),
            'temperatura' => $field('temperatura', $existing?->temperatura),
            'peso' => $field('peso', $existing?->peso),
            'talla' => $field('talla', $existing?->talla),
            'frecuencia_cardiaca' => $field('frecuencia_cardiaca', $existing?->frecuencia_cardiaca),
            'saturacion_oxigeno' => $field('saturacion_oxigeno', $existing?->saturacion_oxigeno),
            'proxima_atencion_at' => $field('proxima_atencion_at', $existing?->proxima_atencion_at),
        ])->save();
    }

    public function historia(Request $request, int $paciente)
    {
        $branch = $this->sucursal($request);
        $patient = PacienteClinico::where('sucursal_id', $branch)->with('persona.personamaestro')->findOrFail($paciente);
        $timeline = $this->historiaClinicaTimeline($patient, $branch);

        return view('clinica.historia', compact('patient', 'timeline'));
    }

    private function historiaClinicaTimeline(PacienteClinico $patient, int $branch)
    {
        $appointments = CitaClinica::with(['profesional', 'servicio', 'ticket.atencionClinica', 'ticket.venta'])
            ->where('sucursal_id', $branch)->where('paciente_id', $patient->id)->get();
        $appointmentsWithoutEncounter = $appointments->reject(fn ($appointment) => $appointment->ticket?->atencionClinica);
        $encounters = AtencionClinica::with(['profesional', 'servicio', 'cita', 'ticket.detalles', 'ticket.venta'])
            ->where('sucursal_id', $branch)->where('paciente_id', $patient->id)->get();

        return $appointmentsWithoutEncounter->map(fn ($appointment) => [
            'tipo' => 'Cita', 'fecha' => $appointment->inicio,
            'estado' => str_replace('_', ' ', $appointment->estado),
            'profesional' => trim(($appointment->profesional?->nombres ?? '').' '.($appointment->profesional?->apellidos ?? '')) ?: 'No asignado',
            'servicio' => $appointment->servicio?->nombre ?? 'Servicio no disponible',
            'motivo' => $appointment->motivo, 'atencion' => null, 'ticket' => $appointment->ticket,
        ])->concat($encounters->map(function ($encounter) {
            $detailDescription = $encounter->ticket?->detalles->pluck('descripcion')->filter()->implode(', ');
            return [
                'tipo' => 'Atención clínica', 'fecha' => $encounter->atendido_at, 'estado' => 'ATENDIDA',
                'profesional' => trim(($encounter->profesional?->nombres ?? '').' '.($encounter->profesional?->apellidos ?? '')) ?: 'No asignado',
                'servicio' => $encounter->servicio?->nombre ?: ($detailDescription ?: 'Atención clínica'),
                'motivo' => $encounter->motivo_consulta, 'atencion' => $encounter, 'ticket' => $encounter->ticket,
            ];
        }))->sortByDesc('fecha')->values();
    }

    public function historiaParaTicket(Request $request, int $paciente)
    {
        $branch = $this->sucursal($request);
        $patient = PacienteClinico::where('sucursal_id', $branch)->findOrFail($paciente);
        $timeline = $this->historiaClinicaTimeline($patient, $branch);

        return response()->json([
            'html' => view('clinica.partials.historia-timeline', ['timeline' => $timeline, 'showActions' => false])->render(),
        ]);
    }

    public function index(Request $request)
    {
        $branch = $this->sucursal($request);
        $filters = $request->validate([
            'fecha' => 'nullable|date',
            'fecha_atencion' => 'nullable|date',
            'q' => 'nullable|string|max:150',
            'condicion' => 'nullable|in:Consulta externa,Urgencia,Atencion Covid,Salud Ocupacional',
            'perPage' => 'nullable|integer|in:10,25,50,100',
        ]);
        $date = $filters['fecha'] ?? now()->toDateString();
        $attentionDate = $filters['fecha_atencion'] ?? now()->toDateString();
        $query = TicketClinico::with(['paciente', 'usuario', 'venta'])
            ->where('sucursal_id', $branch)
            ->whereDate('fecha', $date)
            ->whereDate('fecha_atencion', $attentionDate);
        if (!empty($filters['condicion'])) $query->where('condicion', $filters['condicion']);
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($tickets) use ($search, $branch) {
                $tickets->whereRaw('CAST(numero AS TEXT) ILIKE ?', ["%{$search}%"])
                    ->orWhereHas('paciente', function ($patients) use ($search, $branch) {
                        $patients->where('sucursal_id', $branch)->where(function ($patient) use ($search) {
                            $patient->where('nombres', 'ilike', "%{$search}%")
                                ->orWhere('apellidos', 'ilike', "%{$search}%")
                                ->orWhere('numero_documento', 'ilike', "%{$search}%");
                        });
                    });
            });
        }
        $perPage = (int) ($filters['perPage'] ?? 10);
        $rows = $query->latest('numero')->paginate($perPage)->withQueryString();
        $condition = $filters['condicion'] ?? '';
        return view('clinica.tickets.index', compact('rows', 'date', 'attentionDate', 'search', 'perPage', 'condition'));
    }

    public function create(Request $request)
    {
        $branch = $this->sucursal($request);
        $cita = null;
        if ($request->filled('cita_id')) {
            $cita = CitaClinica::with(['paciente', 'profesional', 'servicio'])
                ->where('sucursal_id', $branch)->findOrFail($request->integer('cita_id'));
            abort_unless(in_array($cita->estado, ['RESERVADA', 'CONFIRMADA', 'POSTERGADA'], true), 422, 'Esta cita ya fue atendida o no se puede cobrar.');
        }
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('apellidos')->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('apellidos')->orderBy('nombres')->get();
        $serviceOptions = $servicios->map(fn ($service) => [
            'id' => $service->id,
            'name' => $service->nombre,
            'description' => $service->descripcion,
            'price' => (float) $service->precio,
            'specialty' => $service->especialidad,
                'participacion_hospital' => (float) $service->participacion_hospital,
                'participacion_profesional' => (float) $service->participacion_profesional,
        ])->values()->all();
        $professionalOptions = $profesionales->map(fn ($professional) => [
            'id' => $professional->id,
            'name' => trim($professional->nombres.' '.$professional->apellidos),
            'specialty' => $professional->especialidad,
        ])->values()->all();
        $turnoCajaAbierto = RelTurnocaja::with('movcajainicio')->where('sucursal_id', $branch)->where('situacion', 'A')->whereNull('fechafin')->first();
        $cajaAbiertaId = $turnoCajaAbierto?->movcajainicio?->caja_id;
        $cajas = Caja::where('sucursal_id', $branch)->where('situacion', 'A')
            ->when($cajaAbiertaId, fn ($query) => $query->whereKey($cajaAbiertaId))
            ->when(!$cajaAbiertaId, fn ($query) => $query->whereRaw('1 = 0'))
            ->orderBy('numero')->get();
        $cajaSeleccionada = $cajas->first();
        $tiposDocumento = Tipodocumento::where('tipomovimiento_id', 2)->orderBy('id')->get()
            ->filter(fn ($document) => Str::contains(Str::lower($document->nombre), ['boleta', 'ticket', 'factura']))->values();
        $defaultDocumentId = RelParametrosucursal::where('sucursal_id', $branch)->where('parametro_id', 10)->value('valor');
        $tipoDocumentoPredeterminado = $tiposDocumento->first(fn ($document) => str_contains(Str::lower($document->nombre), 'ticket'))
            ?? $tiposDocumento->firstWhere('id', $defaultDocumentId)
            ?? $tiposDocumento->first();
        $medio_pagos = Mediopago::where('situacion', true)->orderBy('orden')->get();
        $pos = Pasarelapago::where('situacion', true)->orderBy('descripcion')->get();
        $tarjetas = Tarjetum::where('situacion', true)->orderBy('descripcion')->get();
        $bancos = Banco::where('situacion', true)->orderBy('descripcion')->get();
        $billeteras = Billeteradigital::where('situacion', true)->orderBy('orden')->get();
        $editing = false;
        $ticket = null;
        $pacienteSeleccionado = $pacientes->firstWhere('id', old('paciente_id', $cita?->paciente_id));
        $patientHistoryTimeline = $pacienteSeleccionado ? $this->historiaClinicaTimeline($pacienteSeleccionado, $branch) : collect();
        return view('clinica.tickets.create', compact('pacientes', 'servicios', 'profesionales', 'serviceOptions', 'professionalOptions', 'editing', 'ticket', 'cita', 'cajas', 'cajaSeleccionada', 'tiposDocumento', 'tipoDocumentoPredeterminado', 'medio_pagos', 'pos', 'tarjetas', 'bancos', 'billeteras', 'branch', 'pacienteSeleccionado', 'patientHistoryTimeline'));
    }

    public function edit(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $ticket = TicketClinico::with(['detalles.servicio', 'detalles.producto', 'detalles.profesional', 'venta.movimiento', 'cita', 'atencionClinica'])
            ->where('sucursal_id', $branch)->findOrFail($id);
        $cita = $ticket->cita;
        $atencionClinica = $ticket->atencionClinica;
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('apellidos')->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('apellidos')->orderBy('nombres')->get();
        $serviceOptions = $servicios->map(fn ($service) => [
            'id' => $service->id, 'name' => $service->nombre, 'description' => $service->descripcion,
            'price' => (float) $service->precio, 'specialty' => $service->especialidad,
            'participacion_hospital' => (float) $service->participacion_hospital,
            'participacion_profesional' => (float) $service->participacion_profesional,
        ])->values()->all();
        $professionalOptions = $profesionales->map(fn ($professional) => ['id' => $professional->id, 'name' => trim($professional->nombres.' '.$professional->apellidos), 'specialty' => $professional->especialidad])->values()->all();
        $cajas = Caja::where('sucursal_id', $branch)->where('situacion', 'A')->orderBy('numero')->get();
        $turnoCajaAbierto = RelTurnocaja::with('movcajainicio')->where('sucursal_id', $branch)->where('situacion', 'A')->whereNull('fechafin')->first();
        $cajaSeleccionada = $cajas->firstWhere('id', $turnoCajaAbierto?->movcajainicio?->caja_id) ?? $cajas->firstWhere('id', $ticket->venta?->movcaja?->caja_id) ?? $cajas->first();
        $tiposDocumento = Tipodocumento::where('tipomovimiento_id', 2)->orderBy('id')->get()
            ->filter(fn ($document) => Str::contains(Str::lower($document->nombre), ['boleta', 'ticket', 'factura']))->values();
        $defaultDocumentId = $ticket->venta?->movimiento?->tipodocumento_id;
        $tipoDocumentoPredeterminado = $tiposDocumento->firstWhere('id', $defaultDocumentId) ?? $tiposDocumento->first();
        $medio_pagos = Mediopago::where('situacion', true)->orderBy('orden')->get();
        $pos = Pasarelapago::where('situacion', true)->orderBy('descripcion')->get();
        $tarjetas = Tarjetum::where('situacion', true)->orderBy('descripcion')->get();
        $bancos = Banco::where('situacion', true)->orderBy('descripcion')->get();
        $billeteras = Billeteradigital::where('situacion', true)->orderBy('orden')->get();
        $editing = true;
        $pacienteSeleccionado = $pacientes->firstWhere('id', $ticket->paciente_id);
        $patientHistoryTimeline = $pacienteSeleccionado ? $this->historiaClinicaTimeline($pacienteSeleccionado, $branch) : collect();
        return view('clinica.tickets.create', compact('pacientes', 'servicios', 'profesionales', 'serviceOptions', 'professionalOptions', 'editing', 'ticket', 'cita', 'atencionClinica', 'cajas', 'cajaSeleccionada', 'tiposDocumento', 'tipoDocumentoPredeterminado', 'medio_pagos', 'pos', 'tarjetas', 'bancos', 'billeteras', 'branch', 'pacienteSeleccionado', 'patientHistoryTimeline'));
    }

    public function store(Request $request)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'fecha' => 'required|date',
            'fecha_atencion' => 'required|date',
            'paciente_id' => ['required', 'integer', Rule::exists('paciente_clinico', 'id')->where('sucursal_id', $branch)->whereNull('deleted_at')],
            'cita_id' => ['nullable', 'integer', Rule::exists('cita_clinica', 'id')->where('sucursal_id', $branch)],
            'tipo_paciente' => 'required|in:Particular,Convenio',
            'condicion' => 'required|in:Consulta externa,Urgencia,Atencion Covid,Salud Ocupacional',
            'plan' => 'nullable|string|max:255',
            'atencion.motivo_consulta' => 'nullable|string|max:2000',
            'atencion.antecedentes' => 'nullable|string|max:10000',
            'atencion.alergias' => 'nullable|string|max:5000',
            'atencion.evaluacion' => 'nullable|string|max:10000',
            'atencion.diagnostico' => 'nullable|string|max:10000',
            'atencion.tratamiento' => 'nullable|string|max:10000',
            'atencion.indicaciones' => 'nullable|string|max:10000',
            'atencion.evolucion' => 'nullable|string|max:10000',
            'atencion.presion_arterial' => 'nullable|string|max:20',
            'atencion.temperatura' => 'nullable|numeric|between:25,45',
            'atencion.peso' => 'nullable|numeric|between:0,500',
            'atencion.talla' => 'nullable|numeric|between:0,300',
            'atencion.frecuencia_cardiaca' => 'nullable|integer|between:0,300',
            'atencion.saturacion_oxigeno' => 'nullable|integer|between:0,100',
            'atencion.proxima_atencion_at' => 'nullable|date',
            'editar_reparticion' => 'nullable|boolean',
            'detalles' => 'required|array|min:1|max:30',
            'detalles.*.servicio_id' => ['nullable', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)->whereNull('deleted_at')],
            'detalles.*.producto_id' => 'nullable|integer',
            'detalles.*.profesional_id' => ['nullable', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)->whereNull('deleted_at')],
            'detalles.*.descripcion' => 'required|string|max:255',
            'detalles.*.cantidad' => 'required|numeric|min:0.01|max:99999',
            'detalles.*.precio' => 'required|numeric|min:0|max:999999.99',
            'detalles.*.descuento_tipo' => 'required|in:PORCENTAJE,MONTO',
            'detalles.*.descuento' => 'nullable|numeric|min:0|max:999999.99',
            'detalles.*.participacion_hospital' => 'nullable|numeric|min:0|max:999999.99',
            'detalles.*.participacion_profesional' => 'nullable|numeric|min:0|max:999999.99',
            'caja_id' => ['required', 'integer', Rule::exists('caja', 'id')->where('sucursal_id', $branch)->where('situacion', 'A')->whereNull('deleted_at')],
            'tipodocumento_id' => ['required', 'integer', Rule::exists('tipodocumento', 'id')->where('tipomovimiento_id', 2)->whereNull('deleted_at')],
            'detalles_movimientos_json' => 'required|json',
        ]);
        $this->validateProductDetails($data['detalles'], $branch);

        $payments = json_decode($data['detalles_movimientos_json'], true);
        if (!is_array($payments)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos_json' => 'Revisa el detalle de medios de pago.']);
        }
        // Algunos formularios envían "-" para representar que no hay fecha.
        // PostgreSQL no acepta ese marcador en una columna timestamp.
        foreach ($payments as &$payment) {
            if (!is_array($payment)) {
                continue;
            }
            $fechaVencimiento = $payment['fecha_vencimiento'] ?? null;
            if ($fechaVencimiento === null || trim((string) $fechaVencimiento) === '' || trim((string) $fechaVencimiento) === '-') {
                $payment['fecha_vencimiento'] = null;
            }
        }
        unset($payment);
        $paymentValidator = validator(['payments' => $payments], [
            'payments' => 'present|array',
            'payments.*.tipo' => 'nullable|in:Pagado,Deuda',
            'payments.*.mediopago_id' => 'nullable|integer',
            'payments.*.monto' => 'required|numeric|gt:0|max:999999.99',
            'payments.*.numero' => 'nullable|string|max:100',
            'payments.*.notas' => 'nullable|string|max:255',
            'payments.*.fecha_vencimiento' => 'nullable|date',
            'payments.*.detalles' => 'nullable|array',
        ]);
        if ($paymentValidator->fails()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos_json' => 'Revisa los importes y medios de pago.']);
        }
        $deudaSinVencimiento = collect($payments)->contains(fn ($payment) =>
            strcasecmp((string) ($payment['tipo'] ?? 'Pagado'), 'Deuda') === 0
            && empty($payment['fecha_vencimiento'])
        );
        if ($deudaSinVencimiento) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos_json' => 'Indica la fecha de vencimiento de cada deuda para registrarla en cuentas por cobrar.']);
        }
        $metodosPagados = collect($payments)->filter(fn ($payment) => strcasecmp((string) ($payment['tipo'] ?? 'Pagado'), 'Deuda') !== 0);
        $metodosIds = $metodosPagados->pluck('mediopago_id')->filter()->unique();
        if ($metodosPagados->contains(fn ($payment) => empty($payment['mediopago_id']))
            || Mediopago::where('situacion', true)->whereNull('deleted_at')->whereIn('id', $metodosIds)->count() !== $metodosIds->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos_json' => 'Selecciona un medio de pago activo para cada importe pagado.']);
        }
        $paymentTotal = round(collect($payments)->sum(fn ($payment) => (float) ($payment['monto'] ?? 0)), 2);
        $ticketTotal = round(collect($data['detalles'])->sum(function ($line) {
            $base = (float) $line['cantidad'] * (float) $line['precio'];
            $discount = (float) ($line['descuento'] ?? 0);
            return max(0, $base - (($line['descuento_tipo'] ?? '') === 'PORCENTAJE' ? $base * $discount / 100 : $discount));
        }), 2);
        if ($paymentTotal < $ticketTotal) {
            $payments[] = [
                'tipo' => 'Deuda',
                'monto' => round($ticketTotal - $paymentTotal, 2),
                'mediopago_id' => null,
                'medio_pago' => '',
                'detalles' => [],
                'notas' => 'Saldo pendiente del ticket',
                'fecha_vencimiento' => null,
            ];
        } elseif ($paymentTotal > $ticketTotal) {
            // El excedente se devuelve como vuelto; en caja se registra solo
            // lo que corresponde al total de la venta.
            $vuelto = round($paymentTotal - $ticketTotal, 2);
            $montoPorAplicar = $ticketTotal;
            foreach ($payments as &$payment) {
                $montoOriginal = (float) ($payment['monto'] ?? 0);
                $montoAplicado = min($montoOriginal, $montoPorAplicar);
                $payment['monto'] = round($montoAplicado, 2);
                $montoPorAplicar = round($montoPorAplicar - $montoAplicado, 2);
                if ($montoAplicado > 0 && $vuelto > 0 && $montoOriginal > $montoAplicado) {
                    $notaVuelto = 'Vuelto entregado: S/ '.number_format($vuelto, 2, '.', '');
                    $payment['notas'] = trim(implode(' · ', array_filter([
                        $payment['notas'] ?? $payment['comentario'] ?? '',
                        $notaVuelto,
                    ])));
                    $vuelto = 0;
                }
            }
            unset($payment);
            $payments = array_values(array_filter($payments, fn ($payment) => (float) ($payment['monto'] ?? 0) > 0));
            if ($vuelto > 0 && $payments) {
                $lastPaymentIndex = array_key_last($payments);
                $notaVuelto = 'Vuelto entregado: S/ '.number_format($vuelto, 2, '.', '');
                $payments[$lastPaymentIndex]['notas'] = trim(implode(' · ', array_filter([
                    $payments[$lastPaymentIndex]['notas'] ?? $payments[$lastPaymentIndex]['comentario'] ?? '',
                    $notaVuelto,
                ])));
            }
        }

        $ticket = DB::transaction(function () use ($data, $branch, $request, $ticketTotal, $payments) {
            Sucursal::whereKey($branch)->lockForUpdate()->firstOrFail();
            $cita = null;
            if (!empty($data['cita_id'])) {
                $cita = CitaClinica::where('sucursal_id', $branch)->lockForUpdate()->findOrFail($data['cita_id']);
                if (!in_array($cita->estado, ['RESERVADA', 'CONFIRMADA', 'POSTERGADA'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['cita_id' => 'Esta cita ya fue atendida o no se puede cobrar.']);
                }
                if ((int) $cita->paciente_id !== (int) $data['paciente_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['paciente_id' => 'El paciente del ticket debe ser el mismo de la cita.']);
                }
                $incluyeServicioDeCita = collect($data['detalles'])->contains(fn ($line) =>
                    (int) ($line['servicio_id'] ?? 0) === (int) $cita->servicio_id
                    && (int) ($line['profesional_id'] ?? 0) === (int) $cita->profesional_id
                );
                if (!$incluyeServicioDeCita) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'Conserva en el ticket el servicio y profesional de la cita.']);
                }
            }
            $caja = Caja::where('sucursal_id', $branch)->where('situacion', 'A')->findOrFail($data['caja_id']);
            $turnoCaja = RelTurnocaja::with('movcajainicio')->where('sucursal_id', $branch)->where('situacion', 'A')->whereNull('fechafin')
                ->whereHas('movcajainicio', fn ($query) => $query->where('caja_id', $caja->id))->first();
            $turnoId = $turnoCaja?->movcajainicio?->turno_id;
            if (!$turnoId) {
                throw \Illuminate\Validation\ValidationException::withMessages(['caja_id' => 'La caja seleccionada no tiene un turno abierto.']);
            }
            $document = Tipodocumento::where('tipomovimiento_id', 2)->findOrFail($data['tipodocumento_id']);
            if (!Str::contains(Str::lower($document->nombre), ['boleta', 'ticket', 'factura'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['tipodocumento_id' => 'Selecciona una boleta, ticket o factura de venta.']);
            }
            $patient = PacienteClinico::where('sucursal_id', $branch)->with('persona.personamaestro')->findOrFail($data['paciente_id']);
            if ($document->abreviatura !== 'T' && !$patient->persona) {
                throw \Illuminate\Validation\ValidationException::withMessages(['paciente_id' => 'Vincula el paciente a una persona para emitir boleta o factura.']);
            }
            $customer = $patient->persona;
            $saleNumber = CorrelativoService::nextNumeroVenta($branch, $document->id, $document->abreviatura.str_pad((string) $caja->serie, 3, '0', STR_PAD_LEFT));
            $cashNumber = (string) (((int) Movimiento::where('sucursal_id', $branch)->where('tipomovimiento_id', 4)->max('numero')) + 1);
            $user = $request->user();
            $responsible = $user->persona;
            $personName = $customer ? trim($customer->nombres.' '.$customer->apellidos) : trim($patient->nombres.' '.$patient->apellidos);
            $movement = Movimiento::create([
                'numero' => $saleNumber, 'fecha' => now(), 'usuario_id' => $user->id, 'usuario' => $user->name,
                'responsable_id' => $responsible?->id, 'responsable' => trim(($responsible?->nombres ?? '').' '.($responsible?->apellidos ?? '')),
                'persona_id' => $customer?->id, 'persona' => $personName, 'comentario' => 'Ticket de atención clínica',
                'situacion' => 'A', 'tipomovimiento_id' => $document->tipomovimiento_id, 'tipodocumento_id' => $document->id, 'sucursal_id' => $branch,
            ]);
            $igvId = RelParametrosucursal::where('sucursal_id', $branch)->where('parametro_id', 8)->value('valor');
            $igv = $igvId ? (float) (Igv::find($igvId)?->porcentaje_igv ?? 0) : 0;
            $subtotal = $igv > 0 ? round($ticketTotal / (1 + $igv / 100), 2) : $ticketTotal;
            $sale = Movventum::create([
                'serie' => $document->abreviatura.str_pad((string) $caja->serie, 3, '0', STR_PAD_LEFT), 'anio' => now()->year,
                'tipo_detalle' => 'DETALLADO', 'consumo' => 'N', 'tipo_pago' => collect($payments)->contains(fn ($payment) => strcasecmp((string) ($payment['tipo'] ?? ''), 'Deuda') === 0) ? 'CREDITO' : 'CONTADO', 'estado' => 'N', 'tipo_venta' => 'MINORISTA',
                'moneda' => 'PEN', 'tipocambio' => 3.71, 'subtotal' => $subtotal, 'igv' => round($ticketTotal - $subtotal, 2), 'total' => $ticketTotal,
                'movimiento_id' => $movement->id, 'sucursal_id' => $branch, 'json_sucursal' => json_encode(Sucursal::find($branch)),
            ]);
            $numero = ((int) DB::table('ticket_clinico')->where('sucursal_id', $branch)->max('numero')) + 1;
            $editarReparticion = true;
            $prepared = [];
            $total = 0;

            foreach ($data['detalles'] as $line) {
                $quantity = (float) $line['cantidad'];
                $price = (float) $line['precio'];
                $base = round($quantity * $price, 2);
                $discount = (float) ($line['descuento'] ?? 0);
                if ($line['descuento_tipo'] === 'PORCENTAJE' && $discount > 100) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El descuento porcentual no puede superar el 100%.']);
                }
                $discountAmount = $line['descuento_tipo'] === 'PORCENTAJE' ? round($base * $discount / 100, 2) : $discount;
                if ($discountAmount > $base) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El descuento no puede superar el importe de la línea.']);
                }
                $subtotal = round($base - $discountAmount, 2);
                $hospital = $editarReparticion ? (float) ($line['participacion_hospital'] ?? 0) : $subtotal;
                $professionalShare = $editarReparticion ? (float) ($line['participacion_profesional'] ?? 0) : 0;
                if (abs(($hospital + $professionalShare) - $subtotal) > 0.01) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'La participación del hospital y el profesional debe coincidir con el subtotal de cada línea.']);
                }

                if (!empty($line['servicio_id']) && !empty($line['profesional_id'])) {
                    $service = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->findOrFail($line['servicio_id']);
                    $professional = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->findOrFail($line['profesional_id']);
                    if ($professional->especialidad && Str::lower(Str::ascii(trim($service->especialidad ?? ''))) !== Str::lower(Str::ascii(trim($professional->especialidad)))) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El servicio seleccionado no corresponde a la especialidad del profesional.']);
                    }
                }

                $prepared[] = [
                    'servicio_id' => $line['servicio_id'] ?? null,
                    'producto_id' => $line['producto_id'] ?? null,
                    'profesional_id' => !empty($line['producto_id']) ? null : ($line['profesional_id'] ?? null),
                    'descripcion' => trim($line['descripcion']),
                    'cantidad' => $quantity,
                    'precio' => $price,
                    'descuento_tipo' => $line['descuento_tipo'],
                    'descuento' => $discount,
                    'participacion_hospital' => $hospital,
                    'participacion_profesional' => $professionalShare,
                    'subtotal' => $subtotal,
                ];
                $total += $subtotal;
            }

            $ticket = TicketClinico::create([
                'sucursal_id' => $branch,
                'usuario_id' => $request->user()->id,
                'numero' => $numero,
                'fecha' => $data['fecha'],
                'fecha_atencion' => $data['fecha_atencion'],
                'paciente_id' => $data['paciente_id'],
                'cita_id' => $data['cita_id'] ?? null,
                'tipo_paciente' => $data['tipo_paciente'],
                'condicion' => $data['condicion'],
                'plan' => $data['plan'] ?? null,
                'editar_reparticion' => $editarReparticion,
                'estado' => 'REGISTRADO',
                'total' => round($total, 2),
                'movventa_id' => $sale->id,
            ]);
            foreach ($prepared as $detail) {
                $ticket->detalles()->create($detail);
                $product = !empty($detail['producto_id']) ? Producto::findOrFail($detail['producto_id']) : null;
                $unit = $product
                    ? Unidad::find($product->unidadbase_id)
                    : (Unidad::where('descripcion', 'ilike', '%servicio%')->first() ?? Unidad::first());
                if (!$unit) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'detalles' => 'No hay una unidad de medida configurada para registrar el detalle de venta.',
                    ]);
                }
                $productJson = [
                    'precio_unitario' => $detail['precio'],
                    'cantidad' => $detail['cantidad'],
                    'unidad' => $unit->descripcion,
                    'total' => $detail['subtotal'],
                    'dcto_porcentaje' => $detail['descuento_tipo'] === 'PORCENTAJE' ? $detail['descuento'] : 0,
                ];
                DetMovventum::create([
                    'tipo_detalle' => 'DETALLADO', 'movventa_id' => $sale->id, 'codigo' => $detail['servicio_id'] ? 'SRV-'.$detail['servicio_id'] : 'PROD-'.$detail['producto_id'],
                    'descripcion' => $detail['descripcion'], 'producto_id' => $detail['producto_id'],
                    'json_producto' => json_encode($productJson),
                    'unidad_id' => $unit->id, 'json_unidad' => json_encode($unit), 'igv_id' => $igvId,
                    'json_igv' => $igvId ? json_encode(Igv::find($igvId)) : null, 'cantidad' => $detail['cantidad'], 'monto' => $detail['subtotal'],
                    'dcto_porcentaje' => $detail['descuento_tipo'] === 'PORCENTAJE' ? $detail['descuento'] : 0, 'monto_original' => $detail['subtotal'],
                    'comentario' => '', 'det_categoria' => json_encode([]), 'opc_categoria' => json_encode([]), 'det_movventa_id' => null,
                    'complementos' => json_encode([]), 'sucursal_id' => $branch,
                ]);
            }
            $this->guardarAtencionClinica($ticket, $prepared, $data['atencion'] ?? [], $branch, $user->id);
            $cashMovement = Movimiento::create([
                'numero' => $cashNumber, 'fecha' => now(), 'usuario_id' => $user->id, 'usuario' => $user->name,
                'responsable_id' => $responsible?->id, 'responsable' => trim(($responsible?->nombres ?? '').' '.($responsible?->apellidos ?? '')),
                'persona_id' => $customer?->id, 'persona' => $personName, 'comentario' => 'Cobro de ticket clínico #'.$numero,
                'situacion' => 'A', 'tipomovimiento_id' => 4, 'tipodocumento_id' => 7, 'sucursal_id' => $branch, 'movimiento_id' => $movement->id,
            ]);
            $cash = Movcaja::create([
                'conceptopago_id' => 4, 'moneda' => 'PEN', 'tipocambio' => 3.71, 'total' => $ticketTotal, 'caja_id' => $caja->id,
                'caja' => $caja->numero, 'turno_id' => $turnoId, 'json_turno' => json_encode(Turno::find($turnoId)),
                'movimiento_id' => $cashMovement->id, 'sucursal_id' => $branch,
            ]);
            foreach ($payments as $payment) {
                $paymentType = $payment['tipo'] ?? 'Pagado';
                $method = !empty($payment['mediopago_id']) ? Mediopago::findOrFail($payment['mediopago_id']) : null;
                $cashDetail = DetMovcaja::create([
                    'movcaja_id' => $cash->id, 'tipo' => $paymentType, 'fechapago' => now(),
                    'fechavencimiento' => $payment['fecha_vencimiento'] ?? null, 'mediopago_id' => $method?->id,
                    'mediopago' => $method?->descripcion ?? '', 'numero' => $payment['numero'] ?? '', 'tarjeta_id' => null, 'tarjeta' => '',
                    'banco_id' => null, 'banco' => '', 'billeteradigital_id' => null, 'billeteradigital' => '', 'pos_id' => null, 'pos' => '',
                    'monto' => $payment['monto'], 'comentario' => $payment['notas'] ?? '', 'situacion' => 'A', 'sucursal_id' => $branch,
                ]);
                foreach ($payment['detalles'] ?? [] as $item) {
                    if (!is_array($item)) continue;
                    if (!empty($item['banco'])) $cashDetail->update(['banco_id' => Banco::where('descripcion', trim($item['banco']))->value('id'), 'banco' => trim($item['banco'])]);
                    if (!empty($item['tarjeta'])) {
                        $parts = explode(' - ', $item['tarjeta']);
                        $cashDetail->update(['tarjeta_id' => Tarjetum::where('descripcion', trim($parts[0]))->value('id'), 'tarjeta' => $item['tarjeta']]);
                    }
                    if (!empty($item['billetera'])) $cashDetail->update(['billeteradigital_id' => Billeteradigital::where('descripcion', trim($item['billetera']))->value('id'), 'billeteradigital' => trim($item['billetera'])]);
                    if (!empty($item['pos'])) $cashDetail->update(['pos_id' => Pasarelapago::where('descripcion', trim($item['pos']))->value('id'), 'pos' => trim($item['pos'])]);
                }
            }
            app(CuentaCobrarpagarService::class)->sincronizarDesdeMovcajaId($cash->id);
            if ($document->abreviatura !== 'T') {
                $invoiceDetails = collect($prepared)->map(fn ($detail) => [
                    'producto_id' => $detail['producto_id'],
                    'codigo' => $detail['producto_id'] ? 'PROD-'.$detail['producto_id'] : 'SRV-'.$detail['servicio_id'],
                    'descripcion' => $detail['descripcion'],
                    'cantidad' => $detail['cantidad'],
                    'unidad' => 'Unidad',
                    'precio_unitario' => $detail['precio'],
                    'total' => $detail['subtotal'],
                    'dcto_porcentaje' => $detail['descuento_tipo'] === 'PORCENTAJE' ? $detail['descuento'] : 0,
                ]);
                $invoiceResult = app(FacturadorController::class)->enviarFacturacionElectronica(
                    $sale,
                    $invoiceDetails,
                    $invoiceDetails,
                    $customer,
                    Sucursal::find($branch),
                    Facturador::where('sucursal_id', $branch)->first(),
                    $cash,
                    collect($payments),
                    false
                );
                if (($invoiceResult['success'] ?? true) === false) {
                    throw new \RuntimeException($invoiceResult['message'] ?? 'No se pudo emitir el comprobante electrónico.');
                }
            }
            if ($cita) {
                $cita->update(['estado' => 'ATENDIDA']);
            }
            return $ticket;
        });

        $citaAtendida = !empty($data['cita_id'])
            ? CitaClinica::where('sucursal_id', $branch)->find($data['cita_id'])
            : null;
        $redirectUrl = $citaAtendida
            ? route('citas.index')
            : route('tickets.index', ['fecha' => $ticket->fecha->toDateString()]);
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $citaAtendida ? 'Ticket cobrado y cita marcada como atendida.' : 'Ticket registrado correctamente.',
                'redirect_url' => $redirectUrl,
                'ticket_number' => $ticket->numero,
            ]);
        }

        return redirect()->to($redirectUrl)->with('success', $citaAtendida ? 'Ticket cobrado y cita marcada como atendida.' : 'Ticket registrado correctamente.');
    }

    public function update(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $ticket = TicketClinico::with('detalles')->where('sucursal_id', $branch)->findOrFail($id);
        $data = $request->validate([
            'fecha' => 'required|date', 'fecha_atencion' => 'required|date',
            'paciente_id' => ['required', 'integer', Rule::exists('paciente_clinico', 'id')->where('sucursal_id', $branch)->whereNull('deleted_at')],
            'tipo_paciente' => 'required|in:Particular,Convenio',
            'condicion' => 'required|in:Consulta externa,Urgencia,Atencion Covid,Salud Ocupacional',
            'plan' => 'nullable|string|max:255', 'editar_reparticion' => 'nullable|boolean',
            'atencion.motivo_consulta' => 'nullable|string|max:2000',
            'atencion.antecedentes' => 'nullable|string|max:10000',
            'atencion.alergias' => 'nullable|string|max:5000',
            'atencion.evaluacion' => 'nullable|string|max:10000',
            'atencion.diagnostico' => 'nullable|string|max:10000',
            'atencion.tratamiento' => 'nullable|string|max:10000',
            'atencion.indicaciones' => 'nullable|string|max:10000',
            'atencion.evolucion' => 'nullable|string|max:10000',
            'atencion.presion_arterial' => 'nullable|string|max:20',
            'atencion.temperatura' => 'nullable|numeric|between:25,45',
            'atencion.peso' => 'nullable|numeric|between:0,500',
            'atencion.talla' => 'nullable|numeric|between:0,300',
            'atencion.frecuencia_cardiaca' => 'nullable|integer|between:0,300',
            'atencion.saturacion_oxigeno' => 'nullable|integer|between:0,100',
            'atencion.proxima_atencion_at' => 'nullable|date',
            'detalles' => 'required|array|min:1|max:30',
            'detalles.*.servicio_id' => ['nullable', 'integer', Rule::exists('servicio_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)->whereNull('deleted_at')],
            'detalles.*.producto_id' => 'nullable|integer',
            'detalles.*.profesional_id' => ['nullable', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)->whereNull('deleted_at')],
            'detalles.*.descripcion' => 'required|string|max:255',
            'detalles.*.cantidad' => 'required|numeric|min:0.01|max:99999', 'detalles.*.precio' => 'required|numeric|min:0|max:999999.99',
            'detalles.*.descuento_tipo' => 'required|in:PORCENTAJE,MONTO', 'detalles.*.descuento' => 'nullable|numeric|min:0|max:999999.99',
            'detalles.*.participacion_hospital' => 'nullable|numeric|min:0|max:999999.99', 'detalles.*.participacion_profesional' => 'nullable|numeric|min:0|max:999999.99',
        ]);
        $this->validateProductDetails($data['detalles'], $branch);

        $userId = $request->user()->id;
        DB::transaction(function () use ($ticket, $data, $branch, $userId) {
            $prepared = [];
            $total = 0;
            foreach ($data['detalles'] as $line) {
                $quantity = (float) $line['cantidad'];
                $price = (float) $line['precio'];
                $base = round($quantity * $price, 2);
                $discount = (float) ($line['descuento'] ?? 0);
                if ($line['descuento_tipo'] === 'PORCENTAJE' && $discount > 100) throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El descuento porcentual no puede superar el 100%.']);
                $discountAmount = $line['descuento_tipo'] === 'PORCENTAJE' ? round($base * $discount / 100, 2) : $discount;
                if ($discountAmount > $base) throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El descuento no puede superar el importe de la línea.']);
                $subtotal = round($base - $discountAmount, 2);
                $hospital = (float) ($line['participacion_hospital'] ?? 0);
                $professionalShare = (float) ($line['participacion_profesional'] ?? 0);
                if (abs(($hospital + $professionalShare) - $subtotal) > 0.01) throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'La participación del hospital y el profesional debe coincidir con el subtotal de cada línea.']);
                if (!empty($line['servicio_id']) && !empty($line['profesional_id'])) {
                    $service = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->findOrFail($line['servicio_id']);
                    $professional = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->findOrFail($line['profesional_id']);
                    if ($professional->especialidad && Str::lower(Str::ascii(trim($service->especialidad ?? ''))) !== Str::lower(Str::ascii(trim($professional->especialidad)))) throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El servicio seleccionado no corresponde a la especialidad del profesional.']);
                }
                $prepared[] = ['servicio_id' => $line['servicio_id'] ?? null, 'producto_id' => $line['producto_id'] ?? null, 'profesional_id' => !empty($line['producto_id']) ? null : ($line['profesional_id'] ?? null), 'descripcion' => trim($line['descripcion']), 'cantidad' => $quantity, 'precio' => $price, 'descuento_tipo' => $line['descuento_tipo'], 'descuento' => $discount, 'participacion_hospital' => $hospital, 'participacion_profesional' => $professionalShare, 'subtotal' => $subtotal];
                $total += $subtotal;
            }
            $ticket->update(['usuario_id' => $userId, 'fecha' => $data['fecha'], 'fecha_atencion' => $data['fecha_atencion'], 'paciente_id' => $data['paciente_id'], 'tipo_paciente' => $data['tipo_paciente'], 'condicion' => $data['condicion'], 'plan' => $data['plan'] ?? null, 'editar_reparticion' => true, 'total' => round($total, 2)]);
            $ticket->detalles()->delete();
            foreach ($prepared as $detail) $ticket->detalles()->create($detail);
            $ticket->refresh();
            $this->guardarAtencionClinica($ticket, $prepared, $data['atencion'] ?? [], $branch, $userId);
        });

        return response()->json(['success' => true, 'message' => 'Ticket actualizado correctamente.', 'redirect_url' => route('tickets.index', ['fecha' => $data['fecha']])]);
    }

    public function destroy(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $ticket = TicketClinico::where('sucursal_id', $branch)->findOrFail($id);
        $date = $ticket->fecha->toDateString();

        DB::transaction(function () use ($ticket) {
            $ticket->detalles()->delete();
            $ticket->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'El ticket fue eliminado correctamente.',
            'redirect_url' => route('tickets.index', ['fecha' => $date]),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $ticket = TicketClinico::with(['sucursal', 'paciente', 'detalles.servicio', 'detalles.producto', 'detalles.profesional'])
            ->where('sucursal_id', $this->sucursal($request))->findOrFail($id);
        return view('clinica.tickets.show', compact('ticket'));
    }

    public function pdf(Request $request, int $id)
    {
        $ticket = TicketClinico::with([
            'sucursal.empresa',
            'paciente',
            'usuario',
            'detalles.servicio',
            'detalles.producto',
            'detalles.profesional',
        ])->where('sucursal_id', $this->sucursal($request))->findOrFail($id);

        return Pdf::loadView('clinica.tickets.pdf', compact('ticket'))
            ->setPaper('a4', 'landscape')
            ->stream('ticket-atencion-'.$ticket->numero.'.pdf');
    }
}
