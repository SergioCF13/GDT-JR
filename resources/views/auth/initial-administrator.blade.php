@extends('adminlte::auth.auth-page', ['authType' => 'register'])

@section('auth_header', 'Configuración inicial')

@section('auth_body')
    <p class="mb-3">Crea la cuenta del administrador para comenzar. Este formulario se desactivará después del primer registro.</p>
    <form action="{{ route('setup.initial.store') }}" method="POST">
        @csrf
        <div class="input-group mb-3">
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                class="form-control @error('name') is-invalid @enderror" placeholder="Nombre completo"
                autocomplete="name" maxlength="120" required autofocus>
            <div class="input-group-text"><i class="bi bi-person"></i></div>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="input-group mb-3">
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror" placeholder="Correo electrónico"
                autocomplete="username" required>
            <div class="input-group-text"><i class="bi bi-envelope"></i></div>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="input-group mb-3">
            <input id="password" type="password" name="password"
                class="form-control @error('password') is-invalid @enderror" placeholder="Contraseña (mínimo 12 caracteres)"
                autocomplete="new-password" minlength="12" required>
            <div class="input-group-text"><i class="bi bi-lock"></i></div>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="input-group mb-3">
            <input id="password_confirmation" type="password" name="password_confirmation"
                class="form-control" placeholder="Confirmar contraseña" autocomplete="new-password"
                minlength="12" required>
            <div class="input-group-text"><i class="bi bi-lock-fill"></i></div>
        </div>
        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Crear administrador</button>
        </div>
    </form>
@stop

@section('auth_footer')
    <p class="mb-0 text-body-secondary">Después de configurar el acceso, continúa con el registro de los datos reales de la empresa.</p>
@stop
