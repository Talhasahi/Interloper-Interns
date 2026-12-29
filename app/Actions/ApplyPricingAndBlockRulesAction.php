<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Product;
use App\Services\PriceCalculator;

final class ApplyPricingAndBlockRulesAction
{
    public function __construct(
        private PriceCalculator $prices,
    ) {}

    public function handle(Product $product, float $markupPercent = 25, float $minimumPrice = 9.99): Product
    {
        $price = $this->prices->sellingPrice((float) $product->cost, $markupPercent, $minimumPrice);
        $reason = $this->blockReason($product, $price);

        $product->forceFill([
            'price' => $price,
            'is_blocked' => $reason !== null,
            'block_reason' => $reason,
        ])->save();

        return $product;
    }

    private function blockReason(Product $product, float $price): ?string
    {
        if ($product->quantity < 1) {
            return 'Quantity is zero.';
        }

        if ($price < 9.99) {
            return 'Price is below the minimum.';
        }

        if (str_contains(strtolower($product->title), 'recalled')) {
            return 'Title contains a blocked keyword.';
        }

        return null;
    }
}
