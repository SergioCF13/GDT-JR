<div class="card">
    <form action="{{ $editing ? route('servicios.update', $servicio) : route('servicios.store') }}" method="POST">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="cliente_id" class="form-label">Cliente</label>
                    <select id="cliente_id" name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror" required>
                        <option value="">Selecciona un cliente</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected((string) old('cliente_id', $servicio->cliente_id) === (string) $cliente->id)>
                                {{ $cliente->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="maquinaria_id" class="form-label">Maquinaria</label>
                    <select id="maquinaria_id" name="maquinaria_id" class="form-select @error('maquinaria_id') is-invalid @enderror" required>
                        <option value="">Selecciona maquinaria</option>
                        @foreach ($maquinarias as $maquinaria)
                            <option value="{{ $maquinaria->id }}" @selected((string) old('maquinaria_id', $servicio->maquinaria_id) === (string) $maquinaria->id)>
                                {{ $maquinaria->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('maquinaria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="work_date" class="form-label">Fecha del trabajo</label>
                    <input id="work_date" name="work_date" type="date"
                        value="{{ old('work_date', $servicio->work_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                        class="form-control @error('work_date') is-invalid @enderror" required>
                    @error('work_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="service_type" class="form-label">Tipo de servicio</label>
                    <input id="service_type" name="service_type" value="{{ old('service_type', $servicio->service_type) }}"
                        class="form-control @error('service_type') is-invalid @enderror" maxlength="120" required>
                    @error('service_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="location" class="form-label">Lugar</label>
                    <input id="location" name="location" value="{{ old('location', $servicio->location) }}"
                        class="form-control @error('location') is-invalid @enderror" maxlength="160">
                    @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-3">
                    <label for="quantity" class="form-label">Cantidad</label>
                    <input id="quantity" name="quantity" type="number" step="0.001" min="0.001"
                        value="{{ old('quantity', $servicio->quantity) }}"
                        class="form-control @error('quantity') is-invalid @enderror" required>
                    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-3">
                    <label for="unit" class="form-label">Unidad</label>
                    <input id="unit" name="unit" value="{{ old('unit', $servicio->unit) }}"
                        placeholder="hectáreas, horas, viajes" class="form-control @error('unit') is-invalid @enderror"
                        maxlength="40" required>
                    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="unit_price" class="form-label">Precio por unidad (Bs)</label>
                    <input id="unit_price" name="unit_price" type="number" step="0.01" min="0.01"
                        value="{{ old('unit_price', $servicio->unit_price) }}"
                        class="form-control @error('unit_price') is-invalid @enderror" required>
                    @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="observations" class="form-label">Observaciones</label>
                    <textarea id="observations" name="observations" rows="2"
                        class="form-control @error('observations') is-invalid @enderror">{{ old('observations', $servicio->observations) }}</textarea>
                    @error('observations')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <p class="form-text mt-3 mb-0">
                El total se calcula en el servidor. Los cobros existentes se conservan; el nuevo total no puede quedar por debajo de lo ya cobrado.
            </p>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Registrar servicio' }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('servicios.index') }}">Cancelar</a>
        </div>
    </form>
</div>
