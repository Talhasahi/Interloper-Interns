<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

final class VoltLabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_volt_counter_increments(): void
    {
        Volt::test('labs.volt-counter')
            ->assertSee('Count: 0')
            ->call('increment')
            ->assertSee('Count: 1');
    }

    public function test_volt_catalog_can_search_products(): void
    {
        $this->seed(CourseSeeder::class);

        $tenantId = Tenant::query()->where('slug', 'northwind')->value('id');
        session(['tenant_id' => $tenantId]);

        Volt::test('labs.volt-catalog')
            ->set('search', 'Mouse')
            ->assertSee('Wireless Mouse')
            ->assertDontSee('Ceramic Mug');
    }

    public function test_volt_product_form_requires_a_sku(): void
    {
        $this->seed(CourseSeeder::class);

        $tenantId = Tenant::query()->where('slug', 'northwind')->value('id');
        session(['tenant_id' => $tenantId]);

        Volt::test('labs.volt-product-form')
            ->set('sku', '')
            ->set('title', 'Lab Keyboard')
            ->set('price', '19.99')
            ->call('save')
            ->assertHasErrors(['sku']);
    }

    public function test_volt_lab_page_loads(): void
    {
        $this->seed(CourseSeeder::class);

        $this->get('/volt-lab')
            ->assertOk()
            ->assertSee('Volt lab')
            ->assertSee('Search Volt catalog');
    }

    public function test_volt_lesson_page_renders(): void
    {
        $this->seed(CourseSeeder::class);

        $this->get('/lessons/volt-basics')
            ->assertOk()
            ->assertSee('Laravel Volt basics')
            ->assertSee('Count: 0');
    }

    public function test_volt_form_can_create_a_product(): void
    {
        $this->seed(CourseSeeder::class);

        $tenant = Tenant::query()->where('slug', 'northwind')->firstOrFail();
        session(['tenant_id' => $tenant->id]);

        $categoryId = $tenant->categories()->value('id');

        Volt::test('labs.volt-product-form')
            ->set('sku', 'volt-500')
            ->set('title', 'Volt Keyboard')
            ->set('price', '29.99')
            ->set('categoryId', $categoryId)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Product saved from the Volt form.');

        $this->assertTrue(
            Product::query()->where('tenant_id', $tenant->id)->where('sku', 'VOLT-500')->exists()
        );
    }
}
