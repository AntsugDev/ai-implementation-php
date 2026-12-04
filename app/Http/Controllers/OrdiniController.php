<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ordini;
use Inertia\Inertia;
use Inertia\Response;

class OrdiniController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $paginator = Ordini::query()
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $orders = $paginator->getCollection()
            ->map(fn (Ordini $order) => [
                'id' => $order->id,
                'data_ordini' => is_string($order->data_ordini)
                    ? json_decode($order->data_ordini, true)
                    : $order->data_ordini,
                'data_anagrafica' => is_string($order->data_anagrafica)
                    ? json_decode($order->data_anagrafica, true)
                    : $order->data_anagrafica,
                'created_at' => $order->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('Ordini/Index', [
            'orders' => $orders,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
