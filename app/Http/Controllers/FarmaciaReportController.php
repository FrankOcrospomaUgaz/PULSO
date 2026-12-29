<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FarmaciaReportController extends Controller
{
    private function branchId(): int
    {
        $branch = Persona::whereKey(Auth::user()?->persona_id)->value('sucursal_id');
        abort_unless($branch, 403, 'Tu usuario no tiene una sucursal asignada.');

        return (int) $branch;
    }

    public function index(Request $request)
    {
        $branch = $this->branchId();
        $dates = $request->validate([
            'vencimiento_desde' => 'nullable|date',
            'vencimiento_hasta' => 'nullable|date|after_or_equal:vencimiento_desde',
            'estado_vencimiento' => 'nullable|in:vencido,vigente',
        ]);
        $filter = $request->query('filtro', 'todos');
        abort_unless(in_array($filter, ['todos', 'por-vencer', 'vencidos', 'stock-bajo'], true), 422);
        $perPage = (int) $request->query('perPage', 10);
        abort_unless(in_array($perPage, [10, 25, 50, 100], true), 422);
        $hoy = now()->toDateString();
        $limite = now()->addDays(30)->toDateString();

        $query = DB::table('lote_producto as lote')
            ->join('producto as producto', 'producto.id', '=', 'lote.producto_id')
            ->leftJoin('marca as laboratorio', 'laboratorio.id', '=', 'producto.marca_id')
            ->leftJoin('categoria as categoria', 'categoria.id', '=', 'producto.categoria_id')
            ->leftJoin('rel_productosucursal as rel', function ($join) use ($branch) {
                $join->on('rel.producto_id', '=', 'lote.producto_id')
                    ->where('rel.sucursal_id', '=', $branch)->whereNull('rel.deleted_at');
            })
            ->leftJoin('stockproducto as stock', function ($join) use ($branch) {
                $join->on('stock.producto_id', '=', 'lote.producto_id')
                    ->where('stock.sucursal_id', '=', $branch)->whereNull('stock.deleted_at');
            })
            ->leftJoin('unidad as unidad', 'unidad.id', '=', 'lote.unidadbase_id')
            ->leftJoin('det_movcompra as compra_detalle', function ($join) {
                $join->on('compra_detalle.id', '=', 'lote.det_movcompra_id')->whereNull('compra_detalle.deleted_at');
            })
            ->leftJoin('movcompra as compra', function ($join) {
                $join->on('compra.id', '=', 'compra_detalle.movcompra_id')->whereNull('compra.deleted_at');
            })
            ->leftJoin('movimiento as movimiento_compra', function ($join) {
                $join->on('movimiento_compra.id', '=', 'compra.movimiento_id')->whereNull('movimiento_compra.deleted_at');
            })
            ->where('lote.sucursal_id', $branch)->whereNull('lote.deleted_at')->where('lote.situacion', 'A')->whereNull('producto.deleted_at')
            ->select([
                'lote.id', 'lote.producto_id', 'lote.codigo_lote', 'lote.cantidad_inicial',
                'lote.cantidad_disponible as stock_lote', 'stock.stockbase as stock_producto',
                'producto.codigo', 'producto.descripcion', 'laboratorio.descripcion as laboratorio',
                'categoria.descripcion as categoria', 'unidad.descripcion as unidad',
                'lote.fecha_vencimiento as fechavencimiento', 'lote.fecha_ingreso',
                'rel.stockminimo', 'rel.stockmaximo', 'rel.stockoptimo',
                'compra.moneda as moneda_compra', 'compra_detalle.monto as importe_compra',
                'movimiento_compra.numero as compra_numero', 'movimiento_compra.fecha as compra_fecha',
                'movimiento_compra.persona as proveedor',
            ])->where('lote.cantidad_disponible', '>', 0);

        if ($filter === 'por-vencer') $query->whereBetween('lote.fecha_vencimiento', [$hoy, $limite]);
        if ($filter === 'vencidos') $query->where('lote.fecha_vencimiento', '<', $hoy);
        if ($filter === 'stock-bajo') $query->whereRaw('COALESCE(rel.stockminimo, 0) > 0 AND COALESCE(stock.stockbase, 0) <= rel.stockminimo');
        if (($dates['estado_vencimiento'] ?? null) === 'vencido') $query->whereNotNull('lote.fecha_vencimiento')->whereDate('lote.fecha_vencimiento', '<', $hoy);
        if (($dates['estado_vencimiento'] ?? null) === 'vigente') $query->whereNotNull('lote.fecha_vencimiento')->whereDate('lote.fecha_vencimiento', '>=', $hoy);
        if (!empty($dates['vencimiento_desde'])) $query->whereDate('lote.fecha_vencimiento', '>=', $dates['vencimiento_desde']);
        if (!empty($dates['vencimiento_hasta'])) $query->whereDate('lote.fecha_vencimiento', '<=', $dates['vencimiento_hasta']);
        if ($request->filled('q')) $query->where(function ($q) use ($request) {
            $term = '%'.mb_strtolower(trim($request->query('q'))).'%';
            $q->whereRaw('LOWER(producto.descripcion) LIKE ?', [$term])
                ->orWhereRaw('LOWER(producto.codigo) LIKE ?', [$term])
                ->orWhereRaw('LOWER(COALESCE(lote.codigo_lote, \'\')) LIKE ?', [$term]);
        });

        $rows = $query->orderBy('lote.fecha_vencimiento')->orderBy('producto.descripcion')->paginate($perPage)->withQueryString();
        $counts = [
            'vencidos' => DB::table('lote_producto')->where('sucursal_id', $branch)->where('situacion', 'A')->whereNull('deleted_at')->where('cantidad_disponible', '>', 0)->whereDate('fecha_vencimiento', '<', $hoy)->count(),
            'por_vencer' => DB::table('lote_producto')->where('sucursal_id', $branch)->where('situacion', 'A')->whereNull('deleted_at')->where('cantidad_disponible', '>', 0)->whereBetween('fecha_vencimiento', [$hoy, $limite])->count(),
            'stock_bajo' => DB::table('stockproducto as s')->join('rel_productosucursal as r', function ($join) use ($branch) { $join->on('r.producto_id', '=', 's.producto_id')->where('r.sucursal_id', '=', $branch)->whereNull('r.deleted_at'); })->where('s.sucursal_id', $branch)->whereNull('s.deleted_at')->whereRaw('COALESCE(r.stockminimo, 0) > 0 AND s.stockbase <= r.stockminimo')->distinct('s.producto_id')->count('s.producto_id'),
        ];

        return view('farmacia.reportes', compact('rows', 'counts', 'filter', 'perPage'));
    }

    public function utilidades(Request $request)
    {
        $branch = $this->branchId();
        $data = $request->validate(['desde' => 'nullable|date', 'hasta' => 'nullable|date|after_or_equal:desde']);
        $from = $data['desde'] ?? now()->startOfMonth()->toDateString();
        $to = $data['hasta'] ?? now()->toDateString();

        $conversiones = DB::table('listaunidad')
            ->whereNull('deleted_at')
            ->select('producto_id', 'unidad_id', 'unidadbase_id')
            ->selectRaw('MAX(formula) as factor')
            ->groupBy('producto_id', 'unidad_id', 'unidadbase_id');

        $costs = DB::table('det_movcompra as dc')
            ->join('movcompra as mc', 'mc.id', '=', 'dc.movcompra_id')
            ->join('movimiento as purchase_move', 'purchase_move.id', '=', 'mc.movimiento_id')
            ->join('producto as purchase_product', 'purchase_product.id', '=', 'dc.producto_id')
            ->leftJoinSub($conversiones, 'purchase_unit', function ($join) {
                $join->on('purchase_unit.producto_id', '=', 'dc.producto_id')
                    ->on('purchase_unit.unidad_id', '=', 'dc.unidad_id')
                    ->on('purchase_unit.unidadbase_id', '=', 'purchase_product.unidadbase_id');
            })
            ->where('dc.sucursal_id', $branch)->whereNull('dc.deleted_at')->whereNull('mc.deleted_at')
            ->where('mc.afecta_kardex', 'S')->where('purchase_move.situacion', 'A')->whereDate('purchase_move.fecha', '<=', $to)
            ->whereNotNull('dc.producto_id')
            ->where(function ($query) {
                $query->whereColumn('dc.unidad_id', 'purchase_product.unidadbase_id')
                    ->orWhereRaw('purchase_unit.factor > 0');
            })
            ->select('dc.producto_id')
            ->selectRaw("SUM(dc.monto * CASE WHEN mc.moneda = 'USD' THEN COALESCE(mc.tipocambio, 1) ELSE 1 END) / NULLIF(SUM(dc.cantidad * CASE WHEN dc.unidad_id = purchase_product.unidadbase_id THEN 1 ELSE purchase_unit.factor END), 0) as costo_unitario_promedio")
            ->groupBy('dc.producto_id');

        $rows = DB::table('det_movventa as dv')
            ->join('movventa as mv', 'mv.id', '=', 'dv.movventa_id')
            ->join('movimiento as sale_move', 'sale_move.id', '=', 'mv.movimiento_id')
            ->join('producto as p', 'p.id', '=', 'dv.producto_id')
            ->leftJoinSub($conversiones, 'sale_unit', function ($join) {
                $join->on('sale_unit.producto_id', '=', 'dv.producto_id')
                    ->on('sale_unit.unidad_id', '=', 'dv.unidad_id')
                    ->on('sale_unit.unidadbase_id', '=', 'p.unidadbase_id');
            })
            ->leftJoinSub($costs, 'costos', fn ($join) => $join->on('costos.producto_id', '=', 'dv.producto_id'))
            ->where('mv.sucursal_id', $branch)->where('dv.sucursal_id', $branch)
            ->whereNull('mv.deleted_at')->whereNull('dv.deleted_at')->whereNull('p.deleted_at')
            ->where('sale_move.situacion', 'A')->whereBetween('sale_move.fecha', [$from.' 00:00:00', $to.' 23:59:59'])
            ->whereNotNull('dv.producto_id')->select('dv.producto_id', 'p.codigo', 'p.descripcion')
            ->selectRaw('SUM(dv.cantidad * CASE WHEN dv.unidad_id = p.unidadbase_id THEN 1 ELSE COALESCE(sale_unit.factor, 0) END) as unidades_vendidas')
            ->selectRaw('SUM(dv.cantidad * CASE WHEN dv.unidad_id IS DISTINCT FROM p.unidadbase_id AND COALESCE(sale_unit.factor, 0) <= 0 THEN 1 ELSE 0 END) as unidades_sin_conversion')
            ->selectRaw("SUM(dv.monto * (1 - LEAST(GREATEST(COALESCE(dv.dcto_porcentaje, 0), 0), 100) / 100) * CASE WHEN mv.moneda = 'USD' THEN COALESCE(mv.tipocambio, 1) ELSE 1 END) as ventas_pen")
            ->selectRaw('MAX(costos.costo_unitario_promedio) as costo_unitario_promedio')
            ->selectRaw('SUM(dv.cantidad * CASE WHEN dv.unidad_id = p.unidadbase_id THEN 1 ELSE COALESCE(sale_unit.factor, 0) END * COALESCE(costos.costo_unitario_promedio, 0)) as costo_estimado_pen')
            ->groupBy('dv.producto_id', 'p.codigo', 'p.descripcion')->orderBy('p.descripcion')->get()
            ->map(function ($row) {
                $row->sin_costo = $row->costo_unitario_promedio === null || (float) $row->unidades_sin_conversion > 0;
                $row->utilidad_estimada_pen = $row->sin_costo ? null : (float) $row->ventas_pen - (float) $row->costo_estimado_pen;
                return $row;
            });

        $totalVentas = $rows->sum('ventas_pen');
        $totalCosto = $rows->where('sin_costo', false)->sum('costo_estimado_pen');
        $totalUtilidad = $rows->where('sin_costo', false)->sum('utilidad_estimada_pen');
        $sinCosto = $rows->where('sin_costo', true)->count();
        return view('farmacia.utilidades', compact('rows', 'from', 'to', 'totalVentas', 'totalCosto', 'totalUtilidad', 'sinCosto'));
    }
}
