@extends('adminlte::page')

@section('title', 'Crear período de pago')

@section('content_header')
    <h1>Crear período de pago</h1>
@stop

@section('content')
    <div class="card">
        <form action="{{ route('pagos-trabajadores.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="trabajador_id" class="form-label">Trabajador</label>
                        <select id="trabajador_id" name="trabajador_id" class="form-select @error('trabajador_id') is-invalid @enderror" required>
                            <option value="">Selecciona trabajador</option>
                            @foreach ($trabajadores as $trabajador)
                                <option value="{{ $trabajador->id }}" @selected(old('trabajador_id') == $trabajador->id)>{{ $trabajador->name }}</option>
                            @endforeach
                        </select>
                        @error('trabajador_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="period_start" class="form-label">Desde</label>
                        <input id="period_start" name="period_start" type="date" value="{{ old('period_start') }}"
                            class="form-control @error('period_start') is-invalid @enderror" required>
                        @error('period_start')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="period_end" class="form-label">Hasta</label>
                        <input id="period_end" name="period_end" type="date" value="{{ old('period_end') }}"
                            class="form-control @error('period_end') is-invalid @enderror" required>
                        @error('period_end')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="agreed_amount" class="form-label">Monto acordado (Bs)</label>
                        <input id="agreed_amount" name="agreed_amount" type="number" step="0.01" min="0"
                            value="{{ old('agreed_amount') }}" class="form-control @error('agreed_amount') is-invalid @enderror" required>
                        @error('agreed_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="deductions" class="form-label">Descuentos (Bs)</label>
                        <input id="deductions" name="deductions" type="number" step="0.01" min="0"
                            value="{{ old('deductions', '0.00') }}" class="form-control @error('deductions') is-invalid @enderror" required>
                        @error('deductions')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="observations" class="form-label">Observaciones</label>
                        <textarea id="observations" name="observations" rows="2"
                            class="form-control @error('observations') is-invalid @enderror">{{ old('observations') }}</textarea>
                        @error('observations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="form-text mt-3 mb-0">Cada anticipo o pago genera un egreso real. El período se registra como cuenta pendiente hasta que se pague.</p>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Crear período</button>
                <a class="btn btn-outline-secondary" href="{{ route('pagos-trabajadores.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@stop
