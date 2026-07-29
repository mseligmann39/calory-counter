<?php

namespace App\Contracts;

interface FoodProviderInterface
{
    /**
     * Retrieve food item details by barcode.
     *
     * @param string $barcode
     * @return array|null Returns standardized array or null if not found.
     */
    public function getByBarcode(string $barcode): ?array;

    /**
     * Search for food items matching a name or query.
     *
     * @param string $query
     * @return array List of standardized food item arrays.
     */
    public function searchByName(string $query): array;
}
