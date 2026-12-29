<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\ChannelListing;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class PublishDemoListingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $tenantId,
        public int $productId,
    ) {}

    public function handle(): void
    {
        $product = Product::query()
            ->where('tenant_id', $this->tenantId)
            ->with('category')
            ->findOrFail($this->productId);

        if ($product->is_blocked) {
            ChannelListing::query()->updateOrCreate(
                [
                    'tenant_id' => $this->tenantId,
                    'product_id' => $product->id,
                    'channel' => 'demo-market',
                ],
                [
                    'status' => 'blocked',
                    'last_error' => $product->block_reason,
                    'payload' => null,
                ],
            );

            return;
        }

        ChannelListing::query()->updateOrCreate(
            [
                'tenant_id' => $this->tenantId,
                'product_id' => $product->id,
                'channel' => 'demo-market',
            ],
            [
                'status' => 'live',
                'last_error' => null,
                'payload' => [
                    'sku' => $product->sku,
                    'title' => $product->title,
                    'price' => (float) $product->price,
                    'quantity' => $product->quantity,
                    'category' => $product->category?->name,
                ],
            ],
        );
    }
}
