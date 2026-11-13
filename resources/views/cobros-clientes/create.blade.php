@extends('adminlte::page')

@section('title', 'Cobrar servicios por cliente')

@section('content_header')
    <h1>Cobrar varios servicios de un cliente</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('cobros-clientes.create') }}" method="GET" class="row g-3 align-items-end mb-4">
                <div class="col-md-8">
                    <label class="form-label" for="cliente_id">Cliente</label>
                    <select class="form-select" id="cliente_id" name="cliente_id" required>
                        <option value="">Seleccione un cliente</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected($clienteId === $cliente->id)>{{ $cliente->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-outline-primary" type="submit">Ver servicios pendientes</button>
                </div>
            </form>

            @if ($clienteId)
                @if ($servicios->isEmpty())
                    <div class="alert alert-info mb-0">Este cliente no tiene servicios con saldo pendiente.</div>
                @else
                    <form action="{{ route('cobros-clientes.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="cliente_id" value="{{ $clienteId }}">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Incluir</th>
                                        <th>Servicio</th>
                                        <th>Fecha</th>
                                        <th>Maquinaria</th>
                                        <th>Trabajo</th>
                                        <th class="text-end">Saldo (Bs)</th>
                                        <th class="text-end">Monto a cobrar (Bs)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($servicios as $servicio)
                                        <tr>
                                            <td>
                                                <input class="form-check-input" type="checkbox" name="selected_service_ids[]"
                                                    value="{{ $servicio->id }}" id="service-{{ $servicio->id }}"
                                                    @checked(in_array($servicio->id, old('selected_service_ids', [])))>
                                            </td>
                                            <td><label for="service-{{ $servicio->id }}">{{ $servicio->service_number }}</label></td>
                                            <td>{{ $servicio->work_date->format('d/m/Y') }}</td>
                                            <td>{{ $servicio->maquinaria->name }}</td>
                                            <td>{{ $servicio->service_type }}</td>
                                            <td class="text-end">{{ number_format((float) $servicio->balance_due, 2, ',', '.') }}</td>
                                            <td>
                                                <input class="form-control text-end" type="number" name="amounts[{{ $servicio->id }}]"
                                                    min="0.01" max="{{ $servicio->balance_due }}" step="0.01"
                                                    value="{{ old('amounts.'.$servicio->id, $servicio->balance_due) }}"
                                                    aria-label="Monto para {{ $servicio->service_number }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label" for="payment_date">Fecha de pago</label>
                                <input class="form-control" id="payment_date" type="date" name="payment_date"
                                    value="{{ old('payment_date', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="payment_method">Método de pago</label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="efectivo" @selected(old('payment_method') === 'efectivo')>Efectivo</option>
                                    <option value="transferencia" @selected(old('payment_method') === 'transferencia')>Transferencia</option>
                                    <option value="qr" @selected(old('payment_method') === 'qr')>QR</option>
                                    <option value="deposito" @selected(old('payment_method') === 'deposito')>Depósito</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="reference">Referencia (opcional)</label>
                                <input class="form-control" id="reference" name="reference" maxlength="120" value="{{ old('reference') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="observations">Observaciones (opcional)</label>
                                <textarea class="form-control" id="observations" name="observations" rows="2">{{ old('observations') }}</textarea>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button class="btn btn-success" type="submit">Registrar cobro y generar recibo PDF</button>
                                <a class="btn btn-outline-secondary" href="{{ route('cobros-clientes.index') }}">Historial de recibos</a>
                            </div>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    </div>
@stop
