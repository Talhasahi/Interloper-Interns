<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

final class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $north = Tenant::query()->create([
            'name' => 'Northwind Store',
            'slug' => 'northwind',
        ]);

        $south = Tenant::query()->create([
            'name' => 'Southwind Store',
            'slug' => 'southwind',
        ]);

        $this->seedTenantCatalog($north, [
            'Electronics' => [
                ['NW-100', 'Wireless Mouse', 12.00, 18, 'Wireless Mouse'],
                ['NW-101', 'Mechanical Keyboard', 35.00, 7, 'Mechanical Keyboard'],
                ['NW-102', 'USB-C Hub', 18.50, 0, 'USB-C Hub'],
            ],
            'Office' => [
                ['NW-200', 'Desk Lamp', 9.00, 14, 'Desk Lamp'],
                ['NW-201', 'Recalled Stapler', 4.00, 5, 'Recalled Stapler'],
            ],
        ]);

        $this->seedTenantCatalog($south, [
            'Home' => [
                ['SW-100', 'Ceramic Mug', 6.50, 22, 'Ceramic Mug'],
                ['SW-101', 'Cotton Towel', 8.00, 11, 'Cotton Towel'],
            ],
        ]);
    }

    /**
     * @param  array<string, list<array{0: string, 1: string, 2: float, 3: int, 4: string}>>  $catalog
     */
    private function seedTenantCatalog(Tenant $tenant, array $catalog): void
    {
        foreach ($catalog as $categoryName => $products) {
            $category = Category::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $categoryName,
            ]);

            foreach ($products as [$sku, $title, $cost, $quantity, $productTitle]) {
                Product::query()->create([
                    'tenant_id' => $tenant->id,
                    'category_id' => $category->id,
                    'sku' => $sku,
                    'title' => $productTitle,
                    'cost' => $cost,
                    'price' => round($cost * 1.25, 2),
                    'quantity' => $quantity,
                    'is_active' => true,
                    'is_blocked' => false,
                ]);
            }
        }
    }
}
