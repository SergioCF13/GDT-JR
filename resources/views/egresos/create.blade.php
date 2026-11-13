@extends('adminlte::page')

@section('title', 'Registrar egreso')

@section('content_header')
    <h1>Registrar egreso</h1>
@stop

@section('content')
    <div class="card">
        <form action="{{ route('egresos.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="expense_date" class="form-label">Fecha</label>
                        <input id="expense_date" type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}"
                            class="form-control @error('expense_date') is-invalid @enderror" required>
                        @error('expense_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="category" class="form-label">Categoría</label>
                        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">Selecciona una categoría</option>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="description" class="form-label">Descripción</label>
                        <input id="description" name="description" value="{{ old('description') }}"
                            class="form-control @error('description') is-invalid @enderror" maxlength="255" required>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="amount" class="form-label">Monto pagado (Bs)</label>
                        <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}"
                            class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="beneficiary" class="form-label">Proveedor o beneficiario</label>
                        <input id="beneficiary" name="beneficiary" value="{{ old('beneficiary') }}"
                            class="form-control @error('beneficiary') is-invalid @enderror" maxlength="160">
                        @error('beneficiary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="maquinaria_id" class="form-label">Maquinaria asociada</label>
                        <select id="maquinaria_id" name="maquinaria_id" class="form-select @error('maquinaria_id') is-invalid @enderror">
                            <option value="">Sin maquinaria asociada</option>
                            @foreach ($maquinarias as $maquinaria)
                                <option value="{{ $maquinaria->id }}" @selected(old('maquinaria_id') == $maquinaria->id)>{{ $maquinaria->name }}</option>
                            @endforeach
                        </select>
                        @error('maquinaria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                    <div class="col-12 col-md-6">
                        <label for="reference" class="form-label">Referencia de pago</label>
                        <input id="reference" name="reference" value="{{ old('reference') }}"
                            class="form-control @error('reference') is-invalid @enderror" maxlength="120">
                        @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="observations" class="form-label">Observaciones</label>
                        <textarea id="observations" name="observations" rows="2"
                            class="form-control @error('observations') is-invalid @enderror">{{ old('observations') }}</textarea>
                        @error('observations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="form-text mt-3 mb-0">Los egresos confirmados no se editan ni eliminan. Una corrección requiere un proceso de anulación auditable.</p>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Registrar pago</button>
                <a class="btn btn-outline-secondary" href="{{ route('egresos.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@stop
