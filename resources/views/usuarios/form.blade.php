@extends('adminlte::page')

@section('title', $heading)

@section('content_header')
    <h1>{{ $heading }}</h1>
@stop

@section('content')
    <div class="card">
        <form method="POST" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}">
            @csrf
            @if ($usuario->exists) @method('PUT') @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">Nombre completo</label>
                        <input id="name" name="name" value="{{ old('name', $usuario->name) }}"
                            class="form-control @error('name') is-invalid @enderror" maxlength="120" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $usuario->email) }}"
                            class="form-control @error('email') is-invalid @enderror" maxlength="255" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="role" class="form-label">Rol</label>
                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="administrador" @selected(old('role', $usuario->role) === 'administrador')>Administrador</option>
                            <option value="operador" @selected(old('role', $usuario->role) === 'operador')>Operador</option>
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label">{{ $usuario->exists ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                        <input id="password" name="password" type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            autocomplete="new-password" minlength="12" @required(!$usuario->exists)>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                            class="form-control" autocomplete="new-password" minlength="12" @required(!$usuario->exists)>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Guardar</button>
                <a class="btn btn-outline-secondary" href="{{ route('usuarios.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@stop
