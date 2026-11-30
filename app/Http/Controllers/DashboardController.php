<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Compra;
use App\Models\Configuracion;
use App\Models\Egreso;
use App\Models\Maquinaria;
use App\Models\MovimientoFinanciero;
use App\Models\OtroIngreso;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\PeriodoPago;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\Trabajador;
use App\Services\Finanzas\ImporteDecimal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $cashMovements = MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->whereDate('movement_date', '>=', $monthStart)
            ->whereDate('movement_date', '<=', $monthEnd);

        $incomeCents = ImporteDecimal::aUnidades((string) (clone $cashMovements)
            ->where('direction', 'ingreso')
            ->sum('amount'), 2);
        $expenseCents = ImporteDecimal::aUnidades((string) (clone $cashMovements)
            ->where('direction', 'egreso')
            ->sum('amount'), 2);
        $allTimeIncomeCents = ImporteDecimal::aUnidades((string) MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->where('direction', 'ingreso')
            ->sum('amount'), 2);
        $allTimeExpenseCents = ImporteDecimal::aUnidades((string) MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->where('direction', 'egreso')
            ->sum('amount'), 2);
        $configuration = Configuracion::query()->find(1);
        $openingBalanceCents = ImporteDecimal::aUnidades((string) ($configuration?->opening_balance ?? '0'), 2);

        $pendingStatuses = ['pendiente', 'parcial'];
        $pendingCents = ImporteDecimal::aUnidades((string) DB::table('servicios')
            ->whereIn('status', $pendingStatuses)
            ->sum('total_amount'), 2);
        $collectedForPendingCents = ImporteDecimal::aUnidades((string) DB::table('cobros')
            ->join('servicios', 'servicios.id', '=', 'cobros.servicio_id')
            ->join('movimientos_financieros', function ($join) {
                $join->on('movimientos_financieros.source_id', '=', 'cobros.id')
                    ->where('movimientos_financieros.source_type', Cobro::class);
            })
            ->whereIn('servicios.status', $pendingStatuses)
            ->whereNull('movimientos_financieros.voided_at')
            ->sum('movimientos_financieros.amount'), 2);
        $pendingCents -= $collectedForPendingCents;
        $pendingServiceCount = Servicio::query()->whereIn('status', $pendingStatuses)->count();
        $pendingPurchaseStatuses = ['pendiente', 'parcial'];
        $purchaseDueCents = ImporteDecimal::aUnidades((string) DB::table('compras')
            ->whereIn('payment_status', $pendingPurchaseStatuses)
            ->sum('total_amount'), 2);
        $pendingPurchaseCount = Compra::query()->whereIn('payment_status', $pendingPurchaseStatuses)->count();
        $purchasePaidCents = ImporteDecimal::aUnidades((string) DB::table('pagos_compras')
            ->join('compras', 'compras.id', '=', 'pagos_compras.compra_id')
            ->join('movimientos_financieros', function ($join) {
                $join->on('movimientos_financieros.source_id', '=', 'pagos_compras.id')
                    ->where('movimientos_financieros.source_type', PagoCompra::class);
            })
            ->whereIn('compras.payment_status', $pendingPurchaseStatuses)
            ->whereNull('movimientos_financieros.voided_at')
            ->sum('movimientos_financieros.amount'), 2);
        $pendingPayrollStatuses = ['pendiente', 'parcial'];
        $payrollDueCents = ImporteDecimal::aUnidades((string) DB::table('periodos_pago')
            ->whereIn('payment_status', $pendingPayrollStatuses)
            ->sum('total_due'), 2);
        $pendingPayrollCount = PeriodoPago::query()->whereIn('payment_status', $pendingPayrollStatuses)->count();
        $payrollPaidCents = ImporteDecimal::aUnidades((string) DB::table('pagos_trabajadores')
            ->join('periodos_pago', 'periodos_pago.id', '=', 'pagos_trabajadores.periodo_pago_id')
            ->join('movimientos_financieros', function ($join) {
                $join->on('movimientos_financieros.source_id', '=', 'pagos_trabajadores.id')
                    ->where('movimientos_financieros.source_type', PagoTrabajador::class);
            })
            ->whereIn('periodos_pago.payment_status', $pendingPayrollStatuses)
            ->whereNull('movimientos_financieros.voided_at')
            ->sum('movimientos_financieros.amount'), 2);
        $periodsThisMonth = PeriodoPago::query()
            ->whereBetween('period_start', [$monthStart, $monthEnd])
            ->count();

        $servicesThisMonth = Servicio::query()
            ->whereBetween('work_date', [$monthStart, $monthEnd]);
        $purchasesThisMonth = Compra::query()
            ->whereBetween('purchase_date', [$monthStart, $monthEnd]);
        $otherIncomeThisMonth = OtroIngreso::query()
            ->whereBetween('income_date', [$monthStart, $monthEnd]);
        $expensesThisMonthQuery = Egreso::query()
            ->whereBetween('expense_date', [$monthStart, $monthEnd]);

        $otherIncomeCashThisMonthCents = ImporteDecimal::aUnidades((string) MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->where('direction', 'ingreso')
            ->where('source_type', OtroIngreso::class)
            ->whereBetween('movement_date', [$monthStart, $monthEnd])
            ->sum('amount'), 2);
        $directExpensesThisMonthCents = ImporteDecimal::aUnidades((string) MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->where('direction', 'egreso')
            ->where('source_type', Egreso::class)
            ->whereBetween('movement_date', [$monthStart, $monthEnd])
            ->sum('amount'), 2);
        $payrollCashThisMonthCents = ImporteDecimal::aUnidades((string) MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->where('direction', 'egreso')
            ->where('source_type', PagoTrabajador::class)
            ->whereBetween('movement_date', [$monthStart, $monthEnd])
            ->sum('amount'), 2);
        $purchasePaymentsThisMonthCents = ImporteDecimal::aUnidades((string) MovimientoFinanciero::query()
            ->whereNull('voided_at')
            ->where('direction', 'egreso')
            ->where('source_type', PagoCompra::class)
            ->whereBetween('movement_date', [$monthStart, $monthEnd])
            ->sum('amount'), 2);
        $topPayingClients = DB::table('clientes')
            ->join('servicios', 'servicios.cliente_id', '=', 'clientes.id')
            ->join('cobros', 'cobros.servicio_id', '=', 'servicios.id')
            ->join('movimientos_financieros', function ($join) {
                $join->on('movimientos_financieros.source_id', '=', 'cobros.id')
                    ->where('movimientos_financieros.source_type', Cobro::class);
            })
            ->whereNull('movimientos_financieros.voided_at')
            ->select('clientes.id', 'clientes.name')
            ->selectRaw('SUM(movimientos_financieros.amount) as total_paid')
            ->groupBy('clientes.id', 'clientes.name')
            ->orderByDesc('total_paid')
            ->orderBy('clientes.name')
            ->limit(5)
            ->get();
        $paidByService = DB::table('cobros')
            ->join('movimientos_financieros', function ($join) {
                $join->on('movimientos_financieros.source_id', '=', 'cobros.id')
                    ->where('movimientos_financieros.source_type', Cobro::class);
            })
            ->whereNull('movimientos_financieros.voided_at')
            ->select('cobros.servicio_id')
            ->selectRaw('SUM(movimientos_financieros.amount) as total_paid')
            ->groupBy('cobros.servicio_id');
        $clientsWithDebt = DB::table('servicios')
            ->join('clientes', 'clientes.id', '=', 'servicios.cliente_id')
            ->leftJoinSub($paidByService, 'service_payments', function ($join) {
                $join->on('service_payments.servicio_id', '=', 'servicios.id');
            })
            ->select('clientes.id', 'clientes.name')
            ->selectRaw(
                'SUM(CASE WHEN servicios.total_amount - COALESCE(service_payments.total_paid, 0) > 0 '
                .'THEN servicios.total_amount - COALESCE(service_payments.total_paid, 0) ELSE 0 END) as total_due'
            )
            ->groupBy('clientes.id', 'clientes.name')
            ->havingRaw(
                'SUM(CASE WHEN servicios.total_amount - COALESCE(service_payments.total_paid, 0) > 0 '
                .'THEN servicios.total_amount - COALESCE(service_payments.total_paid, 0) ELSE 0 END) > 0'
            )
            ->orderByDesc('total_due')
            ->orderBy('clientes.name')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'incomeThisMonth' => ImporteDecimal::desdeUnidades($incomeCents, 2),
            'expensesThisMonth' => ImporteDecimal::desdeUnidades($expenseCents, 2),
            'netCashThisMonth' => ImporteDecimal::desdeUnidades($incomeCents - $expenseCents, 2),
            'availableBalance' => ImporteDecimal::desdeUnidades(
                $openingBalanceCents + $allTimeIncomeCents - $allTimeExpenseCents,
                2
            ),
            'currency' => $configuration?->currency ?: 'Bs',
            'accountsReceivable' => ImporteDecimal::desdeUnidades(max(0, $pendingCents), 2),
            'accountsPayable' => ImporteDecimal::desdeUnidades(
                max(0, $purchaseDueCents - $purchasePaidCents + $payrollDueCents - $payrollPaidCents),
                2
            ),
            'purchasePayable' => ImporteDecimal::desdeUnidades(
                max(0, $purchaseDueCents - $purchasePaidCents),
                2
            ),
            'payrollPayable' => ImporteDecimal::desdeUnidades(
                max(0, $payrollDueCents - $payrollPaidCents),
                2
            ),
            'pendingServiceCount' => $pendingServiceCount,
            'pendingPurchaseCount' => $pendingPurchaseCount,
            'pendingPayrollCount' => $pendingPayrollCount,
            'servicesThisMonth' => $servicesThisMonth->count(),
            'servicesBilledThisMonth' => ImporteDecimal::desdeUnidades(
                ImporteDecimal::aUnidades((string) $servicesThisMonth->sum('total_amount'), 2),
                2
            ),
            'purchasesThisMonth' => $purchasesThisMonth->count(),
            'purchasesAmountThisMonth' => ImporteDecimal::desdeUnidades(
                ImporteDecimal::aUnidades((string) $purchasesThisMonth->sum('total_amount'), 2),
                2
            ),
            'purchasePaymentsThisMonth' => ImporteDecimal::desdeUnidades($purchasePaymentsThisMonthCents, 2),
            'otherIncomesThisMonth' => $otherIncomeThisMonth->count(),
            'otherIncomeCashThisMonth' => ImporteDecimal::desdeUnidades($otherIncomeCashThisMonthCents, 2),
            'directExpensesThisMonth' => $expensesThisMonthQuery->count(),
            'directExpensesAmountThisMonth' => ImporteDecimal::desdeUnidades($directExpensesThisMonthCents, 2),
            'payrollPeriodsThisMonth' => $periodsThisMonth,
            'payrollCashThisMonth' => ImporteDecimal::desdeUnidades($payrollCashThisMonthCents, 2),
            'topPayingClients' => $topPayingClients,
            'clientsWithDebt' => $clientsWithDebt,
            'activeMachinery' => Maquinaria::query()->where('status', '!=', 'inactiva')->count(),
            'activeClients' => Cliente::query()->where('is_active', true)->count(),
            'activeWorkers' => Trabajador::query()->where('is_active', true)->count(),
            'activeProviders' => Proveedor::query()->where('is_active', true)->count(),
        ]);
    }
}
