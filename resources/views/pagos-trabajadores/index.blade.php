@extends('adminlte::page')

@section('title', 'Pagos de trabajadores')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Pagos de trabajadores</h1>
        @if (auth()->user()->isAdministrator())
            <a class="btn btn-primary" href="{{ route('pagos-trabajadores.create') }}">
                <i class="bi bi-plus-lg me-1"></i> Crear período de pago
            </a>
        @endif
    </div>
@stop

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Trabajador</th><th>Período</th><th class="text-end">Acordado</th>
                    <th class="text-end">Descuentos</th><th class="text-end">Pagado</th>
                    <th class="text-end">Saldo (Bs)</th><th>Estado</th><th>Registrar pago</th><th>Historial</th></tr></thead>
                <tbody>
                    @forelse ($periodos as $periodo)
                        <tr>
                            <td>{{ $periodo->trabajador->name }}</td>
                            <td>{{ $periodo->period_start->format('d/m/Y') }} – {{ $periodo->period_end->format('d/m/Y') }}</td>
                            <td class="text-end">{{ number_format((float) $periodo->agreed_amount, 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) $periodo->deductions, 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) ($periodo->paid_amount ?? 0), 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) $periodo->balance_due, 2, ',', '.') }}</td>
                            <td>{{ ucfirst($periodo->payment_status) }}</td>
                            <td>
                                @if ($periodo->payment_status !== 'pagado')
                                    <form action="{{ route('pagos-trabajadores.pagar', $periodo) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <input name="amount" type="number" step="0.01" min="0.01" max="{{ $periodo->balance_due }}"
                                            class="form-control form-control-sm" aria-label="Monto del pago" placeholder="Bs" required>
                                        <input type="hidden" name="payment_date" value="{{ now()->toDateString() }}">
                                        <input type="hidden" name="payment_method" value="efectivo">
                                        <select name="payment_type" class="form-select form-select-sm" aria-label="Tipo de pago">
                                            <option value="pago">Pago</option><option value="anticipo">Anticipo</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Pagar</button>
                                    </form>
                                @else
                                    <span class="text-body-secondary">Sin saldo</span>
                                @endif
                            </td>
                            <td>
                                <details>
                                    <summary>{{ $periodo->pagos->count() }} pagos</summary>
                                    @foreach ($periodo->pagos as $pago)
                                        <div class="mt-2">
                                            {{ $pago->receipt_number }} · Bs {{ number_format((float) $pago->amount, 2, ',', '.') }}
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('comprobantes.pagos-trabajadores', ['pago' => $pago, 'inline' => 1]) }}" target="_blank" rel="noopener">Ver comprobante</a>
                                                <a class="btn btn-sm btn-outline-primary" href="{{ route('comprobantes.pagos-trabajadores', $pago) }}">Imprimir / descargar</a>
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
                        <tr><td colspan="9" class="text-center text-body-secondary py-4">Aún no hay períodos de pago.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $periodos->links() }}</div>
    </div>
@stop
