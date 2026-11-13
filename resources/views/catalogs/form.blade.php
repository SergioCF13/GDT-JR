@extends('adminlte::page')

@section('title', $heading)

@section('content_header')
    <h1>{{ $heading }}</h1>
@stop

@section('content')
    <div class="card">
        <form method="POST" action="{{ $record->exists ? route($routeName.'.update', $record->getKey()) : route($routeName.'.store') }}">
            @csrf
            @if ($record->exists)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($fields as $name => $field)
                        <div class="col-12 col-md-6">
                            <label for="{{ $name }}" class="form-label">{{ $field['label'] }}</label>
                            @php($fieldValue = old($name, $record->getAttribute($name)))
                            @if (($field['type'] ?? 'text') === 'textarea')
                                <textarea id="{{ $name }}" name="{{ $name }}" rows="3"
                                    class="form-control @error($name) is-invalid @enderror"
                                    @required($field['required'] ?? false)>{{ $fieldValue }}</textarea>
                            @elseif (($field['type'] ?? '') === 'select')
                                <select id="{{ $name }}" name="{{ $name }}"
                                    class="form-select @error($name) is-invalid @enderror" @required($field['required'] ?? false)>
                                    <option value="">Selecciona una opción</option>
                                    @foreach ($field['options'] as $value => $label)
                                        <option value="{{ $value }}" @selected($fieldValue === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] ?? 'text' }}"
                                    value="{{ $fieldValue instanceof \DateTimeInterface ? $fieldValue->format('Y-m-d') : $fieldValue }}"
                                    class="form-control @error($name) is-invalid @enderror"
                                    @if (($field['type'] ?? '') === 'number') step="0.01" min="0" @endif
                                    @required($field['required'] ?? false)>
                            @endif
                            @error($name)
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Guardar</button>
                <a class="btn btn-outline-secondary" href="{{ route($routeName.'.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@stop
