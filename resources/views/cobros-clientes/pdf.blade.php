<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $recibo->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #202a35; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        h2 { font-size: 16px; }
        .logo { max-height: 48px; max-width: 120px; }
        .muted { color: #667085; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 8px; border-bottom: 1px solid #d9e0e7; text-align: left; }
        th { background: #edf2f7; }
        .number { text-align: right; white-space: nowrap; }
        .totals { width: 50%; margin-left: auto; }
        .totals td { border: 0; }
        .voided { color: #a61b1b; }
    </style>
</head>
<body>
    @if ($logoDataUri)<img class="logo" src="{{ $logoDataUri }}" alt="Logotipo">@endif
    <h1>{{ $empresa?->company_name ?? 'Gestión de servicios de maquinaria' }}</h1>
    <p class="muted">{{ $empresa?->address }} {{ $empresa?->phone ? '· '.$empresa->phone : '' }}</p>
    <h2>Comprobante de pago {{ $recibo->receipt_number }}</h2>
    <p><strong>Cliente:</strong> {{ $recibo->cliente->name }}</p>
    <p><strong>Fecha:</strong> {{ $recibo->payment_date->format('d/m/Y') }} &nbsp; <strong>Método:</strong> {{ ucfirst($recibo->payment_method) }}</p>
    @if ($recibo->reference)<p><strong>Referencia:</strong> {{ $recibo->reference }}</p>@endif
    @if ($recibo->observations)<p><strong>Observaciones:</strong> {{ $recibo->observations }}</p>@endif

    <table>
        <thead><tr><th>Servicio</th><th>Fecha</th><th>Maquinaria</th><th>Trabajo</th><th class="number">Abono (Bs)</th><th>Estado</th></tr></thead>
        <tbody>
            @foreach ($recibo->cobros as $cobro)
                <tr class="{{ $cobro->movimiento?->voided_at ? 'voided' : '' }}">
                    <td>{{ $cobro->servicio->service_number }}</td>
                    <td>{{ $cobro->servicio->work_date->format('d/m/Y') }}</td>
                    <td>{{ $cobro->servicio->maquinaria->name }}</td>
                    <td>{{ $cobro->servicio->service_type }}</td>
                    <td class="number">{{ number_format((float) $cobro->amount, 2, ',', '.') }}</td>
                    <td>{{ $cobro->movimiento?->voided_at ? 'Anulado' : 'Confirmado' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Total del recibo:</td><td class="number">Bs {{ number_format((float) $recibo->total_amount, 2, ',', '.') }}</td></tr>
        <tr><th>Total confirmado:</th><th class="number">Bs {{ number_format((float) $activeTotal, 2, ',', '.') }}</th></tr>
    </table>
</body>
</html>
