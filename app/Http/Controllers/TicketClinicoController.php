<?php

namespace App\Http\Controllers;

use App\Models\PacienteClinico;
use App\Models\ProfesionalClinico;
use App\Models\ServicioClinico;
use App\Models\Sucursal;
use App\Models\TicketClinico;
use App\Models\TicketClinicoDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TicketClinicoController extends Controller
{
    private function sucursal(Request $request): int
    {
        $id = $request->user()->persona?->sucursal_id;
        abort_unless($id, 403, 'Tu usuario no tiene una sucursal asignada.');
        return (int) $id;
    }

    public function index(Request $request)
    {
        $branch = $this->sucursal($request);
        $filters = $request->validate([
            'fecha' => 'nullable|date',
            'q' => 'nullable|string|max:150',
            'perPage' => 'nullable|integer|in:10,25,50,100',
        ]);
        $date = $filters['fecha'] ?? now()->toDateString();
        $query = TicketClinico::with('paciente')->where('sucursal_id', $branch)->whereDate('fecha', $date);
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
        $perPage = (int) ($filters['perPage'] ?? 20);
        $rows = $query->latest('numero')->paginate($perPage)->withQueryString();
        return view('clinica.tickets.index', compact('rows', 'date', 'search', 'perPage'));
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
        return view('clinica.tickets.create', compact('pacientes', 'servicios', 'profesionales', 'serviceOptions', 'professionalOptions'));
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
            'detalles.*.profesional_id' => ['nullable', 'integer', Rule::exists('profesional_clinico', 'id')->where('sucursal_id', $branch)->where('activo', true)->whereNull('deleted_at')],
            'detalles.*.descripcion' => 'required|string|max:255',
            'detalles.*.cantidad' => 'required|numeric|min:0.01|max:99999',
            'detalles.*.precio' => 'required|numeric|min:0|max:999999.99',
            'detalles.*.descuento_tipo' => 'required|in:PORCENTAJE,MONTO',
            'detalles.*.descuento' => 'nullable|numeric|min:0|max:999999.99',
            'detalles.*.participacion_hospital' => 'nullable|numeric|min:0|max:999999.99',
            'detalles.*.participacion_profesional' => 'nullable|numeric|min:0|max:999999.99',
        ]);

        $ticket = DB::transaction(function () use ($data, $branch, $request) {
            Sucursal::whereKey($branch)->lockForUpdate()->firstOrFail();
            $numero = ((int) DB::table('ticket_clinico')->where('sucursal_id', $branch)->max('numero')) + 1;
            $editarReparticion = $request->boolean('editar_reparticion');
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
                    'profesional_id' => $line['profesional_id'] ?? null,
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
            ]);
            foreach ($prepared as $detail) $ticket->detalles()->create($detail);
            return $ticket;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ticket registrado correctamente.',
                'redirect_url' => route('tickets.show', $ticket->id),
                'ticket_number' => $ticket->numero,
            ]);
        }

        return redirect()->route('tickets.show', $ticket->id)->with('success', 'Ticket registrado correctamente.');
    }

    public function show(Request $request, int $id)
    {
        $ticket = TicketClinico::with(['paciente', 'detalles.servicio', 'detalles.profesional'])
            ->where('sucursal_id', $this->sucursal($request))->findOrFail($id);
        return view('clinica.tickets.show', compact('ticket'));
    }
}
