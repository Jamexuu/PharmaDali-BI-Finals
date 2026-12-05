<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pos\CheckoutRequest;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function __construct(
        private readonly PosService $posService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Pos', [
            'medicines' => $this->posService->listCatalog(),
        ]);
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $this->posService->checkout($request->validated('items'));

        return back();
    }
}
