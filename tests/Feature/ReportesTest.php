<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Compra;
use App\Models\Egreso;
use App\Models\Maquinaria;
use App\Models\OtroIngreso;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\PeriodoPago;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_download_filtered_service_pdf(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente reporte']);
        $machinery = Maquinaria::query()->create(['name' => 'Tractor reporte', 'type' => 'Tractor']);
        Servicio::query()->create([
            'service_number' => 'SRV-00000001',
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
            'work_date' => '2026-10-30',
            'service_type' => 'Cosecha',
            'quantity' => '2.000',
            'unit' => 'hectáreas',
            'unit_price' => '100.00',
            'total_amount' => '200.00',
            'status' => 'pendiente',
        ]);

        $response = $this->actingAs($admin)->get(route('reportes.servicios', [
            'from' => '2026-10-01',
            'to' => '2026-10-31',
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
        ]));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_operators_cannot_download_financial_reports(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $this->actingAs($operator)->get(route('reportes.financieros'))->assertForbidden();
    }

    public function test_administrator_can_download_financial_pdf(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

        $response = $this->actingAs($admin)->get(route('reportes.financieros'));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_financial_pdf_includes_every_recorded_income_and_expense_type(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente reporte']);
        $machinery = Maquinaria::query()->create(['name' => 'Tractor reporte', 'type' => 'Tractor']);
        $service = Servicio::query()->create([
            'service_number' => 'SRV-00000001',
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
            'work_date' => '2026-10-30',
            'service_type' => 'Cosecha',
            'quantity' => '2.000',
            'unit' => 'hectáreas',
            'unit_price' => '100.00',
            'total_amount' => '200.00',
            'status' => 'pendiente',
        ]);
        $cobro = Cobro::query()->create([
            'servicio_id' => $service->id,
            'payment_date' => '2026-10-30',
            'amount' => '50.00',
            'payment_method' => 'efectivo',
        ]);
        $cobro->movimiento()->create([
            'direction' => 'ingreso',
            'amount' => '50.00',
            'movement_date' => '2026-10-30',
            'category' => 'Cobro de servicio',
            'description' => 'Cobro de servicio',
            'payment_method' => 'efectivo',
        ]);

        $income = OtroIngreso::query()->create([
            'income_date' => '2026-10-30',
            'category' => 'Renta',
            'description' => 'Ingreso adicional',
            'amount' => '25.00',
            'payer' => 'Pagador reporte',
            'payment_method' => 'efectivo',
        ]);
        $income->movimiento()->create([
            'direction' => 'ingreso',
            'amount' => '25.00',
            'movement_date' => '2026-10-30',
            'category' => 'Renta',
            'description' => 'Ingreso adicional',
            'payment_method' => 'efectivo',
        ]);

        $expense = Egreso::query()->create([
            'expense_date' => '2026-10-30',
            'category' => 'Combustible',
            'description' => 'Compra de combustible',
            'amount' => '10.00',
            'beneficiary' => 'Beneficiario reporte',
            'maquinaria_id' => $machinery->id,
            'payment_method' => 'efectivo',
        ]);
        $expense->movimiento()->create([
            'direction' => 'egreso',
            'amount' => '10.00',
            'movement_date' => '2026-10-30',
            'category' => 'Combustible',
            'description' => 'Compra de combustible',
            'payment_method' => 'efectivo',
        ]);

        $provider = Proveedor::query()->create(['name' => 'Proveedor reporte']);
        $purchase = Compra::query()->create([
            'proveedor_id' => $provider->id,
            'purchase_date' => '2026-10-30',
            'item_name' => 'Repuesto reporte',
            'quantity' => '1.000',
            'unit_price' => '20.00',
            'total_amount' => '20.00',
        ]);
        $purchasePayment = PagoCompra::query()->create([
            'compra_id' => $purchase->id,
            'payment_date' => '2026-10-30',
            'amount' => '20.00',
            'payment_method' => 'efectivo',
        ]);
        $purchasePayment->movimiento()->create([
            'direction' => 'egreso',
            'amount' => '20.00',
            'movement_date' => '2026-10-30',
            'category' => 'Pago de compra',
            'description' => 'Pago de compra',
            'payment_method' => 'efectivo',
        ]);

        $workerId = DB::table('trabajadores')->insertGetId([
            'name' => 'Trabajador reporte',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $payPeriod = PeriodoPago::query()->create([
            'trabajador_id' => $workerId,
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'agreed_amount' => '100.00',
            'deductions' => '0.00',
            'total_due' => '100.00',
        ]);
        $payrollPayment = PagoTrabajador::query()->create([
            'periodo_pago_id' => $payPeriod->id,
            'payment_date' => '2026-10-30',
            'amount' => '15.00',
            'payment_type' => 'pago',
            'payment_method' => 'efectivo',
        ]);
        $payrollPayment->movimiento()->create([
            'direction' => 'egreso',
            'amount' => '15.00',
            'movement_date' => '2026-10-30',
            'category' => 'Pago de sueldo',
            'description' => 'Pago de sueldo',
            'payment_method' => 'efectivo',
        ]);

        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        $pdf->shouldReceive('download')->once()->with('reporte-financiero.pdf')->andReturn(new Response('PDF'));
        Pdf::shouldReceive('loadView')
            ->once()
            ->withArgs(function (string $view, array $data): bool {
                $this->assertSame('reportes.financieros-pdf', $view);
                $this->assertEqualsCanonicalizing([
                    'Cobro de servicio',
                    'Renta',
                    'Combustible',
                    'Pago de compra',
                    'Pago de sueldo',
                ], $data['movements']->pluck('category')->all());
                $movementsByCategory = $data['movements']->keyBy('category');
                $this->assertStringContainsString('Cliente Cliente reporte', $movementsByCategory['Cobro de servicio']->related_detail);
                $this->assertStringContainsString('Pagador Pagador reporte', $movementsByCategory['Renta']->related_detail);
                $this->assertStringContainsString('Beneficiario Beneficiario reporte', $movementsByCategory['Combustible']->related_detail);
                $this->assertStringContainsString('Proveedor Proveedor reporte', $movementsByCategory['Pago de compra']->related_detail);
                $this->assertStringContainsString('Trabajador Trabajador reporte', $movementsByCategory['Pago de sueldo']->related_detail);
                $this->assertSame('75.00', $data['incomeTotal']);
                $this->assertSame('45.00', $data['expenseTotal']);
                $this->assertSame('30.00', $data['netTotal']);

                $html = view($view, $data)->render();
                $this->assertStringContainsString('Estado', $html);
                $this->assertStringContainsString('Pagado', $html);
                $this->assertStringContainsString('Cobrado', $html);
                $this->assertStringNotContainsString('Referencia de pago', $html);
                $this->assertLessThan(strpos($html, 'Cobro de servicio'), strpos($html, 'INGRESOS'));
                $this->assertLessThan(strpos($html, 'Total de ingresos:'), strpos($html, 'Cobro de servicio'));
                $this->assertLessThan(strpos($html, 'GASTOS'), strpos($html, 'Total de ingresos:'));
                $this->assertLessThan(strpos($html, 'Pago de compra'), strpos($html, 'GASTOS'));
                $this->assertLessThan(strpos($html, 'Total de gastos:'), strpos($html, 'Pago de compra'));
                $this->assertLessThan(strpos($html, 'COMPARACIÓN Y SALDO'), strpos($html, 'Total de gastos:'));
                $this->assertLessThan(strpos($html, 'Saldo (ingresos menos gastos):'), strpos($html, 'COMPARACIÓN Y SALDO'));

                return true;
            })
            ->andReturn($pdf);

        $this->actingAs($admin)->get(route('reportes.financieros'))->assertOk()->assertSee('PDF');
    }
}
