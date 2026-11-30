<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Cobro;
use App\Models\Egreso;
use App\Models\Maquinaria;
use App\Models\MovimientoFinanciero;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\OtroIngreso;
use App\Models\PeriodoPago;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\Finanzas\ImporteDecimal;
use Tests\TestCase;

class ServiciosFinancierosTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_service_is_a_receivable_not_cash_until_partial_payments_are_received(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $cliente = Cliente::query()->create(['name' => 'Juan Pérez']);
        $maquinaria = Maquinaria::query()->create([
            'name' => 'Cosechadora John Deere',
            'type' => 'Cosechadora',
        ]);
        $this->actingAs($user);

        $this->post(route('servicios.store'), [
            'cliente_id' => $cliente->id,
            'maquinaria_id' => $maquinaria->id,
            'work_date' => '2026-10-31',
            'service_type' => 'Cosecha de soya',
            'location' => 'Comunidad',
            'quantity' => '50',
            'unit' => 'hectáreas',
            'unit_price' => '350',
        ])->assertRedirect(route('servicios.index'));

        $servicio = Servicio::query()->firstOrFail();
        $this->assertSame('SRV-00000001', $servicio->service_number);
        $this->assertSame('17500.00', $servicio->total_amount);
        $this->assertSame('pendiente', $servicio->status);
        $this->assertSame(0, MovimientoFinanciero::query()->count());

        $this->post(route('servicios.cobrar', $servicio), [
            'payment_date' => '2026-10-31',
            'amount' => '10000.00',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('servicios.index'));

        $this->post(route('servicios.cobrar', $servicio), [
            'payment_date' => '2026-10-31',
            'amount' => '5000.00',
            'payment_method' => 'qr',
        ])->assertRedirect(route('servicios.index'));

        $this->assertSame('parcial', $servicio->fresh()->status);
        $this->assertSame(1500000, ImporteDecimal::aUnidades(
            (string) MovimientoFinanciero::query()->sum('amount'),
            2
        ));
        $this->assertSame(2, MovimientoFinanciero::query()->count());

        $this->from(route('servicios.index'))
            ->post(route('servicios.cobrar', $servicio), [
                'payment_date' => '2026-10-31',
                'amount' => '2501.00',
                'payment_method' => 'transferencia',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(2, MovimientoFinanciero::query()->count());

        $this->post(route('servicios.cobrar', $servicio), [
            'payment_date' => '2026-10-31',
            'amount' => '2500.00',
            'payment_method' => 'transferencia',
        ])->assertRedirect(route('servicios.index'));

        $this->assertSame('cobrado', $servicio->fresh()->status);
        $this->assertSame(1750000, ImporteDecimal::aUnidades(
            (string) MovimientoFinanciero::query()->sum('amount'),
            2
        ));
        $this->assertSame('COB-00000001', $servicio->cobros()->firstOrFail()->receipt_number);
    }

    public function test_service_amount_is_calculated_with_decimal_precision(): void
    {
        $user = User::factory()->create();
        $cliente = Cliente::query()->create(['name' => 'Cliente decimal']);
        $maquinaria = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);

        $this->actingAs($user)->post(route('servicios.store'), [
            'cliente_id' => $cliente->id,
            'maquinaria_id' => $maquinaria->id,
            'work_date' => '2026-10-31',
            'service_type' => 'Trabajo por hora',
            'quantity' => '1.125',
            'unit' => 'horas',
            'unit_price' => '10.10',
        ])->assertRedirect(route('servicios.index'));

        $this->assertDatabaseHas('servicios', ['total_amount' => '11.36']);
    }

    public function test_expense_is_recorded_once_in_the_cash_ledger(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $machinery = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);

        $this->actingAs($user)->post(route('egresos.store'), [
            'expense_date' => '2026-10-31',
            'category' => 'combustible',
            'description' => 'Combustible para jornada',
            'amount' => '125.50',
            'beneficiary' => 'Estación local',
            'maquinaria_id' => $machinery->id,
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('egresos.index'));

        $expense = Egreso::query()->firstOrFail();
        $this->assertSame('EGR-00000001', $expense->receipt_number);
        $this->assertSame(1, MovimientoFinanciero::query()->count());
        $this->assertDatabaseHas('movimientos_financieros', [
            'direction' => 'egreso',
            'amount' => '125.50',
            'source_type' => Egreso::class,
            'source_id' => $expense->id,
        ]);
    }

    public function test_purchase_creates_a_payable_and_only_payments_reduce_cash(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $supplier = Proveedor::query()->create(['name' => 'Repuestos del Valle']);
        $this->actingAs($user);

        $this->post(route('compras.store'), [
            'proveedor_id' => $supplier->id,
            'purchase_date' => '2026-10-31',
            'item_name' => 'Filtro de aceite',
            'quantity' => '2',
            'unit_price' => '50.00',
        ])->assertRedirect(route('compras.index'));

        $purchase = Compra::query()->firstOrFail();
        $this->assertSame('100.00', $purchase->total_amount);
        $this->assertSame(0, MovimientoFinanciero::query()->count());

        $this->post(route('compras.pagar', $purchase), [
            'payment_date' => '2026-10-31',
            'amount' => '40.00',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('compras.index'));

        $this->assertSame('parcial', $purchase->fresh()->payment_status);
        $this->assertSame(1, MovimientoFinanciero::query()->where('direction', 'egreso')->count());

        $this->post(route('compras.pagar', $purchase), [
            'payment_date' => '2026-10-31',
            'amount' => '60.00',
            'payment_method' => 'transferencia',
        ])->assertRedirect(route('compras.index'));

        $this->assertSame('pagada', $purchase->fresh()->payment_status);
        $this->assertSame(2, MovimientoFinanciero::query()->where('direction', 'egreso')->count());
    }

    public function test_worker_period_requires_administrator_and_payments_are_cash_outflows(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $worker = Trabajador::query()->create([
            'name' => 'Trabajador',
        ]);
        $this->actingAs($operator)
            ->post(route('pagos-trabajadores.store'), [])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $this->actingAs($admin)->post(route('pagos-trabajadores.store'), [
            'trabajador_id' => $worker->id,
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'agreed_amount' => '3000.00',
            'deductions' => '200.00',
        ])->assertRedirect(route('pagos-trabajadores.index'));

        $period = PeriodoPago::query()->firstOrFail();
        $this->assertSame('2800.00', $period->total_due);
        $this->assertSame(0, MovimientoFinanciero::query()->count());

        $this->actingAs($operator)->post(route('pagos-trabajadores.pagar', $period), [
            'payment_date' => '2026-10-31',
            'amount' => '2800.00',
            'payment_method' => 'transferencia',
            'payment_type' => 'anticipo',
        ])->assertRedirect(route('pagos-trabajadores.index'));

        $this->assertSame('pagado', $period->fresh()->payment_status);
        $this->assertDatabaseHas('movimientos_financieros', [
            'direction' => 'egreso',
            'category' => 'Anticipo de sueldo',
            'amount' => '2800.00',
        ]);
    }

    public function test_financial_movements_are_annulled_with_a_reason_and_restore_the_open_balance(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente anulación']);
        $machinery = Maquinaria::query()->create(['name' => 'Cosechadora', 'type' => 'Cosechadora']);
        $service = Servicio::query()->create([
            'service_number' => 'SRV-VOID-01',
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
            'work_date' => '2026-10-30',
            'service_type' => 'Cosecha',
            'quantity' => '1.000',
            'unit' => 'hectáreas',
            'unit_price' => '100.00',
            'total_amount' => '100.00',
            'status' => 'pendiente',
        ]);
        $this->actingAs($operator)->post(route('servicios.cobrar', $service), [
            'payment_date' => '2026-10-31',
            'amount' => '100.00',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('servicios.index'));
        $cashIn = MovimientoFinanciero::query()->where('source_type', Cobro::class)->firstOrFail();

        $purchase = Compra::query()->create([
            'proveedor_id' => Proveedor::query()->create(['name' => 'Proveedor anulación'])->id,
            'purchase_date' => '2026-10-31',
            'item_name' => 'Filtro',
            'quantity' => '1.000',
            'unit_price' => '20.00',
            'total_amount' => '20.00',
            'payment_status' => 'pendiente',
        ]);
        $this->post(route('compras.pagar', $purchase), [
            'payment_date' => '2026-10-31',
            'amount' => '20.00',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('compras.index'));
        $purchaseCashOut = MovimientoFinanciero::query()->where('source_type', PagoCompra::class)->firstOrFail();

        $period = PeriodoPago::query()->create([
            'trabajador_id' => Trabajador::query()->create([
                'name' => 'Trabajador anulación',
            ])->id,
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'agreed_amount' => '50.00',
            'deductions' => '0.00',
            'total_due' => '50.00',
            'payment_status' => 'pendiente',
        ]);
        $this->post(route('pagos-trabajadores.pagar', $period), [
            'payment_date' => '2026-10-31',
            'amount' => '50.00',
            'payment_method' => 'efectivo',
            'payment_type' => 'pago',
        ])->assertRedirect(route('pagos-trabajadores.index'));
        $payrollCashOut = MovimientoFinanciero::query()->where('source_type', PagoTrabajador::class)->firstOrFail();

        $this->actingAs($admin);
        foreach ([$cashIn, $purchaseCashOut, $payrollCashOut] as $movement) {
            $this->from(route('dashboard'))
                ->post(route('movimientos-financieros.anular', $movement), [
                    'reason' => 'Registro duplicado de prueba',
                ])
                ->assertRedirect(route('dashboard'));
        }

        $this->assertDatabaseHas('movimientos_financieros', [
            'id' => $cashIn->id,
            'voided_by' => $admin->id,
            'void_reason' => 'Registro duplicado de prueba',
        ]);
        $this->assertSame('pendiente', $service->fresh()->status);
        $this->assertSame('pendiente', $purchase->fresh()->payment_status);
        $this->assertSame('pendiente', $period->fresh()->payment_status);
        $this->assertSame(0, MovimientoFinanciero::query()->whereNull('voided_at')->count());

        $this->actingAs($operator)->post(route('compras.pagar', $purchase), [
            'payment_date' => '2026-10-31',
            'amount' => '20.00',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('compras.index'));
        $this->post(route('pagos-trabajadores.pagar', $period), [
            'payment_date' => '2026-10-31',
            'amount' => '50.00',
            'payment_method' => 'efectivo',
            'payment_type' => 'pago',
        ])->assertRedirect(route('pagos-trabajadores.index'));
        $this->assertSame('pagada', $purchase->fresh()->payment_status);
        $this->assertSame('pagado', $period->fresh()->payment_status);
    }

    public function test_other_income_is_counted_once_and_can_be_annulled_auditably(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $this->actingAs($operator)->post(route('ingresos.store'), [
            'income_date' => '2026-10-31',
            'category' => 'Intereses',
            'description' => 'Ingreso bancario',
            'amount' => '25.50',
            'payer' => 'Banco',
            'payment_method' => 'deposito',
        ])->assertRedirect(route('ingresos.index'));

        $income = OtroIngreso::query()->firstOrFail();
        $this->assertSame(1, MovimientoFinanciero::query()->count());
        $this->assertDatabaseHas('movimientos_financieros', [
            'direction' => 'ingreso',
            'amount' => '25.50',
            'source_id' => $income->id,
            'source_type' => OtroIngreso::class,
        ]);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]))
            ->post(route('movimientos-financieros.anular', $income->movimiento), [
                'reason' => 'Ingreso anotado por error',
            ])
            ->assertRedirect();
        $this->assertNotNull($income->movimiento->fresh()->voided_at);
    }

    public function test_dashboard_calculates_real_negative_cash_flow_and_open_balances(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente dashboard']);
        $machinery = Maquinaria::query()->create(['name' => 'Maquinaria dashboard', 'type' => 'Tractor']);
        Servicio::query()->create([
            'service_number' => 'SRV-DASH-01',
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
            'work_date' => now()->toDateString(),
            'service_type' => 'Trabajo',
            'quantity' => '1.000',
            'unit' => 'hora',
            'unit_price' => '100.00',
            'total_amount' => '100.00',
            'status' => 'pendiente',
        ]);
        Compra::query()->create([
            'proveedor_id' => Proveedor::query()->create(['name' => 'Proveedor dashboard'])->id,
            'purchase_date' => now()->toDateString(),
            'item_name' => 'Pieza',
            'quantity' => '1.000',
            'unit_price' => '50.00',
            'total_amount' => '50.00',
            'payment_status' => 'pendiente',
        ]);
        PeriodoPago::query()->create([
            'trabajador_id' => Trabajador::query()->create([
                'name' => 'Trabajador dashboard',
            ])->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'agreed_amount' => '200.00',
            'deductions' => '0.00',
            'total_due' => '200.00',
            'payment_status' => 'pendiente',
        ]);
        $this->actingAs($admin)->post(route('egresos.store'), [
            'expense_date' => now()->toDateString(),
            'category' => 'combustible',
            'description' => 'Gasto dashboard',
            'amount' => '125.50',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('egresos.index'));
        $this->assertDatabaseHas('movimientos_financieros', [
            'direction' => 'egreso',
            'amount' => '125.50',
        ]);
        $this->assertSame(1, MovimientoFinanciero::query()->whereDate('movement_date', now()->toDateString())->count());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bs -125,50')
            ->assertSee('Bs 100,00')
            ->assertSee('Bs 250,00')
            ->assertSee('Resumen de módulos del mes')
            ->assertSee('Servicios realizados')
            ->assertSee('Compras')
            ->assertSee('Otros ingresos')
            ->assertSee('Egresos directos')
            ->assertSee('Pagos de sueldo')
            ->assertSee('Pendientes por módulo')
            ->assertSee('Servicios por cobrar')
            ->assertSee('Compras por pagar')
            ->assertSee('Sueldos por pagar');
    }

    public function test_dashboard_shows_clients_ranked_by_confirmed_payments_and_remaining_debt(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $machinery = Maquinaria::query()->create(['name' => 'Maquinaria ranking', 'type' => 'Tractor']);
        $createService = function (string $clientName, string $total) use ($machinery): Servicio {
            $client = Cliente::query()->create(['name' => $clientName]);

            return Servicio::query()->create([
                'service_number' => 'SRV-RANK-'.str_pad((string) Servicio::query()->count() + 1, 4, '0', STR_PAD_LEFT),
                'cliente_id' => $client->id,
                'maquinaria_id' => $machinery->id,
                'work_date' => now()->toDateString(),
                'service_type' => 'Trabajo',
                'quantity' => '1.000',
                'unit' => 'hora',
                'unit_price' => $total,
                'total_amount' => $total,
                'status' => 'pendiente',
            ]);
        };
        $recordPayment = function (Servicio $service, string $amount, bool $voided = false) use ($user): void {
            $cobro = $service->cobros()->create([
                'payment_date' => now()->toDateString(),
                'amount' => $amount,
                'payment_method' => 'efectivo',
                'created_by' => $user->id,
            ]);
            $cobro->movimiento()->create([
                'direction' => 'ingreso',
                'amount' => $amount,
                'movement_date' => now()->toDateString(),
                'category' => 'Cobro de servicio',
                'description' => 'Pago de prueba',
                'payment_method' => 'efectivo',
                'voided_at' => $voided ? now() : null,
                'created_by' => $user->id,
            ]);
        };

        $topPayer = $createService('Pagador principal', '500.00');
        $recordPayment($topPayer, '250.00');
        $recordPayment($topPayer, '100.00', true);
        $secondPayer = $createService('Pagador secundario', '300.00');
        $recordPayment($secondPayer, '220.00');
        $createService('Cliente deuda mayor', '800.00');
        $secondHighestDebt = $createService('Cliente deuda secundaria', '700.00');
        $recordPayment($secondHighestDebt, '100.00');
        $paidOff = $createService('Cliente solvente', '100.00');
        $recordPayment($paidOff, '100.00');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Clientes que más pagaron',
                'Pagador principal',
                'Bs 250,00',
                'Pagador secundario',
                'Bs 220,00',
                'Clientes con mayor deuda',
                'Cliente deuda mayor',
                'Bs 800,00',
                'Cliente deuda secundaria',
                'Bs 600,00',
            ]);
    }

    public function test_administrator_can_edit_a_service_without_changing_its_collections(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente original']);
        $machinery = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $service = Servicio::query()->create([
            'service_number' => 'SRV-EDIT-01',
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
            'work_date' => '2026-10-30',
            'service_type' => 'Trabajo original',
            'location' => 'Lugar original',
            'quantity' => '2.000',
            'unit' => 'hectáreas',
            'unit_price' => '100.00',
            'total_amount' => '200.00',
            'status' => 'pendiente',
        ]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $this->actingAs($operator)->post(route('servicios.cobrar', $service), [
            'payment_date' => '2026-10-31',
            'amount' => '100.00',
            'payment_method' => 'efectivo',
        ])->assertRedirect(route('servicios.index'));

        $this->actingAs($admin)->get(route('servicios.edit', $service))
            ->assertOk()
            ->assertSee('Trabajo original');

        $this->put(route('servicios.update', $service), [
            'cliente_id' => $client->id,
            'maquinaria_id' => $machinery->id,
            'work_date' => '2026-10-29',
            'service_type' => 'Trabajo corregido',
            'location' => 'Lugar corregido',
            'quantity' => '3.000',
            'unit' => 'hectáreas',
            'unit_price' => '100.00',
        ])->assertRedirect(route('servicios.index'));

        $this->assertDatabaseHas('servicios', [
            'id' => $service->id,
            'service_number' => 'SRV-EDIT-01',
            'service_type' => 'Trabajo corregido',
            'total_amount' => '300.00',
            'status' => 'parcial',
        ]);
        $this->assertSame(1, $service->cobros()->count());
        $this->assertSame(1, MovimientoFinanciero::query()->where('source_type', Cobro::class)->count());
    }

    public function test_administrator_cannot_reduce_service_below_amount_already_collected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente con abono']);
        $machinery = Maquinaria::query()->create(['name' => 'Cosechadora', 'type' => 'Cosechadora']);
        $service = Servicio::query()->create([
            'service_number' => 'SRV-EDIT-02',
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
        $this->actingAs(User::factory()->create(['role' => User::ROLE_OPERATOR]))
            ->post(route('servicios.cobrar', $service), [
                'payment_date' => '2026-10-31',
                'amount' => '150.00',
                'payment_method' => 'efectivo',
            ]);

        $this->actingAs($admin)
            ->from(route('servicios.edit', $service))
            ->put(route('servicios.update', $service), [
                'cliente_id' => $client->id,
                'maquinaria_id' => $machinery->id,
                'work_date' => '2026-10-30',
                'service_type' => 'Cosecha modificada',
                'quantity' => '1.000',
                'unit' => 'hectáreas',
                'unit_price' => '100.00',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame('200.00', $service->fresh()->total_amount);
        $this->assertSame('parcial', $service->fresh()->status);
    }

    public function test_operator_cannot_edit_or_update_services(): void
    {
        $service = Servicio::query()->create([
            'cliente_id' => Cliente::query()->create(['name' => 'Cliente'])->id,
            'maquinaria_id' => Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor'])->id,
            'work_date' => '2026-10-30',
            'service_type' => 'Trabajo',
            'quantity' => '1.000',
            'unit' => 'hora',
            'unit_price' => '100.00',
            'total_amount' => '100.00',
            'status' => 'pendiente',
        ]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $this->actingAs($operator)->get(route('servicios.edit', $service))->assertForbidden();
        $this->actingAs($operator)->put(route('servicios.update', $service), [])->assertForbidden();
    }
}
