@extends('adminlte::page')

@section('title', 'Egresos y gastos')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Egresos y gastos</h1>
        <a class="btn btn-primary" href="{{ route('egresos.create') }}"><i class="bi bi-plus-lg me-1"></i> Registrar egreso</a>
    </div>
@stop

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Comprobante</th><th>Fecha</th><th>Categoría</th><th>Descripción</th>
                    <th>Beneficiario</th><th>Maquinaria</th><th class="text-end">Monto (Bs)</th><th>Estado</th><th>Comprobante</th></tr></thead>
                <tbody>
                    @forelse ($egresos as $egreso)
                        <tr>
                            <td>{{ $egreso->receipt_number }}</td>
                            <td>{{ $egreso->expense_date->format('d/m/Y') }}</td>
                            <td>{{ ucfirst($egreso->category) }}</td>
                            <td>{{ $egreso->description }}</td>
                            <td>{{ $egreso->beneficiary ?: '—' }}</td>
                            <td>{{ $egreso->maquinaria?->name ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $egreso->amount, 2, ',', '.') }}</td>
                            <td>
                                @if ($egreso->movimiento->voided_at)
                                    <span class="text-danger" title="{{ $egreso->movimiento->void_reason }}">Anulado</span>
                                @elseif (auth()->user()->isAdministrator())
                                    <form action="{{ route('movimientos-financieros.anular', $egreso->movimiento) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <input name="reason" class="form-control form-control-sm" aria-label="Motivo de anulación" placeholder="Motivo" required minlength="8">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Anular</button>
                                    </form>
                                @else
                                    <span>Confirmado</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('comprobantes.egresos', ['egreso' => $egreso, 'inline' => 1]) }}" target="_blank" rel="noopener">
                                        <i class="bi bi-eye me-1"></i> Ver
                                    </a>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('comprobantes.egresos', $egreso) }}">
                                        <i class="bi bi-printer me-1"></i> Imprimir / descargar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-body-secondary py-4">Aún no se registraron egresos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $egresos->links() }}</div>
    </div>
@stop
