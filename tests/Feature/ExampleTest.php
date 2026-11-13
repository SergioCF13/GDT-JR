<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_first_visit_redirects_to_initial_setup(): void
    {
        $this->get('/')->assertRedirect(route('setup.initial'));
    }

    public function test_initial_setup_creates_an_administrator_and_disables_setup(): void
    {
        $response = $this->post(route('setup.initial.store'), [
            'name' => 'Administradora',
            'email' => 'admin@example.test',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.test',
            'role' => 'administrador',
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('setup.initial'))->assertRedirect(route('login'));
    }

    public function test_initial_setup_page_renders_when_no_users_exist(): void
    {
        $this->get(route('setup.initial'))
            ->assertOk()
            ->assertSee('Configuración inicial');
    }

    public function test_users_must_authenticate_to_view_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_page_and_authenticated_dashboard_render(): void
    {
        $user = User::factory()->create();

        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel de control')
            ->assertSee('Ingresos cobrados este mes')
            ->assertSee('Clientes activos');
    }

    public function test_login_authenticates_the_user(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'a-strong-password-123',
            'role' => User::ROLE_OPERATOR,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'a-strong-password-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_administrator_middleware_rejects_operators(): void
    {
        Route::middleware(['auth', 'administrator'])->get('/__test/administration', fn () => 'allowed');

        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $this->actingAs($operator)->get('/__test/administration')->assertForbidden();
    }

    public function test_administrator_can_manage_clients_without_deleting_history(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);

        $this->actingAs($admin)->post(route('clientes.store'), [
            'name' => 'Cliente de prueba',
        ])->assertRedirect(route('clientes.index'));

        $this->assertDatabaseHas('clientes', ['name' => 'Cliente de prueba', 'created_by' => $admin->id]);
        $clientId = \App\Models\Cliente::query()->value('id');

        $this->put(route('clientes.update', $clientId), [
            'name' => 'Cliente actualizado',
        ])->assertRedirect(route('clientes.index'));
        $this->get(route('clientes.index', ['search' => 'actualizado']))->assertSee('Cliente actualizado');

        $this->delete(route('clientes.destroy', $clientId))->assertRedirect(route('clientes.index'));
        $this->assertDatabaseHas('clientes', ['id' => $clientId, 'is_active' => false]);
    }

    public function test_clients_and_workers_only_have_a_name_as_a_business_attribute(): void
    {
        foreach ([
            'clientes' => ['tax_id', 'phone', 'address', 'locality', 'notes'],
            'trabajadores' => [
                'full_name',
                'identity_number',
                'phone',
                'position',
                'hire_date',
                'remuneration_type',
                'agreed_rate',
            ],
        ] as $table => $removedColumns) {
            foreach ($removedColumns as $column) {
                $this->assertFalse(Schema::hasColumn($table, $column), "{$table}.{$column} should not exist.");
            }

            $this->assertTrue(Schema::hasColumn($table, 'name'));
        }
    }

    public function test_administrator_can_manage_machinery_and_deactivation_preserves_status(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]));

        $this->post(route('maquinarias.store'), [
            'name' => 'Tractor de prueba',
            'type' => 'Tractor',
            'status' => 'disponible',
        ])->assertRedirect(route('maquinarias.index'));

        $machineryId = \App\Models\Maquinaria::query()->value('id');
        $this->delete(route('maquinarias.destroy', $machineryId))->assertRedirect(route('maquinarias.index'));
        $this->assertDatabaseHas('maquinarias', ['id' => $machineryId, 'status' => 'inactiva']);
    }

    public function test_administrator_can_manage_workers_and_providers(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]));

        $this->post(route('trabajadores.store'), [
            'name' => 'Trabajador de prueba',
        ])->assertRedirect(route('trabajadores.index'));

        $workerId = \App\Models\Trabajador::query()->value('id');
        $this->assertDatabaseHas('trabajadores', ['id' => $workerId, 'name' => 'Trabajador de prueba']);
        $this->put(route('trabajadores.update', $workerId), [
            'name' => 'Trabajador actualizado',
        ])->assertRedirect(route('trabajadores.index'));
        $this->delete(route('trabajadores.destroy', $workerId))->assertRedirect(route('trabajadores.index'));
        $this->assertDatabaseHas('trabajadores', ['id' => $workerId, 'is_active' => false, 'name' => 'Trabajador actualizado']);

        $this->post(route('proveedores.store'), [
            'name' => 'Proveedor de prueba',
            'tax_id' => 'NIT-200',
            'type' => 'Repuestos',
        ])->assertRedirect(route('proveedores.index'));

        $providerId = \App\Models\Proveedor::query()->value('id');
        $this->put(route('proveedores.update', $providerId), [
            'name' => 'Proveedor actualizado',
            'tax_id' => 'NIT-200',
            'type' => 'Repuestos',
        ])->assertRedirect(route('proveedores.index'));
        $this->delete(route('proveedores.destroy', $providerId))->assertRedirect(route('proveedores.index'));
        $this->assertDatabaseHas('proveedores', ['id' => $providerId, 'is_active' => false, 'name' => 'Proveedor actualizado']);
    }

    public function test_operators_cannot_manage_catalogs(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $this->actingAs($operator)->get(route('clientes.index'))->assertForbidden();
        $this->actingAs($operator)->post(route('clientes.store'), ['name' => 'Prohibido'])->assertForbidden();
    }

    public function test_administrator_can_create_operator_accounts_but_cannot_demote_last_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        $this->actingAs($admin);

        $this->post(route('usuarios.store'), [
            'name' => 'Operador',
            'email' => 'operator2@example.test',
            'role' => User::ROLE_OPERATOR,
            'password' => 'another-strong-password',
            'password_confirmation' => 'another-strong-password',
        ])->assertRedirect(route('usuarios.index'));
        $this->assertDatabaseHas('users', ['email' => 'operator2@example.test', 'role' => User::ROLE_OPERATOR]);

        $this->put(route('usuarios.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => User::ROLE_OPERATOR,
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => User::ROLE_ADMINISTRATOR]);
    }

    public function test_only_administrators_can_manage_company_settings(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]);
        Storage::fake('public');

        $this->actingAs($admin)->put(route('configuracion.update'), [
            'company_name' => 'Servicios Agrícolas',
            'address' => 'Santa Cruz',
            'phone' => '70000000',
            'currency' => 'Bs',
            'opening_balance' => '500.00',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect(route('configuracion.edit'));

        $this->assertDatabaseHas('configuraciones', [
            'company_name' => 'Servicios Agrícolas',
            'currency' => 'Bs',
            'opening_balance' => '500.00',
        ]);
        $logoPath = \App\Models\Configuracion::query()->value('logo_path');
        $this->assertIsString($logoPath);
        $this->assertTrue(Storage::disk('public')->exists($logoPath));

        $this->put(route('configuracion.update'), [
            'company_name' => 'Servicios Agrícolas',
            'currency' => 'Bs',
            'opening_balance' => '1000.00',
        ])->assertRedirect(route('configuracion.edit'));
        $this->assertDatabaseHas('configuraciones', ['opening_balance' => '500.00']);

        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $this->actingAs($operator)->get(route('configuracion.edit'))->assertForbidden();
    }

}
