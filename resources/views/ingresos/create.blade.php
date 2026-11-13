@extends('adminlte::page')

@section('title', 'Registrar ingreso')

@section('content_header')
    <h1>Registrar otro ingreso</h1>
@stop

@section('content')
    <div class="card">
        <form action="{{ route('ingresos.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="income_date" class="form-label">Fecha</label>
                        <input id="income_date" name="income_date" type="date" value="{{ old('income_date', now()->toDateString()) }}"
                            class="form-control @error('income_date') is-invalid @enderror" required>
                        @error('income_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="category" class="form-label">Categoría</label>
                        <input id="category" name="category" value="{{ old('category') }}"
                            class="form-control @error('category') is-invalid @enderror" maxlength="100" required>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="description" class="form-label">Descripción</label>
                        <input id="description" name="description" value="{{ old('description') }}"
                            class="form-control @error('description') is-invalid @enderror" maxlength="255" required>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="amount" class="form-label">Monto recibido (Bs)</label>
                        <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}"
                            class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="payer" class="form-label">Pagador</label>
                        <input id="payer" name="payer" value="{{ old('payer') }}"
                            class="form-control @error('payer') is-invalid @enderror" maxlength="160">
                        @error('payer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="payment_method" class="form-label">Método de pago</label>
                        <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                            <option value="">Selecciona el método</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="qr">QR</option>
                            <option value="deposito">Depósito</option>
                        </select>
                        @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="reference" class="form-label">Referencia de pago</label>
                        <input id="reference" name="reference" value="{{ old('reference') }}"
                            class="form-control @error('reference') is-invalid @enderror" maxlength="120">
                        @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Registrar ingreso</button>
                <a class="btn btn-outline-secondary" href="{{ route('ingresos.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@stop
