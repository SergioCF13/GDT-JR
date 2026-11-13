<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_open_all_implemented_module_pages_and_forms(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMINISTRATOR]));

        foreach ([
            'clientes.index',
            'maquinarias.index',
            'trabajadores.index',
            'proveedores.index',
            'usuarios.index',
            'servicios.index',
            'egresos.index',
            'ingresos.index',
            'compras.index',
            'pagos-trabajadores.index',
            'reportes.index',
            'configuracion.edit',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        foreach ([
            'clientes.create',
            'maquinarias.create',
            'trabajadores.create',
            'proveedores.create',
            'usuarios.create',
            'servicios.create',
            'egresos.create',
            'ingresos.create',
            'compras.create',
            'pagos-trabajadores.create',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
