@extends('adminlte::page')

@section('title', 'Usuarios')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Usuarios</h1>
        <a class="btn btn-primary" href="{{ route('usuarios.create') }}"><i class="bi bi-person-plus me-1"></i> Crear usuario</a>
    </div>
@stop

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Nombre</th><th>Correo electrónico</th><th>Rol</th><th>Creado</th><th></th></tr></thead>
                <tbody>
                    @foreach ($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->name }}</td><td>{{ $usuario->email }}</td>
                            <td>{{ $usuario->isAdministrator() ? 'Administrador' : 'Operador' }}</td>
                            <td>{{ $usuario->created_at->format('d/m/Y') }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('usuarios.edit', $usuario) }}">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $usuarios->links() }}</div>
    </div>
@stop
