<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante {{ $cobro->receipt_number }}</title>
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
        .total { width: 50%; margin-left: auto; }
        .voided { color: #a61b1b; }
    </style>
</head>
<body>
    @if ($logoDataUri)<img class="logo" src="{{ $logoDataUri }}" alt="Logotipo">@endif
    <h1>{{ $empresa?->company_name ?? 'Gestión de servicios de maquinaria' }}</h1>
    <p class="muted">{{ $empresa?->address }} {{ $empresa?->phone ? '· '.$empresa->phone : '' }}</p>
    <h2>Comprobante de pago {{ $cobro->receipt_number }}</h2>
    <p><strong>Cliente:</strong> {{ $cobro->servicio->cliente->name }}</p>
    <p><strong>Servicio:</strong> {{ $cobro->servicio->service_number }} — {{ $cobro->servicio->service_type }}</p>
    <p><strong>Maquinaria:</strong> {{ $cobro->servicio->maquinaria->name }}</p>
    <p><strong>Fecha del trabajo:</strong> {{ $cobro->servicio->work_date->format('d/m/Y') }}</p>
    @if ($cobro->servicio->location)<p><strong>Lugar:</strong> {{ $cobro->servicio->location }}</p>@endif
    <p><strong>Cantidad:</strong> {{ number_format((float) $cobro->servicio->quantity, 3, ',', '.') }} {{ $cobro->servicio->unit }}</p>
    <p><strong>Precio por unidad:</strong> Bs {{ number_format((float) $cobro->servicio->unit_price, 2, ',', '.') }}</p>
    <p><strong>Total del servicio:</strong> Bs {{ number_format((float) $cobro->servicio->total_amount, 2, ',', '.') }}</p>
    @if ($cobro->servicio->observations)<p><strong>Observaciones del servicio:</strong> {{ $cobro->servicio->observations }}</p>@endif
    <p><strong>Fecha de pago:</strong> {{ $cobro->payment_date->format('d/m/Y') }} &nbsp; <strong>Método:</strong> {{ ucfirst($cobro->payment_method) }}</p>
    @if ($cobro->reference)<p><strong>Referencia:</strong> {{ $cobro->reference }}</p>@endif
    @if ($cobro->observations)<p><strong>Observaciones del pago:</strong> {{ $cobro->observations }}</p>@endif
    <table>
        <thead><tr><th>Concepto</th><th class="number">Importe (Bs)</th><th>Estado</th></tr></thead>
        <tbody>
            <tr class="{{ $cobro->movimiento?->voided_at ? 'voided' : '' }}">
                <td>Abono al servicio {{ $cobro->servicio->service_number }}</td>
                <td class="number">{{ number_format((float) $cobro->amount, 2, ',', '.') }}</td>
                <td>{{ $cobro->movimiento?->voided_at ? 'Anulado' : 'Confirmado' }}</td>
            </tr>
        </tbody>
    </table>
    <table class="total">
        <tr><th>Total pagado:</th><th class="number">Bs {{ number_format((float) $cobro->amount, 2, ',', '.') }}</th></tr>
    </table>
</body>
</html>
