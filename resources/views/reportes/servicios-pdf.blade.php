<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #202a35; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        .logo { max-height: 48px; max-width: 120px; }
        .muted { color: #667085; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 7px; border-bottom: 1px solid #d9e0e7; text-align: left; }
        th { background: #edf2f7; }
        .number { text-align: right; white-space: nowrap; }
        .totals { margin-top: 18px; width: 55%; margin-left: auto; }
        .totals td { border: 0; }
    </style>
</head>
<body>
    @if ($logoDataUri)<img class="logo" src="{{ $logoDataUri }}" alt="Logotipo">@endif
    <h1>{{ $company?->company_name ?? 'Gestión de servicios de maquinaria' }}</h1>
    <h2>{{ $title }}</h2>
    <p class="muted">{{ $company?->address }} {{ $company?->phone ? '· '.$company->phone : '' }} · Generado {{ now()->format('d/m/Y H:i') }}</p>
    <p>Período: {{ $filters['from'] ?? 'Inicio' }} — {{ $filters['to'] ?? 'Actualidad' }}</p>
    <table>
        <thead><tr><th>N.º</th><th>Fecha</th><th>Cliente</th><th>Maquinaria</th><th>Servicio</th><th class="number">Total</th><th class="number">Cobrado</th><th class="number">Pendiente</th></tr></thead>
        <tbody>
            @forelse ($services as $service)
                <tr>
                    <td>{{ $service->service_number }}</td>
                    <td>{{ $service->work_date->format('d/m/Y') }}</td>
                    <td>{{ $service->cliente->name }}</td>
                    <td>{{ $service->maquinaria->name }}</td>
                    <td>{{ $service->service_type }}</td>
                    <td class="number">{{ number_format((float) $service->total_amount, 2, ',', '.') }}</td>
                    <td class="number">{{ number_format((float) ($service->collected_amount ?? 0), 2, ',', '.') }}</td>
                    <td class="number">{{ number_format((float) $service->pending_amount, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No hay servicios para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Total facturado (cuentas por cobrar):</td><td class="number">Bs {{ number_format((float) $billedTotal, 2, ',', '.') }}</td></tr>
        <tr><td>Total cobrado:</td><td class="number">Bs {{ number_format((float) $collectedTotal, 2, ',', '.') }}</td></tr>
        <tr><th>Saldo por cobrar:</th><th class="number">Bs {{ number_format((float) $pendingTotal, 2, ',', '.') }}</th></tr>
    </table>
</body>
</html>
