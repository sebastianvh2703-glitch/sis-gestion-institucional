<?php

declare(strict_types=1);

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Http\Requests\Treasury\CloseCashRequest;
use App\Http\Requests\Treasury\CollectPaymentRequest;
use App\Http\Requests\Treasury\GenerateFeesRequest;
use App\Http\Requests\Treasury\OpenCashRequest;
use App\Http\Requests\Treasury\SaveConceptoCobroRequest;
use App\Http\Requests\Treasury\SearchDebtorsRequest;
use App\Http\Requests\Treasury\StoreExpenseRequest;
use App\Http\Requests\Treasury\TreasuryActionRequest;
use App\Http\Requests\Treasury\TreasuryMovementsRequest;
use App\Http\Requests\Treasury\TreasuryRequest;
use App\Http\Resources\Treasury\ConceptoCobroResource;
use App\Http\Resources\Treasury\PaymentReceiptResource;
use App\Http\Resources\Treasury\TreasuryDebtorResource;
use App\Models\AnioEscolar;
use App\Models\Institucion;
use App\Models\Sede;
use App\Services\Treasury\TreasuryService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TreasuryController extends Controller
{
    public function concepts(TreasuryRequest $request, TreasuryService $service): View
    {
        $data = $service->conceptsPage($this->institution($request), $this->sede($request), $this->year($request));
        return view('treasury.concepts', $data + ['conceptsUrl' => url('/tesoreria/conceptos'), 'generateUrl' => route('treasury.concepts.generate')]);
    }

    public function storeConcept(SaveConceptoCobroRequest $request, TreasuryService $service): JsonResponse
    {
        $concept = $service->saveConcept($this->institution($request), $this->sede($request), $this->year($request), $request->validated());
        return JsonApiResponse::success('Concepto creado', 'El concepto de cobro quedó disponible para emitir cuotas.', ConceptoCobroResource::make($concept)->resolve($request), 201);
    }

    public function updateConcept(SaveConceptoCobroRequest $request, int $concepto, TreasuryService $service): JsonResponse
    {
        $concept = $service->saveConcept($this->institution($request), $this->sede($request), $this->year($request), $request->validated(), $concepto);
        return JsonApiResponse::success('Concepto actualizado', 'Se guardaron los cambios del concepto.', ConceptoCobroResource::make($concept)->resolve($request));
    }

    public function deactivateConcept(TreasuryActionRequest $request, int $concepto, TreasuryService $service): JsonResponse
    {
        $service->deactivateConcept($this->institution($request), $this->sede($request), $this->year($request), $concepto);
        return JsonApiResponse::success('Concepto desactivado', 'El concepto se conservó en el historial y ya no aparece para nuevas emisiones.');
    }

    public function generateFees(GenerateFeesRequest $request, TreasuryService $service): JsonResponse
    {
        $result = $service->generateFees($this->institution($request), $this->sede($request), $this->year($request), $request->validated());
        return JsonApiResponse::success('Emisión completada', 'Las cuotas se generaron sin duplicar emisiones previas.', $result, 201);
    }

    public function cash(TreasuryRequest $request, TreasuryService $service): View
    {
        $data = $service->cashPage($this->institution($request), $this->sede($request), $this->year($request), $request->user());
        return view('treasury.cash', $data + [
            'openUrl' => route('treasury.cash.open'), 'closeUrl' => route('treasury.cash.close'),
            'summaryUrl' => route('treasury.cash.summary'), 'searchUrl' => route('treasury.cash.search'),
            'collectUrl' => route('treasury.cash.collect'), 'resourceBase' => url('/tesoreria/caja/pagos'),
        ]);
    }

    public function openCashbox(OpenCashRequest $request, TreasuryService $service): JsonResponse
    {
        $cashbox = $service->openCashbox($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Caja abierta', 'La caja quedó abierta para la sede activa.', ['id' => $cashbox->id, 'estado' => $cashbox->estado], 201);
    }

    public function closeCashbox(CloseCashRequest $request, TreasuryService $service): JsonResponse
    {
        $result = $service->closeCashbox($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Caja cerrada', 'El cierre quedó registrado con la diferencia declarada.', [
            'id' => $result['cashbox']->id, 'monto_sistema_cierre' => $result['sistema'],
            'monto_fisico_declarado' => $result['fisico'], 'diferencia' => $result['diferencia'],
        ]);
    }

    public function cashSummary(TreasuryRequest $request, TreasuryService $service): JsonResponse
    {
        return JsonApiResponse::success('Resumen de caja', 'Efectivo esperado actualizado.', $service->cashSummary(
            $this->institution($request), $this->sede($request), $this->year($request), $request->user(),
        ));
    }

    public function searchDebtors(SearchDebtorsRequest $request, TreasuryService $service): JsonResponse
    {
        $items = $service->searchDebtors($this->institution($request), $this->sede($request), $this->year($request), (string) $request->validated('q'));
        return JsonApiResponse::success('Deudas encontradas', 'Cuotas pendientes del año escolar activo.', [
            'items' => TreasuryDebtorResource::collection($items)->resolve($request),
        ]);
    }

    public function collectPayment(CollectPaymentRequest $request, TreasuryService $service): JsonResponse
    {
        $payment = $service->collectPayment($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Pago registrado', 'El saldo se actualizó y el comprobante quedó pendiente de envío a SUNAT.', PaymentReceiptResource::make($payment)->resolve($request), 201);
    }

    public function voidPayment(TreasuryActionRequest $request, int $pago, TreasuryService $service): JsonResponse
    {
        $payment = $service->voidPayment($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $pago);
        return JsonApiResponse::success('Recibo anulado', 'Se revirtió el saldo de las cuotas asociadas.', PaymentReceiptResource::make($payment)->resolve($request));
    }

    public function movements(TreasuryMovementsRequest $request, TreasuryService $service): View
    {
        return view('treasury.movements', $service->movementsPage(
            $this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated(),
        ) + ['expenseUrl' => route('treasury.movements.expenses'), 'ticketBase' => url('/tesoreria/movimientos/comprobantes')]);
    }

    public function storeExpense(StoreExpenseRequest $request, TreasuryService $service): JsonResponse
    {
        $expense = $service->storeExpense($this->institution($request), $this->sede($request), $this->year($request), $request->user(), $request->validated());
        return JsonApiResponse::success('Egreso registrado', 'El egreso quedó vinculado a la caja activa.', [
            'id' => $expense->id, 'monto' => $expense->monto, 'concepto' => $expense->concepto_egreso,
        ], 201);
    }

    public function ticket(TreasuryRequest $request, int $comprobante, TreasuryService $service): View
    {
        return view('treasury.ticket', $service->ticket(
            $this->institution($request), $this->sede($request), $this->year($request), $comprobante,
        ));
    }

    private function institution(TreasuryRequest $request): Institucion
    {
        $institution = $request->attributes->get('institution');
        abort_unless($institution instanceof Institucion, 403, 'No hay una institución activa en el contexto.');
        return $institution;
    }

    private function sede(TreasuryRequest $request): Sede
    {
        $sede = $request->attributes->get('active_sede');
        abort_unless($sede instanceof Sede, 422, 'Selecciona una sede activa.');
        return $sede;
    }

    private function year(TreasuryRequest $request): AnioEscolar
    {
        $year = $request->attributes->get('active_school_year');
        abort_unless($year instanceof AnioEscolar, 422, 'Activa un año escolar para continuar.');
        return $year;
    }
}
