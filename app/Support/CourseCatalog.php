<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;

final class CourseCatalog
{
    /**
     * @return list<array{id: string, title: string, lessons: list<array<string, mixed>>}>
     */
    public function modules(): array
    {
        $lessons = $this->lessons();

        return [
            [
                'id' => 'foundations',
                'title' => 'Module 1 — Foundations',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 1)),
            ],
            [
                'id' => 'auth-ui',
                'title' => 'Module 2 — Auth, UI, and Interactivity',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 2)),
            ],
            [
                'id' => 'tenancy',
                'title' => 'Module 3 — Multi-Tenant SaaS Core',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 3)),
            ],
            [
                'id' => 'data-rules',
                'title' => 'Module 4 — Data, Rules, and Background Work',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 4)),
            ],
            [
                'id' => 'integrations',
                'title' => 'Module 5 — APIs and External Integrations',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 5)),
            ],
            [
                'id' => 'quality',
                'title' => 'Module 6 — Production Quality',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 6)),
            ],
            [
                'id' => 'volt',
                'title' => 'Module 7 — Laravel Volt',
                'lessons' => array_values(array_filter($lessons, fn (array $lesson): bool => $lesson['module'] === 7)),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lessons(): array
    {
        return [
            $this->lesson(1, 1, 'php-8-fundamentals', 'PHP 8 fundamentals and modern syntax', 'lesson-01-php-8-fundamentals.md', 'labs.price-calculator', 'Run the price calculator and compare it with the PHP examples.'),
            $this->lesson(2, 1, 'laravel-structure', 'Laravel application structure', 'lesson-02-laravel-12-structure.md', null, 'Open this project in the editor and find routes, models, and views.'),
            $this->lesson(3, 1, 'routing-middleware', 'Routing, middleware, and request lifecycle', 'lesson-03-routing-middleware-lifecycle.md', null, 'Visit /lessons/routing-middleware and watch the URL, route name, and page change.'),
            $this->lesson(4, 1, 'eloquent', 'Eloquent models, relationships, and queries', 'lesson-04-eloquent-models-relationships.md', 'labs.product-catalog', 'Search the live catalog. Products come from Eloquent, not hardcoded HTML.'),
            $this->lesson(5, 1, 'migrations', 'Migrations, schema design, and databases', 'lesson-05-migrations-schema-postgresql.md', 'labs.product-catalog', 'Look at the products table fields while you browse the catalog.'),
            $this->lesson(6, 2, 'auth-roles', 'Authentication, roles, and permissions', 'lesson-06-auth-roles-permissions.md', 'labs.tenant-switcher', 'Switch stores to see the demo tenant filter. This lab has no login or user permissions.'),
            $this->lesson(7, 2, 'blade-ui', 'Blade templates and shared UI components', 'lesson-07-blade-ui-components.md', null, 'Inspect this course layout: sidebar, lesson body, and lab card are Blade components.'),
            $this->lesson(8, 2, 'livewire', 'Livewire and interactive components', 'lesson-08-livewire-volt.md', 'labs.product-catalog', 'Type in the search box. This lab is a Livewire component; Volt pages are in Module 7.'),
            $this->lesson(9, 3, 'multi-tenant', 'Multi-tenant SaaS architecture', 'lesson-09-multi-tenant-saas.md', 'labs.tenant-switcher', 'Switch from Northwind to Southwind and confirm the catalog changes.'),
            $this->lesson(10, 3, 'validation', 'Form validation and authorization', 'lesson-10-validation-authorization.md', 'labs.validation-form', 'Submit an empty form, then submit a valid product.'),
            $this->lesson(11, 4, 'csv-import', 'File uploads, CSV import, and data pipelines', 'lesson-11-uploads-csv-pipelines.md', 'labs.csv-import', 'Import the sample CSV and review failed rows.'),
            $this->lesson(12, 4, 'queues', 'Queues, jobs, batches, and Redis', 'lesson-12-queues-jobs-redis.md', 'labs.listing-board', 'Publish a product. The lab runs its job immediately; compare this with dispatch() and queue:work in the lesson.'),
            $this->lesson(13, 4, 'performance', 'Caching, indexing, and query performance', 'lesson-13-caching-indexing-performance.md', 'labs.product-catalog', 'Search the catalog. The query stays scoped to the current tenant.'),
            $this->lesson(14, 4, 'actions-dtos', 'Actions, services, DTOs, and pipelines', 'lesson-14-actions-services-dtos.md', 'labs.price-calculator', 'The calculator uses PriceCalculator, not logic inside the view.'),
            $this->lesson(15, 4, 'rules-engines', 'Settings, rules engines, and business logic', 'lesson-15-settings-rules-engines.md', 'labs.listing-board', 'Apply rules, then publish. Blocked products cannot go live.'),
            $this->lesson(16, 5, 'http-apis', 'REST APIs, HTTP clients, and webhooks', 'lesson-16-rest-http-webhooks.md', 'labs.listing-board', 'Publishing builds a payload, the same idea as sending JSON to an API.'),
            $this->lesson(17, 5, 'oauth', 'OAuth and third-party API authentication', 'lesson-17-oauth-api-auth.md', null, 'Read the token flow, then imagine each tenant connecting its own store.'),
            $this->lesson(18, 5, 'integrations', 'External marketplace and catalog integrations', 'lesson-18-marketplace-catalog-integrations.md', 'labs.listing-board', 'Publish a product and inspect the stored JSON payload on the listing board.'),
            $this->lesson(19, 5, 'sync-errors', 'Background sync, feeds, retries, and error handling', 'lesson-19-sync-feeds-retries-errors.md', 'labs.listing-board', 'Apply rules first so blocked products fail with a stored reason.'),
            $this->lesson(20, 6, 'testing', 'Testing, Livewire tests, and debugging', 'lesson-20-testing-debugging.md', null, 'Run php artisan test and read tests/Feature/CoursePagesTest.php.'),
            $this->lesson(21, 7, 'volt-basics', 'Laravel Volt basics', 'lesson-21-volt-basics.md', 'labs.volt-counter', 'Click + in the Volt counter and watch the count change without a full reload.'),
            $this->lesson(22, 7, 'volt-class-computed', 'Class-based Volt pages and computed data', 'lesson-22-volt-class-computed.md', 'labs.volt-catalog', 'Search the Volt catalog. The list comes from a computed method.'),
            $this->lesson(23, 7, 'volt-routes-layouts', 'Volt routes, layouts, and full pages', 'lesson-23-volt-routes-layouts.md', null, 'Open /volt-lab and confirm it is a full Volt page with its own layout.'),
            $this->lesson(24, 7, 'volt-forms-actions', 'Volt forms, validation, loading, and actions', 'lesson-24-volt-forms-actions.md', 'labs.volt-product-form', 'Submit the Volt form empty, then save a valid product.'),
            $this->lesson(25, 7, 'volt-testing', 'Testing Volt components and reading a Volt codebase', 'lesson-25-volt-testing.md', 'labs.volt-catalog', 'Run php artisan test --filter=VoltLabsTest, then search the Volt catalog.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function findBySlug(string $slug): array
    {
        foreach ($this->lessons() as $lesson) {
            if ($lesson['slug'] === $slug) {
                return $lesson;
            }
        }

        throw new RuntimeException("Lesson [{$slug}] was not found.");
    }

    /**
     * @return array<string, mixed>|null
     */
    public function previous(int $number): ?array
    {
        return $this->findByNumber($number - 1);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function next(int $number): ?array
    {
        return $this->findByNumber($number + 1);
    }

    public function markdownHtml(array $lesson): string
    {
        $path = resource_path('course/'.$lesson['file']);

        if (! is_file($path)) {
            throw new RuntimeException("Lesson file [{$lesson['file']}] is missing.");
        }

        $markdown = (string) file_get_contents($path);
        $markdown = preg_replace('/^# .+$/m', '', $markdown, 1) ?? $markdown;

        return Str::markdown($markdown);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function lessonCollection(): Collection
    {
        return collect($this->lessons());
    }

    /**
     * @return array<string, mixed>
     */
    private function lesson(
        int $number,
        int $module,
        string $slug,
        string $title,
        string $file,
        ?string $lab,
        string $tryThis,
    ): array {
        return [
            'number' => $number,
            'module' => $module,
            'slug' => $slug,
            'title' => $title,
            'file' => $file,
            'lab' => $lab,
            'try_this' => $tryThis,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByNumber(int $number): ?array
    {
        foreach ($this->lessons() as $lesson) {
            if ($lesson['number'] === $number) {
                return $lesson;
            }
        }

        return null;
    }
}
