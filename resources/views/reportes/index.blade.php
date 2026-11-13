@extends('adminlte::page')

@section('title', 'Reportes')

@section('content_header')
    <h1>Reportes en PDF</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header"><h2 class="card-title fs-5 mb-0">Filtros</h2></div>
        <div class="card-body">
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="GET" class="row g-3">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="from">Desde</label>
                    <input class="form-control" id="from" name="from" type="date" value="{{ request('from') }}">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="to">Hasta</label>
                    <input class="form-control" id="to" name="to" type="date" value="{{ request('to') }}">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="cliente_id">Cliente</label>
                    <select class="form-select" id="cliente_id" name="cliente_id">
                        <option value="">Todos</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected(request('cliente_id') == $cliente->id)>{{ $cliente->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="maquinaria_id">Maquinaria</label>
                    <select class="form-select" id="maquinaria_id" name="maquinaria_id">
                        <option value="">Todas</option>
                        @foreach ($maquinarias as $maquinaria)
                            <option value="{{ $maquinaria->id }}" @selected(request('maquinaria_id') == $maquinaria->id)>{{ $maquinaria->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="direction">Tipo de movimiento</label>
                    <select class="form-select" id="direction" name="direction">
                        <option value="">Ingresos y egresos</option>
                        <option value="ingreso" @selected(request('direction') === 'ingreso')>Ingresos cobrados</option>
                        <option value="egreso" @selected(request('direction') === 'egreso')>Egresos pagados</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="category">Categoría</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Todas</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" formaction="{{ route('reportes.financieros') }}" formmethod="GET">Descargar reporte financiero</button>
                    <button class="btn btn-outline-primary" formaction="{{ route('reportes.servicios') }}" formmethod="GET">Descargar reporte de servicios</button>
                </div>
            </form>
        </div>
    </div>
    <div class="alert alert-info" role="status">
        El reporte financiero muestra todos los ingresos y egresos efectivamente registrados (cobros de servicios, otros ingresos, gastos, pagos de compras y nómina). Los servicios y compras pendientes no son movimientos de caja y se muestran por separado en el reporte de servicios.
    </div>
@stop
