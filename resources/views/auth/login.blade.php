@extends('adminlte::auth.auth-page', ['authType' => 'login'])

@section('auth_header', 'Iniciar sesión')

@section('auth_body')
    <form action="{{ route('login.store') }}" method="POST">
        @csrf
        <div class="input-group mb-3">
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror" placeholder="Correo electrónico"
                autocomplete="username" required autofocus>
            <div class="input-group-text"><i class="bi bi-envelope"></i></div>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="input-group mb-3">
            <input id="password" type="password" name="password"
                class="form-control @error('password') is-invalid @enderror" placeholder="Contraseña"
                autocomplete="current-password" required>
            <div class="input-group-text"><i class="bi bi-lock"></i></div>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="row align-items-center">
            <div class="col-7">
                <div class="form-check">
                    <input id="remember" type="checkbox" name="remember" value="1" class="form-check-input">
                    <label class="form-check-label" for="remember">Recordarme</label>
                </div>
            </div>
            <div class="col-5 d-grid">
                <button type="submit" class="btn btn-primary">Ingresar</button>
            </div>
        </div>
    </form>
@stop

@section('auth_footer')
    <p class="mb-0 text-body-secondary">Sistema de gestión financiera y servicios de maquinaria</p>
@stop
