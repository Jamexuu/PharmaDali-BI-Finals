<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pos\CheckoutRequest;
use App\Models\User;
use App\Services\PosService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function __construct(
        private readonly PosService $posService,
        private readonly TransactionService $transactionService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Pos', [
            'medicines' => $this->posService->listCatalog(),
            'nextReferenceNo' => $this->transactionService->generateNextReferenceNo(),
            'completedSale' => $request->session()->get('completedSale'),
        ]);
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        /** @var User $cashier */
        $cashier = $request->user();

        $transaction = $this->posService->checkout($cashier, $request->validated());

        return $this->successResponse(
            flash: ['completedSale' => $this->transactionService->formatForFrontend($transaction)],
        );
    }
}
