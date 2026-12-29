<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ChannelListing;
use App\Models\Product;
use App\Models\Tenant;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class CourseLabFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_lesson_count(): void
    {
        $this->get('/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'lessons' => 25,
            ]);
    }

    public function test_completing_the_last_lesson_returns_home(): void
    {
        $this->seed(CourseSeeder::class);

        $this->post('/lessons/volt-testing/complete')
            ->assertRedirect('/');
    }

    public function test_product_factory_keeps_category_on_the_same_tenant(): void
    {
        $product = Product::factory()->create();

        $this->assertSame(
            $product->tenant_id,
            Category::query()->findOrFail($product->category_id)->tenant_id,
        );
    }

    public function test_blocked_factory_state_marks_the_product(): void
    {
        $product = Product::factory()->blocked()->create();

        $this->assertTrue($product->is_blocked);
        $this->assertNotNull($product->block_reason);
    }

    public function test_listing_board_stores_and_shows_the_payload(): void
    {
        $this->seed(CourseSeeder::class);

        $tenantId = Tenant::query()->where('slug', 'northwind')->value('id');
        session(['tenant_id' => $tenantId]);

        $product = Product::query()->where('sku', 'NW-100')->firstOrFail();

        Livewire::test('labs.listing-board')
            ->call('publish', $product->id)
            ->assertSee('NW-100')
            ->assertSee('Wireless Mouse');

        $listing = ChannelListing::query()
            ->where('tenant_id', $tenantId)
            ->where('product_id', $product->id)
            ->firstOrFail();

        $this->assertSame('live', $listing->status);
        $this->assertSame('NW-100', $listing->payload['sku']);
    }

    public function test_csv_import_saves_valid_rows_and_reports_failures(): void
    {
        $this->seed(CourseSeeder::class);

        $tenantId = Tenant::query()->where('slug', 'northwind')->value('id');
        session(['tenant_id' => $tenantId]);

        Livewire::test('labs.csv-import')
            ->call('import')
            ->assertSee('Imported: 1')
            ->assertSee('Failed: 2');

        $this->assertTrue(
            Product::query()->where('tenant_id', $tenantId)->where('sku', 'LAB-100')->exists()
        );
    }

    public function test_tenant_switcher_changes_the_session_store(): void
    {
        $this->seed(CourseSeeder::class);

        $southwind = Tenant::query()->where('slug', 'southwind')->firstOrFail();

        Livewire::test('labs.tenant-switcher')
            ->set('tenantId', $southwind->id)
            ->assertSee('Southwind Store');

        $this->assertSame($southwind->id, session('tenant_id'));
    }

    public function test_testing_lesson_uses_phpunit_examples(): void
    {
        $this->seed(CourseSeeder::class);

        $this->get('/lessons/testing')
            ->assertOk()
            ->assertSee('Create a PHPUnit test')
            ->assertSee('tests/Feature/CoursePagesTest.php');
    }
}
