<?php

namespace App\Http\Controllers\Api;

use App\Contracts\FoodProviderInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodSearchController extends Controller
{
    public function __construct(
        protected FoodProviderInterface $foodProvider
    ) {}

    /**
     * Retrieve food item details by barcode.
     *
     * @param string $barcode
     * @return JsonResponse
     */
    public function showByBarcode(string $barcode): JsonResponse
    {
        $food = $this->foodProvider->getByBarcode($barcode);

        if (!$food) {
            return response()->json([
                'message' => 'Food item not found for barcode: ' . $barcode,
            ], 404);
        }

        return response()->json([
            'data' => $food,
        ]);
    }

    /**
     * Search food items matching search term 'q'.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->query('q');

        if (empty($query) || !is_string($query)) {
            return response()->json([
                'message' => 'Query parameter "q" is required.',
                'data' => [],
            ], 400);
        }

        $results = $this->foodProvider->searchByName($query);

        return response()->json([
            'data' => $results,
        ]);
    }
}
