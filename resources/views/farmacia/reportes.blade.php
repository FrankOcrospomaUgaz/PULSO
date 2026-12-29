@extends('layouts.app')

@section('template_title') Lotes y vencimientos | Farmacia @endsection

@section('content')
<div class="main-body farmacia-lotes-page">
    <div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content">
            <div class="card-content">
                <div class="farmacia-lotes-heading">
                    <div class="farmacia-lotes-links">
                        <a class="btn blue" href="{{ route('stockproducto.index') }}"><i class="fa-solid fa-box left"></i>Stock por producto</a>
                        <a class="btn-flat" href="{{ route('farmacia.utilidades.index') }}"><i class="fa-solid fa-chart-line left"></i>Utilidad estimada</a>
                    </div>
                </div>

                <div class="row farmacia-lotes-metrics">
                    <div class="col s12 m4"><a href="{{ route('farmacia.reportes.index', ['filtro' => 'vencidos']) }}" class="farmacia-lote-metric is-danger"><span>Vencidos con existencia</span><strong>{{ number_format($counts['vencidos']) }}</strong><small>Lotes que deben quedar bloqueados para venta</small></a></div>
                    <div class="col s12 m4"><a href="{{ route('farmacia.reportes.index', ['filtro' => 'por-vencer']) }}" class="farmacia-lote-metric is-warning"><span>Vencen en 30 días</span><strong>{{ number_format($counts['por_vencer']) }}</strong><small>Lotes que requieren revisión próxima</small></a></div>
                    <div class="col s12 m4"><a href="{{ route('farmacia.reportes.index', ['filtro' => 'stock-bajo']) }}" class="farmacia-lote-metric is-info"><span>Productos bajo mínimo</span><strong>{{ number_format($counts['stock_bajo']) }}</strong><small>Evaluado sobre el stock total del producto</small></a></div>
                </div>

                <form method="GET" action="{{ route('farmacia.reportes.index') }}" class="farmacia-lotes-filters">
                    <div class="input-field">
                        <select name="filtro" id="lotes-filter">
                            <option value="todos" @selected($filter === 'todos')>Todos los lotes</option>
                            <option value="vencidos" @selected($filter === 'vencidos')>Vencidos con existencia</option>
                            <option value="por-vencer" @selected($filter === 'por-vencer')>Vencen en 30 días</option>
                            <option value="stock-bajo" @selected($filter === 'stock-bajo')>Productos bajo mínimo</option>
                        </select>
                        <label for="lotes-filter">Vista</label>
                    </div>
                    <div class="input-field farmacia-lotes-search">
                        <input id="lotes-search" type="search" name="q" value="{{ request('q') }}" placeholder="Producto, código o lote">
                        <label for="lotes-search" class="active">Buscar</label>
                    </div>
                    <input type="hidden" name="perPage" value="{{ $perPage }}">
                    <button type="submit" class="btn blue"><i class="fa-solid fa-magnifying-glass left"></i>Buscar</button>
                    @if(request()->hasAny(['q', 'filtro']))<a class="btn-flat" href="{{ route('farmacia.reportes.index') }}">Limpiar</a>@endif
                </form>

                <div class="farmacia-lotes-table-toolbar">
                    <label for="lotes-per-page">Registros por página</label>
                    <select id="lotes-per-page" class="browser-default" onchange="const u=new URL(window.location);u.searchParams.set('perPage',this.value);u.searchParams.delete('page');window.location=u.toString();">
                        @foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>@endforeach
                    </select>
                    <span>{{ $rows->total() }} lotes</span>
                </div>

                <div class="farmacia-lotes-table-wrap">
                    <table class="highlight striped centered farmacia-lotes-table">
                        <thead class="thead-custom"><tr>
                            <th>Cód.</th><th>Producto</th><th>Laboratorio</th><th>Categoría</th>
                            <th>Lote</th><th>Existencia inicial</th><th>Existencia actual</th><th>Stock total</th>
                            <th>Ingreso al inventario</th><th>Vencimiento</th>
                            <th>Compra / proveedor</th><th>Importe compra</th><th>Stock mínimo / óptimo</th>
                        </tr></thead>
                        <tbody>
                            @forelse($rows as $item)
                                @php
                                    $expiry = $item->fechavencimiento ? \Carbon\Carbon::parse($item->fechavencimiento) : null;
                                    $entryDate = $item->fecha_ingreso ? \Carbon\Carbon::parse($item->fecha_ingreso) : null;
                                    $purchaseDate = $item->compra_fecha ? \Carbon\Carbon::parse($item->compra_fecha) : null;
                                @endphp
                                <tr>
                                    <td>{{ $item->codigo }}</td>
                                    <td class="farmacia-lote-product"><strong>{{ $item->descripcion }}</strong></td>
                                    <td>{{ $item->laboratorio ?: '—' }}</td>
                                    <td>{{ $item->categoria ?: '—' }}</td>
                                    <td><strong>{{ $item->codigo_lote ?: 'Sin lote' }}</strong></td>
                                    <td>{{ number_format((float) $item->cantidad_inicial, 2) }} {{ $item->unidad }}</td>
                                    <td><strong>{{ number_format((float) $item->stock_lote, 2) }} {{ $item->unidad }}</strong></td>
                                    <td>{{ number_format((float) ($item->stock_producto ?? 0), 2) }} {{ $item->unidad }}</td>
                                    <td>{{ $entryDate?->format('d/m/Y') ?? '—' }}</td>
                                    <td>
                                        @if($expiry)
                                            <strong>{{ $expiry->format('d/m/Y') }}</strong><br>
                                            @if($expiry->lt(today()))<span class="new badge red" data-badge-caption="Vencido"></span>
                                            @elseif($expiry->lte(today()->addDays(30)))<span class="new badge orange" data-badge-caption="Por vencer"></span>
                                            @else<span class="new badge green" data-badge-caption="Vigente"></span>@endif
                                        @else<span class="grey-text">Sin fecha</span>@endif
                                    </td>
                                    <td>
                                        @if($item->compra_numero)<strong>{{ $item->compra_numero }}</strong>@else — @endif
                                        @if($purchaseDate)<br><span class="grey-text">{{ $purchaseDate->format('d/m/Y') }}</span>@endif
                                        @if($item->proveedor)<br><span>{{ $item->proveedor }}</span>@endif
                                    </td>
                                    <td>{{ $item->importe_compra !== null ? ($item->moneda_compra ?: 'PEN').' '.number_format((float) $item->importe_compra, 2) : '—' }}</td>
                                    <td>{{ number_format((float) ($item->stockminimo ?? 0), 0) }} / {{ number_format((float) ($item->stockoptimo ?? 0), 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="13" class="center grey-text farmacia-lotes-empty">No hay lotes para mostrar con estos filtros.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="row farmacia-lotes-pagination">
                    <div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} lotes</p></div>
                    <div class="col s12 m6 right-align">{{ $rows->links() }}</div>
                </div>
                <p class="farmacia-lotes-note"><i class="fa-solid fa-circle-info"></i> El stock total es el resumen del producto. Cada fila conserva el lote, su ingreso y su vencimiento para controlar la dispensación.</p>
            </div>
        </div>
    </div></div>
</div>
<script>document.addEventListener('DOMContentLoaded',()=>{if(window.M){const select=document.getElementById('lotes-filter');if(select)M.FormSelect.init(select);}});</script>
@endsection
