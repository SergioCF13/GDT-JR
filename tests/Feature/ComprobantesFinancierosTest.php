<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Egreso;
use App\Models\Maquinaria;
use App\Models\MovimientoFinanciero;
use App\Models\OtroIngreso;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\PeriodoPago;
use App\Models\Proveedor;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprobantesFinancierosTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_modules_show_view_and_print_links_and_generate_pdf_receipts(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_OPERATOR]));
        $provider = Proveedor::query()->create(['name' => 'Proveedor de prueba']);
        $machine = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $worker = Trabajador::query()->create(['name' => 'Trabajador de prueba']);
        $purchase = Compra::query()->create([
            'proveedor_id' => $provider->id,
            'maquinaria_id' => $machine->id,
            'purchase_date' => '2026-10-31',
            'item_name' => 'Filtro de aceite',
            'quantity' => '2.000',
            'unit_price' => '50.00',
            'total_amount' => '100.00',
            'payment_status' => 'parcial',
        ]);
        $purchasePayment = $purchase->pagos()->create([
            'receipt_number' => 'PCO-00000001',
            'payment_date' => '2026-10-31',
            'amount' => '40.00',
            'payment_method' => 'efectivo',
        ]);
        $purchasePayment->movimiento()->create($this->movement('egreso', '40.00', 'Pago compra'));

        $income = OtroIngreso::query()->create([
            'receipt_number' => 'ING-00000001',
            'income_date' => '2026-10-31',
            'category' => 'alquiler',
            'description' => 'Alquiler de equipo',
            'amount' => '75.00',
            'payer' => 'Pagador de prueba',
            'payment_method' => 'efectivo',
        ]);
        $income->movimiento()->create($this->movement('ingreso', '75.00', 'Ingreso adicional'));

        $expense = Egreso::query()->create([
            'receipt_number' => 'EGR-00000001',
            'expense_date' => '2026-10-31',
            'category' => 'combustible',
            'description' => 'Combustible de prueba',
            'amount' => '25.00',
            'beneficiary' => 'Estación de servicio',
            'maquinaria_id' => $machine->id,
            'payment_method' => 'efectivo',
        ]);
        $expense->movimiento()->create($this->movement('egreso', '25.00', 'Gasto'));

        $payPeriod = PeriodoPago::query()->create([
            'trabajador_id' => $worker->id,
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'agreed_amount' => '500.00',
            'deductions' => '0.00',
            'total_due' => '500.00',
            'payment_status' => 'parcial',
        ]);
        $workerPayment = $payPeriod->pagos()->create([
            'receipt_number' => 'PTR-00000001',
            'payment_date' => '2026-10-31',
            'amount' => '200.00',
            'payment_type' => 'pago',
            'payment_method' => 'efectivo',
        ]);
        $workerPayment->movimiento()->create($this->movement('egreso', '200.00', 'Pago de sueldo'));

        $this->get(route('compras.index'))->assertOk()
            ->assertSee('Ver compra')
            ->assertSee('Imprimir / descargar');
        $this->get(route('ingresos.index'))->assertOk()->assertSee('Imprimir / descargar');
        $this->get(route('egresos.index'))->assertOk()->assertSee('Imprimir / descargar');
        $this->get(route('pagos-trabajadores.index'))->assertOk()->assertSee('Ver comprobante');

        foreach ([
            ['comprobantes.compras', 'compra', $purchase, sprintf('COM-%08d', $purchase->id)],
            ['comprobantes.pagos-compras', 'pago', $purchasePayment, $purchasePayment->receipt_number],
            ['comprobantes.ingresos', 'ingreso', $income, $income->receipt_number],
            ['comprobantes.egresos', 'egreso', $expense, $expense->receipt_number],
            ['comprobantes.pagos-trabajadores', 'pago', $workerPayment, $workerPayment->receipt_number],
        ] as [$route, $parameter, $record, $number]) {
            $this->get(route($route, [$parameter => $record]))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertHeader('content-disposition', 'attachment; filename='.$number.'.pdf');

            $this->get(route($route, [$parameter => $record, 'inline' => 1]))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertHeader('content-disposition', 'inline; filename='.$number.'.pdf');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function movement(string $direction, string $amount, string $category): array
    {
        return [
            'direction' => $direction,
            'amount' => $amount,
            'movement_date' => '2026-10-31',
            'category' => $category,
            'description' => $category,
            'payment_method' => 'efectivo',
        ];
    }
}
