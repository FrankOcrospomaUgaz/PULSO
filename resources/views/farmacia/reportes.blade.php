@extends('layouts.app')

@section('template_title') Lotes y vencimientos | Farmacia @endsection

@section('content')
<style>
    .farmacia-lotes-page .farmacia-lote-card .card-content { padding: 16px 24px; }
    .farmacia-lotes-page .farmacia-lote-card .farmacia-lote-card-value {
        display: block;
        min-height: 56px;
        margin: 0;
        color: #424242;
        font-size: 3rem !important;
        font-weight: 700 !important;
        line-height: 1.15;
    }
    .farmacia-lotes-page .farmacia-lote-card-value > span { display: inline-block; }
    .farmacia-lotes-page .farmacia-lote-card-value > i {
        float: right;
        margin: 8px 2px 0 14px;
        font-size: 2.7rem;
        opacity: .8;
    }
    .farmacia-lotes-page .farmacia-lote-card .card-content p {
        margin: 7px 0 0;
        color: #424242;
        font-size: 1.02rem;
        line-height: 1.45;
    }
    .farmacia-lotes-page .farmacia-lote-card .card-content p.bold {
        margin-top: 6px;
        font-size: 1.12rem;
        line-height: 1.4;
    }
    .farmacia-lotes-page .farmacia-lote-card-link { display: block; height: 100%; }
    .farmacia-lotes-page .farmacia-lote-card { min-height: 180px; height: calc(100% - .6rem); }
    .farmacia-lotes-page .card.main-content > .card-content { padding: 8px !important; }
    .farmacia-lotes-page form.farmacia-lotes-filters {
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
    }
    @media (max-width: 700px) {
        .farmacia-lotes-page .farmacia-lote-card { min-height: 160px; }
        .farmacia-lotes-page .farmacia-lote-card .card-content { padding: 14px 18px; }
        .farmacia-lotes-page .farmacia-lote-card .farmacia-lote-card-value { min-height: 50px; font-size: 2.7rem !important; }
        .farmacia-lotes-page .farmacia-lote-card-value > i { font-size: 2.15rem; }
    }
</style>
<div class="main-body farmacia-lotes-page">
    <div class="row" style="margin-top:0"><div class="col s12">
        <div class="card main-content">
            <div class="card-content">
                <div class="row farmacia-lotes-metrics">
                    <div class="col s12 m4">
                        <a class="farmacia-lote-card-link" href="{{ route('farmacia.reportes.index', ['filtro' => 'vencidos']) }}" aria-label="Ver lotes vencidos con existencia">
                            <div class="card minicard red accent-1 farmacia-lote-card">
                                <div class="card-content grey-text text-darken-3">
                                    <span class="farmacia-lote-card-value"><span>{{ number_format($counts['vencidos']) }}</span><i class="fa-solid fa-calendar-xmark"></i></span>
                                    <p class="bold">Lotes vencidos con existencia</p>
                                    <p>Revisar y mantener bloqueados para venta</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col s12 m4">
                        <a class="farmacia-lote-card-link" href="{{ route('farmacia.reportes.index', ['filtro' => 'por-vencer']) }}" aria-label="Ver lotes que vencen en 30 días">
                            <div class="card minicard amber farmacia-lote-card">
                                <div class="card-content grey-text text-darken-3">
                                    <span class="farmacia-lote-card-value"><span>{{ number_format($counts['por_vencer']) }}</span><i class="fa-solid fa-hourglass-half"></i></span>
                                    <p class="bold">Vencen en los próximos 30 días</p>
                                    <p>Planificar su rotación y dispensación</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col s12 m4">
                        <a class="farmacia-lote-card-link" href="{{ route('farmacia.reportes.index', ['filtro' => 'stock-bajo']) }}" aria-label="Ver productos bajo stock mínimo">
                            <div class="card minicard light-blue accent-1 farmacia-lote-card">
                                <div class="card-content grey-text text-darken-3">
                                    <span class="farmacia-lote-card-value"><span>{{ number_format($counts['stock_bajo']) }}</span><i class="fa-solid fa-box-open"></i></span>
                                    <p class="bold">Productos bajo stock mínimo</p>
                                    <p>Indicador calculado sobre el stock total</p>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <form method="GET" action="{{ route('farmacia.reportes.index') }}" class="row farmacia-lotes-filters" id="farmacia-lotes-filter-form" style="margin-bottom:10px">
                    <div class="col s12">
                        <div class="col s12 m2">
                            <div class="input-field">
                                <select name="filtro" id="lotes-filter">
                                    <option value="todos" @selected($filter === 'todos')>Todos los lotes</option>
                                    <option value="vencidos" @selected($filter === 'vencidos')>Vencidos con existencia</option>
                                    <option value="por-vencer" @selected($filter === 'por-vencer')>Vencen en 30 días</option>
                                    <option value="stock-bajo" @selected($filter === 'stock-bajo')>Productos bajo mínimo</option>
                                </select>
                                <label for="lotes-filter">Vista</label>
                            </div>
                        </div>
                        <div class="col s12 m2">
                            <div class="input-field">
                                <select name="estado_vencimiento" id="lotes-expiry-status">
                                    <option value="" @selected(!request('estado_vencimiento'))>Todos</option>
                                    <option value="vencido" @selected(request('estado_vencimiento') === 'vencido')>Vencidos</option>
                                    <option value="vigente" @selected(request('estado_vencimiento') === 'vigente')>Vigentes</option>
                                </select>
                                <label for="lotes-expiry-status">Estado de vencimiento</label>
                            </div>
                        </div>
                        <div class="col s12 m2">
                            <div class="input-field">
                                <input id="lotes-expiry-from" type="date" name="vencimiento_desde" value="{{ request('vencimiento_desde') }}">
                                <label for="lotes-expiry-from" class="active">Vence desde</label>
                            </div>
                        </div>
                        <div class="col s12 m2">
                            <div class="input-field">
                                <input id="lotes-expiry-to" type="date" name="vencimiento_hasta" value="{{ request('vencimiento_hasta') }}">
                                <label for="lotes-expiry-to" class="active">Vence hasta</label>
                            </div>
                        </div>
                        <div class="col s12 m2">
                            <div class="input-field">
                                <input id="lotes-search" type="text" name="q" value="{{ request('q') }}">
                                <label for="lotes-search" @class(['active' => request()->filled('q')])>Buscar</label>
                            </div>
                        </div>
                        <div class="col s12 m2 right-align">
                            <div class="input-field">
                                <button type="submit" class="btn teal tooltipped btn-buscar" data-tooltip="Buscar" aria-label="Buscar lotes">
                                    <i class="fa-solid fa-magnifying-glass white-text"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="perPage" value="{{ $perPage }}">
                    @if(request()->hasAny(['q', 'filtro', 'estado_vencimiento', 'vencimiento_desde', 'vencimiento_hasta']))
                        <div class="col s12 right-align"><a class="btn-flat" href="{{ route('farmacia.reportes.index') }}">Limpiar filtros</a></div>
                    @endif
                </form>

                <div class="farmacia-lotes-table-toolbar">
                    <label for="lotes-per-page">Registros por página</label>
                    <select id="lotes-per-page" class="browser-default" onchange="const u=new URL(window.location);u.searchParams.set('perPage',this.value);u.searchParams.delete('page');window.location=u.toString();">
                        @foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>@endforeach
                    </select>
                    <span>{{ $rows->total() }} lotes</span>
                </div>

                <div id="tb-container">
                <div class="table-responsive farmacia-lotes-table-wrap">
                    <table id="data-table" class="highlight striped centered nowrap farmacia-lotes-table" style="width:100%">
                        <thead class="thead-custom"><tr>
                            <th class="all"></th><th>Cód.</th><th>Producto</th><th>Laboratorio</th>
                            <th>Lote</th><th>Existencia inicial</th><th>Existencia actual</th><th>Stock total</th>
                            <th>Ingreso al inventario</th><th>Compra / proveedor</th><th>Importe compra</th>
                            <th>Stock mínimo / óptimo</th><th>Categoría</th><th>Vencimiento</th>
                        </tr></thead>
                        <tbody>
                            @forelse($rows as $item)
                                @php
                                    $expiry = $item->fechavencimiento ? \Carbon\Carbon::parse($item->fechavencimiento) : null;
                                    $entryDate = $item->fecha_ingreso ? \Carbon\Carbon::parse($item->fecha_ingreso) : null;
                                    $purchaseDate = $item->compra_fecha ? \Carbon\Carbon::parse($item->compra_fecha) : null;
                                    $lotCode = $item->codigo_lote ?: 'Sin lote';
                                @endphp
                                <tr>
                                    <td class="dtr-control"></td>
                                    <td>{{ $item->codigo }}</td>
                                    <td class="farmacia-lote-product"><strong>{!! nl2br(e(wordwrap($item->descripcion, 24, "\n", true))) !!}</strong></td>
                                    <td>{{ $item->laboratorio ?: '—' }}</td>
                                    <td><strong>{!! nl2br(e(wordwrap($lotCode, 13, "\n", true))) !!}</strong></td>
                                    <td>{{ number_format((float) $item->cantidad_inicial, 2) }} {{ $item->unidad }}</td>
                                    <td><strong>{{ number_format((float) $item->stock_lote, 2) }} {{ $item->unidad }}</strong></td>
                                    <td>{{ number_format((float) ($item->stock_producto ?? 0), 2) }} {{ $item->unidad }}</td>
                                    <td>{{ $entryDate?->format('d/m/Y') ?? '—' }}</td>
                                    <td>
                                        @if($item->compra_numero)<strong>{{ $item->compra_numero }}</strong>@else — @endif
                                        @if($purchaseDate)<br><span class="grey-text">{{ $purchaseDate->format('d/m/Y') }}</span>@endif
                                        @if($item->proveedor)<br><span>{{ $item->proveedor }}</span>@endif
                                    </td>
                                    <td>{{ $item->importe_compra !== null ? ($item->moneda_compra ?: 'PEN').' '.number_format((float) $item->importe_compra, 2) : '—' }}</td>
                                    <td>{{ number_format((float) ($item->stockminimo ?? 0), 0) }} / {{ number_format((float) ($item->stockoptimo ?? 0), 0) }}</td>
                                    <td>{{ $item->categoria ?: '—' }}</td>
                                    <td>
                                        @if($expiry)
                                            <strong>{{ $expiry->format('d/m/Y') }}</strong><br>
                                            @if($expiry->lt(today()))<span class="new badge red" data-badge-caption="Vencido"></span>
                                            @elseif($expiry->lte(today()->addDays(30)))<span class="new badge orange" data-badge-caption="Por vencer"></span>
                                            @else<span class="new badge green" data-badge-caption="Vigente"></span>@endif
                                        @else<span class="grey-text">Sin fecha</span>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="14" class="center grey-text farmacia-lotes-empty">No hay lotes para mostrar con estos filtros.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="row farmacia-lotes-pagination">
                    <div class="col s12 m6"><p>Mostrando {{ $rows->firstItem() ?? 0 }} a {{ $rows->lastItem() ?? 0 }} de {{ $rows->total() }} lotes</p></div>
                    <div class="col s12 m6 right-align">{{ $rows->links() }}</div>
                </div>
                </div>
                <p class="farmacia-lotes-note"><i class="fa-solid fa-circle-info"></i> El stock total es el resumen del producto. Cada fila conserva el lote, su ingreso y su vencimiento para controlar la dispensación.</p>
            </div>
        </div>
    </div></div>
</div>
@endsection
