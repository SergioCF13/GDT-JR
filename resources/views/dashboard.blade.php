@extends('adminlte::page')

@section('title', 'Panel de control')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="mb-1">Panel de control</h1>
            <p class="text-body-secondary mb-0">Bienvenido, {{ auth()->user()->name }}.</p>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">
                <i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
            </button>
        </form>
    </div>
@stop

@section('content')
    <div class="row g-3">
        @foreach ([
            ['Saldo disponible', $availableBalance, 'info', 'bi bi-wallet'],
            ['Ingresos cobrados este mes', $incomeThisMonth, 'success', 'bi bi-arrow-down-left-circle'],
            ['Egresos pagados este mes', $expensesThisMonth, 'danger', 'bi bi-arrow-up-right-circle'],
            ['Flujo neto del mes', $netCashThisMonth, 'primary', 'bi bi-cash-stack'],
            ['Cuentas por cobrar', $accountsReceivable, 'warning', 'bi bi-hourglass-split'],
            ['Cuentas por pagar', $accountsPayable, 'danger', 'bi bi-credit-card'],
        ] as [$label, $amount, $color, $icon])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="info-box">
                    <span class="info-box-icon text-bg-{{ $color }}"><i class="{{ $icon }}"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $label }}</span>
                        <span class="info-box-number">{{ $currency }} {{ number_format((float) $amount, 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        @endforeach
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="info-box">
                <span class="info-box-icon text-bg-info"><i class="bi bi-gear"></i></span>
                <div class="info-box-content"><span class="info-box-text">Servicios este mes</span>
                    <span class="info-box-number">{{ $servicesThisMonth }}</span></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="info-box">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-truck"></i></span>
                <div class="info-box-content"><span class="info-box-text">Maquinaria activa</span>
                    <span class="info-box-number">{{ $activeMachinery }}</span></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="info-box">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-people"></i></span>
                <div class="info-box-content"><span class="info-box-text">Clientes activos</span>
                    <span class="info-box-number">{{ $activeClients }}</span></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="info-box">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-person-badge"></i></span>
                <div class="info-box-content"><span class="info-box-text">Trabajadores activos</span>
                    <span class="info-box-number">{{ $activeWorkers }}</span></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="info-box">
                <span class="info-box-icon text-bg-secondary"><i class="bi bi-shop"></i></span>
                <div class="info-box-content"><span class="info-box-text">Proveedores activos</span>
                    <span class="info-box-number">{{ $activeProviders }}</span></div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title fs-5 mb-0">Resumen de módulos del mes</h2>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-xl">
                            <a class="text-decoration-none text-reset" href="{{ route('servicios.index') }}">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>Servicios realizados</strong><i class="bi bi-gear-wide-connected"></i>
                                    </div>
                                    <div class="fs-4 mt-2">{{ $servicesThisMonth }}</div>
                                    <div class="small text-body-secondary">servicios registrados</div>
                                    <div class="mt-2">{{ $currency }} {{ number_format((float) $servicesBilledThisMonth, 2, ',', '.') }} facturados</div>
                                </div>
                            </a>
                        </div>
                        <div class="col-12 col-sm-6 col-xl">
                            <a class="text-decoration-none text-reset" href="{{ route('compras.index') }}">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>Compras</strong><i class="bi bi-bag"></i>
                                    </div>
                                    <div class="fs-4 mt-2">{{ $purchasesThisMonth }}</div>
                                    <div class="small text-body-secondary">compras registradas</div>
                                    <div class="mt-2">{{ $currency }} {{ number_format((float) $purchasesAmountThisMonth, 2, ',', '.') }} en compras</div>
                                    <div class="small text-body-secondary">{{ $currency }} {{ number_format((float) $purchasePaymentsThisMonth, 2, ',', '.') }} pagados este mes</div>
                                </div>
                            </a>
                        </div>
                        <div class="col-12 col-sm-6 col-xl">
                            <a class="text-decoration-none text-reset" href="{{ route('ingresos.index') }}">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>Otros ingresos</strong><i class="bi bi-cash-stack"></i>
                                    </div>
                                    <div class="fs-4 mt-2">{{ $otherIncomesThisMonth }}</div>
                                    <div class="small text-body-secondary">ingresos registrados</div>
                                    <div class="mt-2">{{ $currency }} {{ number_format((float) $otherIncomeCashThisMonth, 2, ',', '.') }} confirmados</div>
                                </div>
                            </a>
                        </div>
                        <div class="col-12 col-sm-6 col-xl">
                            <a class="text-decoration-none text-reset" href="{{ route('egresos.index') }}">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>Egresos directos</strong><i class="bi bi-cash-coin"></i>
                                    </div>
                                    <div class="fs-4 mt-2">{{ $directExpensesThisMonth }}</div>
                                    <div class="small text-body-secondary">egresos registrados</div>
                                    <div class="mt-2">{{ $currency }} {{ number_format((float) $directExpensesAmountThisMonth, 2, ',', '.') }} confirmados</div>
                                </div>
                            </a>
                        </div>
                        <div class="col-12 col-sm-6 col-xl">
                            <a class="text-decoration-none text-reset" href="{{ route('pagos-trabajadores.index') }}">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>Pagos de sueldo</strong><i class="bi bi-wallet2"></i>
                                    </div>
                                    <div class="fs-4 mt-2">{{ $payrollPeriodsThisMonth }}</div>
                                    <div class="small text-body-secondary">períodos iniciados este mes</div>
                                    <div class="mt-2">{{ $currency }} {{ number_format((float) $payrollCashThisMonth, 2, ',', '.') }} pagados</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header"><h2 class="card-title fs-5 mb-0">Pendientes por módulo</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <a class="d-flex justify-content-between align-items-center border rounded p-3 text-decoration-none text-reset"
                                href="{{ route('servicios.index') }}">
                                <span><i class="bi bi-hourglass-split me-2"></i>Servicios por cobrar <span class="text-body-secondary">({{ $pendingServiceCount }})</span></span>
                                <strong>{{ $currency }} {{ number_format((float) $accountsReceivable, 2, ',', '.') }}</strong>
                            </a>
                        </div>
                        <div class="col-12 col-md-4">
                            <a class="d-flex justify-content-between align-items-center border rounded p-3 text-decoration-none text-reset"
                                href="{{ route('compras.index') }}">
                                <span><i class="bi bi-bag me-2"></i>Compras por pagar <span class="text-body-secondary">({{ $pendingPurchaseCount }})</span></span>
                                <strong>{{ $currency }} {{ number_format((float) $purchasePayable, 2, ',', '.') }}</strong>
                            </a>
                        </div>
                        <div class="col-12 col-md-4">
                            <a class="d-flex justify-content-between align-items-center border rounded p-3 text-decoration-none text-reset"
                                href="{{ route('pagos-trabajadores.index') }}">
                                <span><i class="bi bi-person-badge me-2"></i>Sueldos por pagar <span class="text-body-secondary">({{ $pendingPayrollCount }})</span></span>
                                <strong>{{ $currency }} {{ number_format((float) $payrollPayable, 2, ',', '.') }}</strong>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header"><h2 class="card-title fs-5 mb-0">Resumen de clientes</h2></div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-12 col-lg-6">
                            <h3 class="fs-6">Clientes que más pagaron</h3>
                            @forelse ($topPayingClients as $client)
                                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                                    <span>{{ $client->name }}</span>
                                    <strong class="text-nowrap">{{ $currency }} {{ number_format((float) $client->total_paid, 2, ',', '.') }}</strong>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">Todavía no hay pagos registrados.</p>
                            @endforelse
                        </div>
                        <div class="col-12 col-lg-6">
                            <h3 class="fs-6">Clientes con mayor deuda</h3>
                            @forelse ($clientsWithDebt as $client)
                                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                                    <span>{{ $client->name }}</span>
                                    <strong class="text-nowrap">{{ $currency }} {{ number_format((float) $client->total_due, 2, ',', '.') }}</strong>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">No hay clientes con deuda pendiente.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title fs-5 mb-0">Flujo financiero real</h2></div>
                <div class="card-body">
                    <p class="mb-0">Los indicadores se calculan a partir del saldo inicial configurado y de los movimientos reales confirmados. Los servicios pendientes no cuentan como efectivo.</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title fs-5 mb-0">Sesión actual</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">Usuario</dt>
                        <dd class="col-7">{{ auth()->user()->name }}</dd>
                        <dt class="col-5">Correo</dt>
                        <dd class="col-7 text-break">{{ auth()->user()->email }}</dd>
                        <dt class="col-5">Rol</dt>
                        <dd class="col-7">{{ auth()->user()->isAdministrator() ? 'Administrador' : 'Operador' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@stop
