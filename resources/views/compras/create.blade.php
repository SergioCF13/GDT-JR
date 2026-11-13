@extends('adminlte::page')

@section('title', 'Registrar compra')

@section('content_header')
    <h1>Registrar compra</h1>
@stop

@section('content')
    <div class="card">
        <form action="{{ route('compras.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="proveedor_id" class="form-label">Proveedor</label>
                        <select id="proveedor_id" name="proveedor_id" class="form-select @error('proveedor_id') is-invalid @enderror" required>
                            <option value="">Selecciona proveedor</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}" @selected(old('proveedor_id') == $proveedor->id)>{{ $proveedor->name }}</option>
                            @endforeach
                        </select>
                        @error('proveedor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                        <label for="purchase_date" class="form-label">Fecha de compra</label>
                        <input id="purchase_date" name="purchase_date" type="date" value="{{ old('purchase_date', now()->toDateString()) }}"
                            class="form-control @error('purchase_date') is-invalid @enderror" required>
                        @error('purchase_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="item_name" class="form-label">Repuesto o accesorio</label>
                        <input id="item_name" name="item_name" value="{{ old('item_name') }}"
                            class="form-control @error('item_name') is-invalid @enderror" maxlength="160" required>
                        @error('item_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="quantity" class="form-label">Cantidad</label>
                        <input id="quantity" name="quantity" type="number" step="0.001" min="0.001" value="{{ old('quantity') }}"
                            class="form-control @error('quantity') is-invalid @enderror" required>
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="unit_price" class="form-label">Precio unitario (Bs)</label>
                        <input id="unit_price" name="unit_price" type="number" step="0.01" min="0.01" value="{{ old('unit_price') }}"
                            class="form-control @error('unit_price') is-invalid @enderror" required>
                        @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="description" class="form-label">Descripción</label>
                        <input id="description" name="description" value="{{ old('description') }}"
                            class="form-control @error('description') is-invalid @enderror" maxlength="5000">
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="observations" class="form-label">Observaciones</label>
                        <textarea id="observations" name="observations" rows="2"
                            class="form-control @error('observations') is-invalid @enderror">{{ old('observations') }}</textarea>
                        @error('observations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="form-text mt-3 mb-0">La compra genera una cuenta por pagar. El egreso de caja se registra en cada pago o abono.</p>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Registrar compra</button>
                <a class="btn btn-outline-secondary" href="{{ route('compras.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@stop
