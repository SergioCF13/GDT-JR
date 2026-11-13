<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Configuracion;
use App\Models\Egreso;
use App\Models\OtroIngreso;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\MovimientoFinanciero;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ComprobanteFinancieroController extends Controller
{
    public function compra(Request $request, Compra $compra): Response
    {
        $compra->load(['proveedor', 'maquinaria']);

        return $this->render($request, [
            'title' => 'Comprobante de compra (cuenta por pagar)',
            'number' => sprintf('COM-%08d', $compra->id),
            'date' => $compra->purchase_date->format('d/m/Y'),
            'partyLabel' => 'Proveedor',
            'party' => $compra->proveedor->name,
            'concept' => $compra->item_name,
            'details' => array_filter([
                'Cantidad' => $compra->quantity,
                'Precio unitario' => 'Bs '.number_format((float) $compra->unit_price, 2, ',', '.'),
                'Maquinaria' => $compra->maquinaria?->name,
                'Descripción' => $compra->description,
            ]),
            'amount' => $compra->total_amount,
            'paymentMethod' => null,
            'reference' => null,
            'observations' => $compra->observations,
            'status' => ucfirst($compra->payment_status),
            'voidReason' => null,
            'notice' => 'Este documento registra la compra y su cuenta por pagar; no es un recibo de pago.',
        ]);
    }

    public function pagoCompra(Request $request, PagoCompra $pago): Response
    {
        $pago->load(['compra.proveedor', 'compra.maquinaria', 'movimiento']);

        return $this->render($request, [
            'title' => 'Comprobante de pago de compra',
            'number' => $pago->receipt_number,
            'date' => $pago->payment_date->format('d/m/Y'),
            'partyLabel' => 'Proveedor',
            'party' => $pago->compra->proveedor->name,
            'concept' => $pago->compra->item_name,
            'details' => array_filter([
                'Compra' => sprintf('COM-%08d', $pago->compra->id),
                'Maquinaria' => $pago->compra->maquinaria?->name,
            ]),
            'amount' => $pago->amount,
            'paymentMethod' => $pago->payment_method,
            'reference' => $pago->reference,
            'observations' => null,
            'status' => $this->status($pago->movimiento),
            'voidReason' => $pago->movimiento?->void_reason,
            'notice' => null,
        ]);
    }

    public function ingreso(Request $request, OtroIngreso $ingreso): Response
    {
        $ingreso->load('movimiento');

        return $this->render($request, [
            'title' => 'Comprobante de ingreso',
            'number' => $ingreso->receipt_number,
            'date' => $ingreso->income_date->format('d/m/Y'),
            'partyLabel' => 'Recibido de',
            'party' => $ingreso->payer ?: '—',
            'concept' => $ingreso->description,
            'details' => ['Categoría' => $ingreso->category],
            'amount' => $ingreso->amount,
            'paymentMethod' => $ingreso->payment_method,
            'reference' => $ingreso->reference,
            'observations' => $ingreso->observations,
            'status' => $this->status($ingreso->movimiento),
            'voidReason' => $ingreso->movimiento?->void_reason,
            'notice' => null,
        ]);
    }

    public function egreso(Request $request, Egreso $egreso): Response
    {
        $egreso->load(['maquinaria', 'movimiento']);

        return $this->render($request, [
            'title' => 'Comprobante de egreso',
            'number' => $egreso->receipt_number,
            'date' => $egreso->expense_date->format('d/m/Y'),
            'partyLabel' => 'Beneficiario',
            'party' => $egreso->beneficiary ?: '—',
            'concept' => $egreso->description,
            'details' => array_filter([
                'Categoría' => ucfirst($egreso->category),
                'Maquinaria' => $egreso->maquinaria?->name,
            ]),
            'amount' => $egreso->amount,
            'paymentMethod' => $egreso->payment_method,
            'reference' => $egreso->reference,
            'observations' => $egreso->observations,
            'status' => $this->status($egreso->movimiento),
            'voidReason' => $egreso->movimiento?->void_reason,
            'notice' => null,
        ]);
    }

    public function pagoTrabajador(Request $request, PagoTrabajador $pago): Response
    {
        $pago->load(['periodo.trabajador', 'movimiento']);

        return $this->render($request, [
            'title' => $pago->payment_type === 'anticipo' ? 'Comprobante de anticipo de sueldo' : 'Comprobante de pago de sueldo',
            'number' => $pago->receipt_number,
            'date' => $pago->payment_date->format('d/m/Y'),
            'partyLabel' => 'Trabajador',
            'party' => $pago->periodo->trabajador->name,
            'concept' => ucfirst($pago->payment_type).' de sueldo',
            'details' => [
                'Período' => $pago->periodo->period_start->format('d/m/Y').' al '.$pago->periodo->period_end->format('d/m/Y'),
                'Monto acordado' => 'Bs '.number_format((float) $pago->periodo->agreed_amount, 2, ',', '.'),
                'Descuentos' => 'Bs '.number_format((float) $pago->periodo->deductions, 2, ',', '.'),
            ],
            'amount' => $pago->amount,
            'paymentMethod' => $pago->payment_method,
            'reference' => $pago->reference,
            'observations' => $pago->periodo->observations,
            'status' => $this->status($pago->movimiento),
            'voidReason' => $pago->movimiento?->void_reason,
            'notice' => null,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(Request $request, array $data): Response
    {
        $company = Configuracion::query()->find(1);
        $logoDataUri = null;

        if ($company?->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            $logoDataUri = 'data:'.Storage::disk('public')->mimeType($company->logo_path)
                .';base64,'.base64_encode(Storage::disk('public')->get($company->logo_path));
        }

        $filename = $data['number'].'.pdf';
        $pdf = Pdf::loadView('comprobantes.financiero', [
            ...$data,
            'company' => $company,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4');

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    private function status(?MovimientoFinanciero $movement): string
    {
        return $movement?->voided_at ? 'Anulado' : 'Confirmado';
    }
}
