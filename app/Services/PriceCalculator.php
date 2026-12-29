<?php

declare(strict_types=1);

namespace App\Services;

final class PriceCalculator
{
    public function sellingPrice(float $cost, float $markupPercent, ?float $minimumPrice = null): float
    {
        $price = round($cost + ($cost * $markupPercent / 100), 2);

        if ($minimumPrice !== null && $price < $minimumPrice) {
            return round($minimumPrice, 2);
        }

        return $price;
    }
}
