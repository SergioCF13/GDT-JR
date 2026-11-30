<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Maquinaria;
use App\Models\MovimientoFinanciero;
use App\Models\ReciboCobro;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CobrosClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_pay_multiple_services_and_download_a_consolidated_pdf(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente de prueba']);
        $machine = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $firstService = $this->createService($client, $machine, 'SRV-00000001', '100.00');
        $secondService = $this->createService($client, $machine, 'SRV-00000002', '250.00');

        $this->actingAs($user)
            ->get(route('cobros-clientes.create', ['cliente_id' => $client->id]))
            ->assertOk()
            ->assertSee('SRV-00000001')
            ->assertSee('SRV-00000002');

        $this->post(route('cobros-clientes.store'), [
            'cliente_id' => $client->id,
            'payment_date' => '2026-10-31',
            'payment_method' => 'transferencia',
            'reference' => 'TRX-123',
            'selected_service_ids' => [$firstService->id, $secondService->id],
            'amounts' => [
                $firstService->id => '100.00',
                $secondService->id => '120.50',
            ],
        ])->assertRedirect();

        $receipt = ReciboCobro::query()->with('cobros')->firstOrFail();
        $this->assertSame('REC-00000001', $receipt->receipt_number);
        $this->assertSame('220.50', $receipt->total_amount);
        $this->assertCount(2, $receipt->cobros);
        $this->assertSame('cobrado', $firstService->fresh()->status);
        $this->assertSame('parcial', $secondService->fresh()->status);
        $this->assertSame(2, MovimientoFinanciero::query()->count());
        $this->assertDatabaseHas('movimientos_financieros', [
            'direction' => 'ingreso',
            'amount' => '100.00',
            'description' => 'Recibo REC-00000001 por SRV-00000001',
        ]);

        $this->get(route('cobros-clientes.pdf', $receipt))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);

        $this->actingAs($user)->get(route('servicios.index'))
            ->assertOk()
            ->assertSee('Comprobantes')
            ->assertSee('Ver comprobante')
            ->assertSee('Imprimir / descargar')
            ->assertSee(route('cobros.pdf', $receipt->cobros->first()), false);

        $this->get(route('cobros.pdf', $receipt->cobros->first()))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);

        $previewResponse = $this->get(route('cobros.pdf', [
            'cobro' => $receipt->cobros->first(),
            'inline' => 1,
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', $previewResponse->headers->get('content-disposition'));
    }

    public function test_service_payment_receipt_displays_all_service_details(): void
    {
        $client = Cliente::query()->create(['name' => 'Cliente de prueba']);
        $machine = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $service = $this->createService($client, $machine, 'SRV-00000001', '100.00');
        $service->update([
            'location' => 'Parcela norte',
            'quantity' => '2.500',
            'unit' => 'hectáreas',
            'unit_price' => '40.00',
            'observations' => 'Nivelación del terreno',
        ]);
        $payment = $service->cobros()->create([
            'receipt_number' => 'COB-00000001',
            'payment_date' => '2026-10-31',
            'amount' => '50.00',
            'payment_method' => 'transferencia',
            'observations' => 'Abono inicial',
        ]);
        $payment->load(['servicio.cliente', 'servicio.maquinaria', 'movimiento']);

        $html = view('cobros-clientes.cobro-pdf', [
            'cobro' => $payment,
            'empresa' => null,
            'logoDataUri' => null,
        ])->render();

        $this->assertStringContainsString('Fecha del trabajo:', $html);
        $this->assertStringContainsString('31/10/2026', $html);
        $this->assertStringContainsString('Parcela norte', $html);
        $this->assertStringContainsString('2,500 hectáreas', $html);
        $this->assertStringContainsString('Bs 40,00', $html);
        $this->assertStringContainsString('Bs 100,00', $html);
        $this->assertStringContainsString('Nivelación del terreno', $html);
        $this->assertStringContainsString('Abono inicial', $html);
    }

    public function test_grouped_payment_rejects_an_amount_above_a_service_balance_without_partial_records(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente de prueba']);
        $machine = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $firstService = $this->createService($client, $machine, 'SRV-00000001', '100.00');
        $secondService = $this->createService($client, $machine, 'SRV-00000002', '50.00');

        $this->actingAs($user)
            ->from(route('cobros-clientes.create', ['cliente_id' => $client->id]))
            ->post(route('cobros-clientes.store'), [
                'cliente_id' => $client->id,
                'payment_date' => '2026-10-31',
                'payment_method' => 'efectivo',
                'selected_service_ids' => [$firstService->id, $secondService->id],
                'amounts' => [
                    $firstService->id => '90.00',
                    $secondService->id => '60.00',
                ],
            ])
            ->assertSessionHasErrors('payments.'.$secondService->id.'.amount');

        $this->assertSame(0, ReciboCobro::query()->count());
        $this->assertSame(0, MovimientoFinanciero::query()->count());
        $this->assertSame('pendiente', $firstService->fresh()->status);
        $this->assertSame('pendiente', $secondService->fresh()->status);
    }

    public function test_only_administrator_can_delete_a_service_without_payments(): void
    {
        $client = Cliente::query()->create(['name' => 'Cliente']);
        $machine = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $service = $this->createService($client, $machine, 'SRV-DELETE-01', '100.00');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_OPERATOR]))
            ->delete(route('servicios.destroy', $service))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]))
            ->delete(route('servicios.destroy', $service))
            ->assertRedirect(route('servicios.index'));

        $this->assertDatabaseMissing('servicios', ['id' => $service->id]);
    }

    public function test_service_with_a_payment_cannot_be_deleted_even_by_an_administrator(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $client = Cliente::query()->create(['name' => 'Cliente']);
        $machine = Maquinaria::query()->create(['name' => 'Tractor', 'type' => 'Tractor']);
        $service = $this->createService($client, $machine, 'SRV-DELETE-02', '100.00');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_OPERATOR]))
            ->post(route('servicios.cobrar', $service), [
                'payment_date' => '2026-10-31',
                'amount' => '25.00',
                'payment_method' => 'efectivo',
            ]);

        $this->actingAs($admin)
            ->from(route('servicios.index'))
            ->delete(route('servicios.destroy', $service))
            ->assertSessionHasErrors('servicio');

        $this->assertDatabaseHas('servicios', ['id' => $service->id]);
        $this->assertSame(1, MovimientoFinanciero::query()->count());
    }

    private function createService(Cliente $client, Maquinaria $machine, string $number, string $amount): Servicio
    {
        return Servicio::query()->create([
            'service_number' => $number,
            'cliente_id' => $client->id,
            'maquinaria_id' => $machine->id,
            'work_date' => '2026-10-31',
            'service_type' => 'Trabajo agrícola',
            'quantity' => '1.000',
            'unit' => 'hectárea',
            'unit_price' => $amount,
            'total_amount' => $amount,
            'status' => 'pendiente',
        ]);
    }
}
