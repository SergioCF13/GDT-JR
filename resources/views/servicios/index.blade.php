@extends('adminlte::page')

@section('title', 'Servicios realizados')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Servicios realizados</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-success" href="{{ route('cobros-clientes.create') }}"><i class="bi bi-receipt me-1"></i> Cobrar varios servicios</a>
            <a class="btn btn-primary" href="{{ route('servicios.create') }}"><i class="bi bi-plus-lg me-1"></i> Registrar servicio</a>
        </div>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr>
                    <th>N.º servicio</th><th>Fecha</th><th>Cliente</th><th>Maquinaria</th>
                    <th class="text-end">Total (Bs)</th><th class="text-end">Cobrado (Bs)</th>
                    <th>Estado de cobro</th><th>Comprobantes</th><th>Registrar abono</th><th>Historial</th>
                    @if (auth()->user()->isAdministrator())
                        <th>Acciones</th>
                    @endif
                </tr></thead>
                <tbody>
                    @forelse ($servicios as $servicio)
                        <tr>
                            <td>{{ $servicio->service_number }}</td>
                            <td>{{ $servicio->work_date->format('d/m/Y') }}</td>
                            <td>{{ $servicio->cliente->name }}</td>
                            <td>{{ $servicio->maquinaria->name }}</td>
                            <td class="text-end">{{ number_format((float) $servicio->total_amount, 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) ($servicio->collected_amount ?? 0), 2, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $servicio->status === 'cobrado' ? 'success' : ($servicio->status === 'parcial' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($servicio->status) }}
                            </span></td>
                            <td>
                                @forelse ($servicio->cobros as $cobro)
                                    <div class="d-flex flex-column align-items-start gap-1 mb-2">
                                        <span class="small">{{ $cobro->receipt_number }} · Bs {{ number_format((float) $cobro->amount, 2, ',', '.') }}</span>
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('cobros.pdf', ['cobro' => $cobro, 'inline' => 1]) }}" target="_blank" rel="noopener">
                                            <i class="bi bi-eye me-1"></i> Ver comprobante
                                        </a>
                                        <!-- <a class="btn btn-sm btn-outline-primary" href="{{ route('cobros.pdf', $cobro) }}">
                                            <i class="bi bi-printer me-1"></i> Imprimir / descargar
                                        </a> -->
                                        @if ($cobro->recibo_cobro_id)
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('cobros-clientes.pdf', ['recibo' => $cobro->recibo_cobro_id, 'inline' => 1]) }}" target="_blank" rel="noopener">
                                                <i class="bi bi-eye me-1"></i> Ver recibo agrupado
                                            </a>
                                            <a class="btn btn-sm btn-outline-success" href="{{ route('cobros-clientes.pdf', $cobro->recibo_cobro_id) }}">
                                                <i class="bi bi-printer me-1"></i> Imprimir recibo agrupado
                                            </a>
                                        @endif
                                    </div>
                                @empty
                                    <span class="text-body-secondary">Sin pagos</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($servicio->status !== 'cobrado')
                                    <form action="{{ route('servicios.cobrar', $servicio) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <input aria-label="Monto recibido en bolivianos" name="amount" type="number" step="0.01"
                                            min="0.01" max="{{ $servicio->balance_due }}" class="form-control form-control-sm"
                                            placeholder="Monto Bs" required>
                                        <input type="hidden" name="payment_date" value="{{ now()->toDateString() }}">
                                        <select name="payment_method" class="form-select form-select-sm" aria-label="Método de pago">
                                            <option value="efectivo">Efectivo</option>
                                            <option value="transferencia">Transferencia</option>
                                            <option value="qr">QR</option>
                                            <option value="deposito">Depósito</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Cobrar</button>
                                    </form>
                                @else
                                    <span class="text-body-secondary">Sin saldo</span>
                                @endif
                            </td>
                            <td>
                                <details>
                                    <summary>{{ $servicio->cobros->count() }} abonos</summary>
                                    <ul class="list-unstyled mt-2 mb-0">
                                        @foreach ($servicio->cobros as $cobro)
                                            <li class="mb-2">
                                                <span>{{ $cobro->receipt_number }} · Bs {{ number_format((float) $cobro->amount, 2, ',', '.') }}</span>
                                                @if ($cobro->movimiento?->voided_at)
                                                    <small class="d-block text-danger">Anulado: {{ $cobro->movimiento->void_reason }}</small>
                                                @elseif (auth()->user()->isAdministrator())
                                                    <form action="{{ route('movimientos-financieros.anular', $cobro->movimiento) }}" method="POST" class="d-flex gap-1 mt-1">
                                                        @csrf
                                                        <input name="reason" class="form-control form-control-sm" aria-label="Motivo de anulación"
                                                            placeholder="Motivo (8 caracteres mín.)" required minlength="8">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Anular</button>
                                                    </form>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </td>
                            @if (auth()->user()->isAdministrator())
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <!-- <a class="btn btn-sm btn-outline-primary" href="{{ route('servicios.edit', $servicio) }}">Editar</a> -->
                                        @if ($servicio->cobros->isEmpty())
                                            <form action="{{ route('servicios.destroy', $servicio) }}" method="POST"
                                                onsubmit="return confirm('¿Eliminar el servicio {{ $servicio->service_number }}? Esta acción no se puede deshacer.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                            </form>
                                        @else
                                            <span class="small text-body-secondary align-self-center">No eliminable: tiene abonos</span>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->isAdministrator() ? 11 : 10 }}" class="text-center text-body-secondary py-4">
                            Aún no se registraron servicios.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $servicios->links() }}</div>
    </div>
@stop
