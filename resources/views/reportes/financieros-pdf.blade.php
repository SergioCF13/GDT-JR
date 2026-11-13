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
        .section-title { margin: 22px 0 6px; font-size: 15px; }
        .totals { margin-top: 8px; width: 55%; margin-left: auto; }
        .totals td { border: 0; }
    </style>
</head>
<body>
    @if ($logoDataUri)<img class="logo" src="{{ $logoDataUri }}" alt="Logotipo">@endif
    <h1>{{ $company?->company_name ?? 'Gestión de servicios de maquinaria' }}</h1>
    <h2>{{ $title }}</h2>
    <p class="muted">{{ $company?->address }} {{ $company?->phone ? '· '.$company->phone : '' }} · Generado {{ now()->format('d/m/Y H:i') }}</p>
    <p>Período: {{ $filters['from'] ?? 'Inicio' }} — {{ $filters['to'] ?? 'Actualidad' }}</p>
    <p>Incluye todos los ingresos y egresos registrados y no anulados dentro del período seleccionado.</p>
    <h3 class="section-title">INGRESOS</h3>
    <table>
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Descripción</th><th>Detalle relacionado</th><th>Método</th><th>Estado</th><th class="number">Monto (Bs)</th></tr></thead>
        <tbody>
            @forelse ($movements->where('direction', 'ingreso') as $movement)
                <tr>
                    <td>{{ $movement->movement_date->format('d/m/Y') }}</td>
                    <td>Ingreso</td>
                    <td>{{ $movement->category }}</td>
                    <td>{{ $movement->description }}</td>
                    <td>{{ $movement->related_detail ?: '—' }}</td>
                    <td>{{ ucfirst($movement->payment_method) }}</td>
                    <td>Cobrado</td>
                    <td class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $movement->amount, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No hay ingresos registrados para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="totals">
        <tr><th>Total de ingresos:</th><th class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $incomeTotal, 2, ',', '.') }}</th></tr>
    </table>

    <h3 class="section-title">GASTOS</h3>
    <table>
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Descripción</th><th>Detalle relacionado</th><th>Método</th><th>Estado</th><th class="number">Monto (Bs)</th></tr></thead>
        <tbody>
            @forelse ($movements->where('direction', 'egreso') as $movement)
                <tr>
                    <td>{{ $movement->movement_date->format('d/m/Y') }}</td>
                    <td>Gasto</td>
                    <td>{{ $movement->category }}</td>
                    <td>{{ $movement->description }}</td>
                    <td>{{ $movement->related_detail ?: '—' }}</td>
                    <td>{{ ucfirst($movement->payment_method) }}</td>
                    <td>Pagado</td>
                    <td class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $movement->amount, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No hay gastos registrados para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="totals">
        <tr><th>Total de gastos:</th><th class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $expenseTotal, 2, ',', '.') }}</th></tr>
    </table>

    <h3 class="section-title">COMPARACIÓN Y SALDO</h3>
    <table class="totals">
        <tr><td>Total de ingresos:</td><td class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $incomeTotal, 2, ',', '.') }}</td></tr>
        <tr><td>Total de gastos:</td><td class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $expenseTotal, 2, ',', '.') }}</td></tr>
        <tr><th>Saldo (ingresos menos gastos):</th><th class="number">{{ $company?->currency ?? 'Bs' }} {{ number_format((float) $netTotal, 2, ',', '.') }}</th></tr>
    </table>
</body>
</html>
