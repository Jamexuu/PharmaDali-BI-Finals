<?php

namespace App\Http\Controllers;

use App\Services\TransactionService;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Transactions', [
            'transactions' => $this->transactionService->listTransactions(),
            'summary' => $this->transactionService->getSummary(),
        ]);
    }
}
