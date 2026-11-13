<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InitialAdministratorController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CobroClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EgresoController;
use App\Http\Controllers\MaquinariaController;
use App\Http\Controllers\MovimientoFinancieroController;
use App\Http\Controllers\OtroIngresoController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ComprobanteFinancieroController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\PagoTrabajadorController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\TrabajadorController;
use App\Http\Controllers\UsuarioController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route(User::query()->exists() ? 'login' : 'setup.initial');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');

    Route::get('/configuracion-inicial', [InitialAdministratorController::class, 'create'])
        ->name('setup.initial');
    Route::post('/configuracion-inicial', [InitialAdministratorController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('setup.initial.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::resource('servicios', ServicioController::class)->only(['index', 'create', 'store']);
    Route::post('/servicios/{servicio}/cobros', [ServicioController::class, 'cobrar'])->name('servicios.cobrar');
    Route::get('/cobros-clientes', [CobroClienteController::class, 'index'])->name('cobros-clientes.index');
    Route::get('/cobros-clientes/crear', [CobroClienteController::class, 'create'])->name('cobros-clientes.create');
    Route::post('/cobros-clientes', [CobroClienteController::class, 'store'])->name('cobros-clientes.store');
    Route::get('/cobros-clientes/{recibo}/pdf', [CobroClienteController::class, 'pdf'])->name('cobros-clientes.pdf');
    Route::get('/cobros/{cobro}/pdf', [CobroClienteController::class, 'cobroPdf'])->name('cobros.pdf');
    Route::resource('egresos', EgresoController::class)->only(['index', 'create', 'store']);
    Route::resource('ingresos', OtroIngresoController::class)->only(['index', 'create', 'store']);
    Route::resource('compras', CompraController::class)->only(['index', 'create', 'store']);
    Route::post('/compras/{compra}/pagos', [CompraController::class, 'pagar'])->name('compras.pagar');
    Route::get('/comprobantes/compras/{compra}', [ComprobanteFinancieroController::class, 'compra'])->name('comprobantes.compras');
    Route::get('/comprobantes/pagos-compras/{pago}', [ComprobanteFinancieroController::class, 'pagoCompra'])->name('comprobantes.pagos-compras');
    Route::get('/comprobantes/ingresos/{ingreso}', [ComprobanteFinancieroController::class, 'ingreso'])->name('comprobantes.ingresos');
    Route::get('/comprobantes/egresos/{egreso}', [ComprobanteFinancieroController::class, 'egreso'])->name('comprobantes.egresos');
    Route::get('/comprobantes/pagos-trabajadores/{pago}', [ComprobanteFinancieroController::class, 'pagoTrabajador'])->name('comprobantes.pagos-trabajadores');
    Route::get('/pagos-trabajadores', [PagoTrabajadorController::class, 'index'])->name('pagos-trabajadores.index');
    Route::post('/periodos-pago/{periodoPago}/pagos', [PagoTrabajadorController::class, 'pagar'])->name('pagos-trabajadores.pagar');
    Route::middleware('administrator')->group(function () {
        Route::get('/servicios/{servicio}/edit', [ServicioController::class, 'edit'])->name('servicios.edit');
        Route::put('/servicios/{servicio}', [ServicioController::class, 'update'])->name('servicios.update');
        Route::delete('/servicios/{servicio}', [ServicioController::class, 'destroy'])->name('servicios.destroy');
        Route::get('/configuracion', [ConfiguracionController::class, 'edit'])->name('configuracion.edit');
        Route::put('/configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');
        Route::post('/movimientos-financieros/{movimiento}/anular', [MovimientoFinancieroController::class, 'anular'])
            ->name('movimientos-financieros.anular');
        Route::get('/reportes', [ReportesController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/financieros', [ReportesController::class, 'financieros'])->name('reportes.financieros');
        Route::get('/reportes/servicios', [ReportesController::class, 'servicios'])->name('reportes.servicios');
    });

    Route::middleware('administrator')->group(function () {
        Route::get('/pagos-trabajadores/crear', [PagoTrabajadorController::class, 'create'])->name('pagos-trabajadores.create');
        Route::post('/pagos-trabajadores', [PagoTrabajadorController::class, 'store'])->name('pagos-trabajadores.store');
        Route::resource('clientes', ClienteController::class)->except(['show']);
        Route::resource('maquinarias', MaquinariaController::class)->except(['show']);
        Route::resource('trabajadores', TrabajadorController::class)
            ->except(['show'])
            ->parameters(['trabajadores' => 'trabajador']);
        Route::resource('proveedores', ProveedorController::class)
            ->except(['show'])
            ->parameters(['proveedores' => 'proveedor']);
        Route::resource('usuarios', UsuarioController::class)
            ->except(['show', 'destroy'])
            ->parameters(['usuarios' => 'usuario']);
    });
});
