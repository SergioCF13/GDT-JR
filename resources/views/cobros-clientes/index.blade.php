@extends('adminlte::page')

@section('title', 'Recibos de cobro')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Recibos de cobro por cliente</h1>
        <a class="btn btn-success" href="{{ route('cobros-clientes.create') }}">Cobrar servicios</a>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr><th>Recibo</th><th>Fecha</th><th>Cliente</th><th class="text-end">Total (Bs)</th><th>Servicios</th><th>Acción</th></tr>
                </thead>
                <tbody>
                    @forelse ($recibos as $recibo)
                        <tr>
                            <td>{{ $recibo->receipt_number }}</td>
                            <td>{{ $recibo->payment_date->format('d/m/Y') }}</td>
                            <td>{{ $recibo->cliente->name }}</td>
                            <td class="text-end">{{ number_format((float) $recibo->total_amount, 2, ',', '.') }}</td>
                            <td>{{ $recibo->cobros_count }}</td>
                            <td class="d-flex flex-wrap gap-1">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('cobros-clientes.pdf', ['recibo' => $recibo, 'inline' => 1]) }}" target="_blank" rel="noopener">Ver recibo</a>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('cobros-clientes.pdf', $recibo) }}">Imprimir / descargar</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-body-secondary py-4" colspan="6">Aún no hay recibos de cobro agrupados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $recibos->links() }}</div>
    </div>
@stop
