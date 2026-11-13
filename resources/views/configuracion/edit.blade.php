@extends('adminlte::page')

@section('title', 'Configuración general')

@section('content_header')
    <h1>Configuración general</h1>
@stop

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <div class="card">
        <form action="{{ route('configuracion.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="company_name" class="form-label">Nombre de la empresa</label>
                        <input id="company_name" name="company_name" value="{{ old('company_name', $configuracion->company_name) }}"
                            class="form-control @error('company_name') is-invalid @enderror" maxlength="160" required>
                        @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phone" class="form-label">Teléfono</label>
                        <input id="phone" name="phone" value="{{ old('phone', $configuracion->phone) }}"
                            class="form-control @error('phone') is-invalid @enderror" maxlength="60">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="address" class="form-label">Dirección</label>
                        <input id="address" name="address" value="{{ old('address', $configuracion->address) }}"
                            class="form-control @error('address') is-invalid @enderror" maxlength="255">
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="currency" class="form-label">Moneda</label>
                        <input id="currency" name="currency" value="{{ old('currency', $configuracion->currency ?: 'Bs') }}"
                            class="form-control @error('currency') is-invalid @enderror" maxlength="10" required>
                        @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="opening_balance" class="form-label">Saldo inicial registrado ({{ $configuracion->currency ?: 'Bs' }})</label>
                        <input id="opening_balance" name="opening_balance" type="number" step="0.01" min="0"
                            value="{{ old('opening_balance', $configuracion->opening_balance ?? '0.00') }}"
                            class="form-control @error('opening_balance') is-invalid @enderror"
                            @required($configuracion->opening_balance_set_at === null)
                            @disabled($configuracion->opening_balance_set_at !== null)>
                        @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($configuracion->opening_balance_set_at !== null)
                            <small class="form-text">El saldo inicial queda bloqueado tras su registro para preservar el historial de caja.</small>
                            <input type="hidden" name="opening_balance" value="{{ $configuracion->opening_balance }}">
                        @endif
                    </div>
                    <div class="col-12">
                        <label for="logo" class="form-label">Logotipo (PNG/JPG/WebP, máximo 2 MB)</label>
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                            class="form-control @error('logo') is-invalid @enderror">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($configuracion->logo_path)
                            <img src="{{ asset('storage/'.$configuracion->logo_path) }}" alt="Logotipo de la empresa"
                                class="mt-3" style="max-width: 220px; max-height: 100px; object-fit: contain">
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-primary" type="submit">Guardar configuración</button></div>
        </form>
    </div>
@stop
