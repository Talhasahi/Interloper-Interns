<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CoursePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_the_course(): void
    {
        $this->seed(CourseSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Interloper Interns Course')
            ->assertSee('PHP 8 fundamentals and modern syntax')
            ->assertSee('Laravel Volt basics')
            ->assertSee('Module 1 — Foundations')
            ->assertSee('Module 7 — Laravel Volt')
            ->assertSee('Open all labs');
    }

    public function test_lesson_page_renders_markdown_and_lab(): void
    {
        $this->seed(CourseSeeder::class);

        $this->get('/lessons/eloquent')
            ->assertOk()
            ->assertSee('Eloquent models, relationships, and queries')
            ->assertSee('Search title or SKU');
    }

    public function test_unknown_lesson_returns_not_found(): void
    {
        $this->get('/lessons/does-not-exist')->assertNotFound();
    }

    public function test_labs_page_is_available(): void
    {
        $this->seed(CourseSeeder::class);

        $this->get('/labs')
            ->assertOk()
            ->assertSee('Live labs')
            ->assertSee('CSV import');
    }

    public function test_completing_a_lesson_redirects_to_the_next_lesson(): void
    {
        $this->seed(CourseSeeder::class);

        $this->post('/lessons/php-8-fundamentals/complete')
            ->assertRedirect('/lessons/laravel-structure');
    }

    public function test_tenants_have_separate_catalogs(): void
    {
        $this->seed(CourseSeeder::class);

        $northwind = Tenant::query()->where('slug', 'northwind')->firstOrFail();
        $southwind = Tenant::query()->where('slug', 'southwind')->firstOrFail();

        $this->assertTrue(Product::query()->where('tenant_id', $northwind->id)->where('sku', 'NW-100')->exists());
        $this->assertFalse(Product::query()->where('tenant_id', $southwind->id)->where('sku', 'NW-100')->exists());
        $this->assertTrue(Product::query()->where('tenant_id', $southwind->id)->where('sku', 'SW-100')->exists());
    }
}
