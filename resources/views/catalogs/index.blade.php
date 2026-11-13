@extends('adminlte::page')

@section('title', $catalogName)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">{{ $catalogName }}</h1>
        <a class="btn btn-primary" href="{{ route($routeName.'.create') }}">
            <i class="bi bi-plus-lg me-1"></i> Nuevo registro
        </a>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success alert-dismissible" role="status">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName.'.index') }}" class="row g-2 mb-3">
                <div class="col-sm-8 col-md-6">
                    <label class="visually-hidden" for="catalog-search">Buscar {{ strtolower($catalogName) }}</label>
                    <input id="catalog-search" name="search" value="{{ $search }}" class="form-control"
                        placeholder="Buscar {{ strtolower($catalogName) }}...">
                </div>
                <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Buscar</button></div>
                @if ($search !== '')
                    <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route($routeName.'.index') }}">Limpiar</a></div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ $primaryLabel }}</th>
                            @foreach ($fields as $column => $field)
                                @if ($column !== array_key_first($fields))
                                    <th>{{ $field['label'] }}</th>
                                @endif
                            @endforeach
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td class="fw-semibold">{{ $record->getAttribute(array_key_first($fields)) }}</td>
                                @foreach ($fields as $column => $field)
                                    @if ($column !== array_key_first($fields))
                                        <td>{{ $record->getAttribute($column) ?: '—' }}</td>
                                    @endif
                                @endforeach
                                <td>
                                    @php($active = $record->getAttribute('is_active') ?? $record->getAttribute('status') !== 'inactiva')
                                    <span class="badge {{ $active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route($routeName.'.edit', $record->id) }}">
                                        Editar
                                    </a>
                                    @if ($active)
                                        <form method="POST" action="{{ route($routeName.'.destroy', $record->id) }}" class="d-inline"
                                            onsubmit="return confirm('¿Desactivar este registro? El historial se conservará.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Desactivar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($fields) + 2 }}" class="text-center text-body-secondary py-4">
                                No hay registros para mostrar.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $records->links() }}
        </div>
    </div>
@stop
