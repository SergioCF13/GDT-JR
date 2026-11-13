<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ $number }}</title>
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
        .notice { margin-top: 24px; padding: 10px; background: #fff7e6; }
    </style>
</head>
<body>
    @if ($logoDataUri)<img class="logo" src="{{ $logoDataUri }}" alt="Logotipo">@endif
    <h1>{{ $company?->company_name ?? 'Gestión de servicios de maquinaria' }}</h1>
    <p class="muted">{{ $company?->address }} {{ $company?->phone ? '· '.$company->phone : '' }}</p>
    <h2>{{ $title }}</h2>
    <p><strong>Número:</strong> {{ $number }} &nbsp; <strong>Fecha:</strong> {{ $date }}</p>
    <p><strong>{{ $partyLabel }}:</strong> {{ $party }}</p>
    <p><strong>Concepto:</strong> {{ $concept }}</p>

    @if ($details)
        <table>
            <tbody>
                @foreach ($details as $label => $value)
                    <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($paymentMethod)
        <p><strong>Método de pago:</strong> {{ ucfirst($paymentMethod) }}</p>
    @endif
    @if ($reference)
        <p><strong>Referencia:</strong> {{ $reference }}</p>
    @endif
    @if ($observations)
        <p><strong>Observaciones:</strong> {{ $observations }}</p>
    @endif

    <table class="total">
        <tr class="{{ $status === 'Anulado' ? 'voided' : '' }}">
            <th>{{ str_contains(strtolower($title), 'compra (') ? 'Total de la compra:' : 'Monto:' }}</th>
            <th class="number">Bs {{ number_format((float) $amount, 2, ',', '.') }}</th>
        </tr>
    </table>
    <p><strong>Estado:</strong> <span class="{{ $status === 'Anulado' ? 'voided' : '' }}">{{ $status }}</span></p>
    @if ($voidReason)<p class="voided"><strong>Motivo de anulación:</strong> {{ $voidReason }}</p>@endif
    @if ($notice)<p class="notice">{{ $notice }}</p>@endif
</body>
</html>
