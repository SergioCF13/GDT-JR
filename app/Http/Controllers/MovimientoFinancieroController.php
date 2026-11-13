<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\AnularMovimientoRequest;
use App\Models\MovimientoFinanciero;
use App\Services\Finanzas\AnularMovimiento;
use Illuminate\Http\RedirectResponse;

class MovimientoFinancieroController extends Controller
{
    public function anular(
        AnularMovimientoRequest $request,
        MovimientoFinanciero $movimiento,
        AnularMovimiento $anular
    ): RedirectResponse {
        $anular->anular($movimiento, $request->validated('reason'), (int) $request->user()->id);

        return back()->with('status', 'Movimiento anulado y conservado en el historial.');
    }
}
