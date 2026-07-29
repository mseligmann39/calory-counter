<?php

namespace App\Services;

use App\Contracts\FoodProviderInterface;
use OpenFoodFacts\Laravel\OpenFoodFacts;
use Illuminate\Support\Collection;

class OpenFoodFactsService implements FoodProviderInterface
{
    public function __construct(
        protected OpenFoodFacts $openFoodFacts
    ) {}

    /**
     * Retrieve food item details by barcode.
     *
     * @param string $barcode
     * @return array|null
     */
    public function getByBarcode(string $barcode): ?array
    {
        $raw = $this->openFoodFacts->barcode($barcode);

        if (empty($raw)) {
            return null;
        }

        return $this->formatProductData($raw);
    }

    /**
     * Search for food items matching a query term.
     *
     * @param string $query
     * @return array
     */
    public function searchByName(string $query): array
    {
        try {
            /** @var Collection $results */
            $results = $this->openFoodFacts->find($query);

            return $results
                ->map(fn (array $product) => $this->formatProductData($product))
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Format and map raw OpenFoodFacts JSON payload into clean standardized structure.
     *
     * @param array $raw
     * @return array
     */
    protected function formatProductData(array $raw): array
    {
        $nutriments = $raw['nutriments'] ?? [];

        // Determine calories (kcal) per 100g
        $calories = $nutriments['energy-kcal_100g']
            ?? $nutriments['energy-kcal_value']
            ?? (isset($nutriments['energy_100g']) ? round(((float)$nutriments['energy_100g']) / 4.184, 2) : 0.0);

        return [
            'barcode' => $raw['code'] ?? $raw['id'] ?? null,
            'name' => $raw['product_name'] ?? $raw['product_name_en'] ?? $raw['product_name_es'] ?? 'Unknown Product',
            'brand' => $raw['brands'] ?? null,
            'calories' => (float) $calories,
            'proteins' => (float) ($nutriments['proteins_100g'] ?? $nutriments['proteins_value'] ?? 0.0),
            'carbs' => (float) ($nutriments['carbohydrates_100g'] ?? $nutriments['carbohydrates_value'] ?? 0.0),
            'fats' => (float) ($nutriments['fat_100g'] ?? $nutriments['fat_value'] ?? 0.0),
            'serving_size' => $raw['serving_size'] ?? null,
        ];
    }
}
