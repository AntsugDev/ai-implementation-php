<?php

namespace App\Http\Controllers;

use App\Models\DatasetModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\JsonResponse;

class DatasetController extends Controller
{
    private const PAGE_SIZE = 5;

    public function index(Request $request): Response
    {
        return Inertia::render('Products/Index');
    }

    public function store(Request $request)
    {
        try {


            $validated = $request->validate([
                'offset' => ['sometimes', 'integer', 'min:0'],
                'search' => ['sometimes', 'string', 'max:100', 'nullable'],
            ]);
            $search = trim($validated['search'] ?? '');
            $query = DatasetModel::query();

            if ($search !== '') {
                $query->where('prodotto', 'like', '%' . $search . '%');
            }

            $total = (clone $query)->count();
            $lastPage = max(1, (int)ceil($total / self::PAGE_SIZE));
            $offset = $validated['offset'];
            $currentPage = min(
                (int)floor($offset / self::PAGE_SIZE) + 1,
                $lastPage
            );
            $offset = $offset * self::PAGE_SIZE;
            $query = $query->offset($offset)->limit(self::PAGE_SIZE)->get();

            $props = [
                'datasets' => $query,
                'pagination' => [
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                    'per_page' => self::PAGE_SIZE,
                    'total' => $total,
                ],
                'search' => $search,
            ];
            return \response()->json($props);


        } catch (\Exception $e) {
            dd($e);
            throw $e;
        }

    }
}
