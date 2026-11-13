@extends('adminlte::page')

@section('title', 'Compras de repuestos')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Compras de repuestos y accesorios</h1>
        <a class="btn btn-primary" href="{{ route('compras.create') }}"><i class="bi bi-plus-lg me-1"></i> Registrar compra</a>
    </div>
@stop

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Fecha</th><th>Repuesto</th><th>Proveedor</th><th>Maquinaria</th>
                    <th class="text-end">Total (Bs)</th><th class="text-end">Saldo (Bs)</th><th>Estado</th><th>Comprobante</th><th>Abonar</th><th>Historial de pagos</th></tr></thead>
                <tbody>
                    @forelse ($compras as $compra)
                        <tr>
                            <td>{{ $compra->purchase_date->format('d/m/Y') }}</td>
                            <td>{{ $compra->item_name }}</td>
                            <td>{{ $compra->proveedor->name }}</td>
                            <td>{{ $compra->maquinaria?->name ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $compra->total_amount, 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) $compra->balance_due, 2, ',', '.') }}</td>
                            <td>{{ ucfirst($compra->payment_status) }}</td>
                            <td>
                                <div class="d-flex flex-column align-items-start gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('comprobantes.compras', ['compra' => $compra, 'inline' => 1]) }}" target="_blank" rel="noopener">
                                        <i class="bi bi-eye me-1"></i> Ver compra
                                    </a>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('comprobantes.compras', $compra) }}">
                                        <i class="bi bi-printer me-1"></i> Imprimir / descargar
                                    </a>
                                </div>
                            </td>
                            <td>
                                @if ($compra->payment_status !== 'pagada')
                                    <form action="{{ route('compras.pagar', $compra) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <input name="amount" type="number" step="0.01" min="0.01" max="{{ $compra->balance_due }}"
                                            class="form-control form-control-sm" aria-label="Monto pagado" placeholder="Bs" required>
                                        <input type="hidden" name="payment_date" value="{{ now()->toDateString() }}">
                                        <input type="hidden" name="payment_method" value="efectivo">
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Pagar</button>
                                    </form>
                                @else
                                    <span class="text-body-secondary">Sin saldo</span>
                                @endif
                            </td>
                            <td>
                                <details>
                                    <summary>{{ $compra->pagos->count() }} pagos</summary>
                                    @foreach ($compra->pagos as $pago)
                                        <div class="mt-2">
                                            {{ $pago->receipt_number }} · Bs {{ number_format((float) $pago->amount, 2, ',', '.') }}
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('comprobantes.pagos-compras', ['pago' => $pago, 'inline' => 1]) }}" target="_blank" rel="noopener">Ver comprobante</a>
                                                <a class="btn btn-sm btn-outline-primary" href="{{ route('comprobantes.pagos-compras', $pago) }}">Imprimir / descargar</a>
                                            </div>
                                            @if ($pago->movimiento?->voided_at)
                                                <small class="d-block text-danger">Anulado: {{ $pago->movimiento->void_reason }}</small>
                                            @elseif (auth()->user()->isAdministrator())
                                                <form action="{{ route('movimientos-financieros.anular', $pago->movimiento) }}" method="POST" class="d-flex gap-1 mt-1">
                                                    @csrf
                                                    <input name="reason" class="form-control form-control-sm" aria-label="Motivo de anulación" placeholder="Motivo" required minlength="8">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Anular</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-body-secondary py-4">Aún no se registraron compras.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $compras->links() }}</div>
    </div>
@stop
