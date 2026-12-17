<?php

namespace App\Http\Controllers;

use App\Models\PacienteClinico;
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
use App\Models\Facturador;
use App\Services\CorrelativoService;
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
            ->when($term !== '', fn ($query) => $query->where(function ($query) use ($term) {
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
                'label' => 'SERVICIO · '.$service->nombre.' · '.$service->especialidad.' · S/ '.number_format((float) $service->precio, 2),
            ]);

        $products = DB::table('producto as p')
            ->join('rel_productosucursal as r', function ($join) use ($branch) {
                $join->on('r.producto_id', '=', 'p.id')->where('r.sucursal_id', '=', $branch);
            })
            ->whereNull('p.deleted_at')->whereNull('r.deleted_at')
            ->where('r.situacion', 'A')->whereRaw('UPPER(p.clasificacion) = ?', ['BIEN'])
            ->when($term !== '', fn ($query) => $query->where(function ($query) use ($term) {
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

    public function index(Request $request)
    {
        $branch = $this->sucursal($request);
        $filters = $request->validate([
            'fecha' => 'nullable|date',
            'q' => 'nullable|string|max:150',
            'condicion' => 'nullable|in:Consulta externa,Urgencia,Atencion Covid,Salud Ocupacional',
            'perPage' => 'nullable|integer|in:10,25,50,100',
        ]);
        $date = $filters['fecha'] ?? now()->toDateString();
        $query = TicketClinico::with(['paciente', 'usuario'])->where('sucursal_id', $branch)->whereDate('fecha', $date);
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
        return view('clinica.tickets.index', compact('rows', 'date', 'search', 'perPage', 'condition'));
    }

    public function create(Request $request)
    {
        $branch = $this->sucursal($request);
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('apellidos')->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('apellidos')->orderBy('nombres')->get();
        $serviceOptions = $servicios->map(fn ($service) => [
            'id' => $service->id,
            'name' => $service->nombre,
            'description' => $service->descripcion,
            'price' => (float) $service->precio,
            'specialty' => $service->especialidad,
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
        return view('clinica.tickets.create', compact('pacientes', 'servicios', 'profesionales', 'serviceOptions', 'professionalOptions', 'editing', 'ticket', 'cajas', 'cajaSeleccionada', 'tiposDocumento', 'tipoDocumentoPredeterminado', 'medio_pagos', 'pos', 'tarjetas', 'bancos', 'billeteras', 'branch'));
    }

    public function edit(Request $request, int $id)
    {
        $branch = $this->sucursal($request);
        $ticket = TicketClinico::with(['detalles.servicio', 'detalles.producto', 'detalles.profesional', 'venta.movimiento'])
            ->where('sucursal_id', $branch)->findOrFail($id);
        $pacientes = PacienteClinico::where('sucursal_id', $branch)->orderBy('apellidos')->orderBy('nombres')->get();
        $servicios = ServicioClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('nombre')->get();
        $profesionales = ProfesionalClinico::where('sucursal_id', $branch)->where('activo', true)->orderBy('apellidos')->orderBy('nombres')->get();
        $serviceOptions = $servicios->map(fn ($service) => ['id' => $service->id, 'name' => $service->nombre, 'description' => $service->descripcion, 'price' => (float) $service->precio, 'specialty' => $service->especialidad])->values()->all();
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
        return view('clinica.tickets.create', compact('pacientes', 'servicios', 'profesionales', 'serviceOptions', 'professionalOptions', 'editing', 'ticket', 'cajas', 'cajaSeleccionada', 'tiposDocumento', 'tipoDocumentoPredeterminado', 'medio_pagos', 'pos', 'tarjetas', 'bancos', 'billeteras', 'branch'));
    }

    public function store(Request $request)
    {
        $branch = $this->sucursal($request);
        $data = $request->validate([
            'fecha' => 'required|date',
            'fecha_atencion' => 'required|date',
            'paciente_id' => ['required', 'integer', Rule::exists('paciente_clinico', 'id')->where('sucursal_id', $branch)->whereNull('deleted_at')],
            'tipo_paciente' => 'required|in:Particular,Convenio',
            'condicion' => 'required|in:Consulta externa,Urgencia,Atencion Covid,Salud Ocupacional',
            'plan' => 'nullable|string|max:255',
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
        if (!is_array($payments) || count($payments) < 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos_json' => 'Agrega al menos un medio de pago.']);
        }
        $paymentValidator = validator(['payments' => $payments], [
            'payments' => 'required|array|min:1',
            'payments.*.mediopago_id' => ['required', 'integer', Rule::exists('mediopago', 'id')->where('situacion', true)->whereNull('deleted_at')],
            'payments.*.monto' => 'required|numeric|gt:0|max:999999.99',
            'payments.*.numero' => 'nullable|string|max:100',
            'payments.*.notas' => 'nullable|string|max:255',
            'payments.*.detalles' => 'nullable|array',
        ]);
        if ($paymentValidator->fails()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos_json' => 'Revisa los importes y medios de pago.']);
        }
        $paymentTotal = round(collect($payments)->sum(fn ($payment) => (float) ($payment['monto'] ?? 0)), 2);
        $ticketTotal = round(collect($data['detalles'])->sum(function ($line) {
            $base = (float) $line['cantidad'] * (float) $line['precio'];
            $discount = (float) ($line['descuento'] ?? 0);
            return max(0, $base - (($line['descuento_tipo'] ?? '') === 'PORCENTAJE' ? $base * $discount / 100 : $discount));
        }), 2);
        if (abs($paymentTotal - $ticketTotal) > 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages(['detalles_movimientos' => 'La suma de los medios de pago debe coincidir con el total del ticket.']);
        }

        $ticket = DB::transaction(function () use ($data, $branch, $request, $ticketTotal, $payments) {
            Sucursal::whereKey($branch)->lockForUpdate()->firstOrFail();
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
                'tipo_detalle' => 'DETALLADO', 'consumo' => 'N', 'tipo_pago' => 'CONTADO', 'estado' => 'N', 'tipo_venta' => 'MINORISTA',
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
                    if (Str::lower(Str::ascii(trim($service->especialidad ?? ''))) !== Str::lower(Str::ascii(trim($professional->especialidad)))) {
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
                DetMovventum::create([
                    'tipo_detalle' => 'DETALLADO', 'movventa_id' => $sale->id, 'codigo' => $detail['servicio_id'] ? 'SRV-'.$detail['servicio_id'] : 'PROD-'.$detail['producto_id'],
                    'descripcion' => $detail['descripcion'], 'producto_id' => $detail['producto_id'],
                    'json_producto' => json_encode(['precio_unitario' => $detail['precio'], 'cantidad' => $detail['cantidad'], 'unidad' => 'Unidad', 'total' => $detail['subtotal'], 'dcto_porcentaje' => $detail['descuento_tipo'] === 'PORCENTAJE' ? $detail['descuento'] : 0]),
                    'unidad_id' => Unidad::where('descripcion', 'Unidad')->value('id'), 'json_unidad' => null, 'igv_id' => $igvId,
                    'json_igv' => $igvId ? json_encode(Igv::find($igvId)) : null, 'cantidad' => $detail['cantidad'], 'monto' => $detail['subtotal'],
                    'dcto_porcentaje' => $detail['descuento_tipo'] === 'PORCENTAJE' ? $detail['descuento'] : 0, 'monto_original' => $detail['subtotal'],
                    'comentario' => '', 'det_categoria' => json_encode([]), 'opc_categoria' => json_encode([]), 'det_movventa_id' => null,
                    'complementos' => json_encode([]), 'sucursal_id' => $branch,
                ]);
            }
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
                $method = Mediopago::findOrFail($payment['mediopago_id']);
                $cashDetail = DetMovcaja::create([
                    'movcaja_id' => $cash->id, 'tipo' => 'Pagado', 'fechapago' => now(), 'mediopago_id' => $method->id,
                    'mediopago' => $method->descripcion, 'numero' => $payment['numero'] ?? '', 'tarjeta_id' => null, 'tarjeta' => '',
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
            return $ticket;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ticket registrado correctamente.',
                'redirect_url' => route('tickets.index', ['fecha' => $ticket->fecha->toDateString()]),
                'ticket_number' => $ticket->numero,
            ]);
        }

        return redirect()->route('tickets.index', ['fecha' => $ticket->fecha->toDateString()])->with('success', 'Ticket registrado correctamente.');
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
                    if (Str::lower(Str::ascii(trim($service->especialidad ?? ''))) !== Str::lower(Str::ascii(trim($professional->especialidad)))) throw \Illuminate\Validation\ValidationException::withMessages(['detalles' => 'El servicio seleccionado no corresponde a la especialidad del profesional.']);
                }
                $prepared[] = ['servicio_id' => $line['servicio_id'] ?? null, 'producto_id' => $line['producto_id'] ?? null, 'profesional_id' => !empty($line['producto_id']) ? null : ($line['profesional_id'] ?? null), 'descripcion' => trim($line['descripcion']), 'cantidad' => $quantity, 'precio' => $price, 'descuento_tipo' => $line['descuento_tipo'], 'descuento' => $discount, 'participacion_hospital' => $hospital, 'participacion_profesional' => $professionalShare, 'subtotal' => $subtotal];
                $total += $subtotal;
            }
            $ticket->update(['usuario_id' => $userId, 'fecha' => $data['fecha'], 'fecha_atencion' => $data['fecha_atencion'], 'paciente_id' => $data['paciente_id'], 'tipo_paciente' => $data['tipo_paciente'], 'condicion' => $data['condicion'], 'plan' => $data['plan'] ?? null, 'editar_reparticion' => true, 'total' => round($total, 2)]);
            $ticket->detalles()->delete();
            foreach ($prepared as $detail) $ticket->detalles()->create($detail);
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
