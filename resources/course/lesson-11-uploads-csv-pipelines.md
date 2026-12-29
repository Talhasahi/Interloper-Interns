# Lesson 11: File Uploads, CSV Import, and Data Pipelines

**Module:** 4 — Data, Rules, and Background Work  
**Level:** Intermediate  
**Time:** 90–120 minutes

## Goal

Accept uploaded files safely, import CSV rows into staging tables, validate them, and move clean rows into real tables.

## Why this lesson matters

Catalog apps rarely type products one by one. They import thousands of rows. A direct “CSV to products” insert creates duplicates, bad prices, and half-finished imports.

## 1. Safe file uploads

```blade
<form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data">
    @csrf
    <input type="file" name="file" accept=".csv,text/csv">
    <button type="submit">Upload</button>
</form>
```

```php
<?php

$validated = $request->validate([
    'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
]);

$path = $validated['file']->store('imports');
```

Rules:

- Validate mime and size.
- Store files outside `public/` unless they must be public.
- Never trust the original filename as a path.

## 2. Why staging tables exist

A staging table is a waiting room.

Flow:

1. Upload CSV
2. Dump rows into `staging_products`
3. Validate each row
4. Move valid rows into `products`
5. Keep invalid rows for review

```php
Schema::create('staging_products', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('sku')->nullable();
    $table->string('title')->nullable();
    $table->string('price')->nullable();
    $table->string('quantity')->nullable();
    $table->boolean('is_valid')->default(false);
    $table->json('errors')->nullable();
    $table->timestamps();
});
```

Staging columns can stay strings. The CSV is dirty. Clean types belong on the real table.

## 3. Read a CSV

```php
<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ReadCsvAction
{
    /**
     * @return list<array<string, string|null>>
     */
    public function handle(string $path): array
    {
        $stream = Storage::readStream($path);

        if ($stream === false) {
            throw new RuntimeException('Unable to read CSV file.');
        }

        $header = fgetcsv($stream);

        if ($header === false) {
            fclose($stream);

            return [];
        }

        $rows = [];

        while (($data = fgetcsv($stream)) !== false) {
            $rows[] = array_combine($header, $data);
        }

        fclose($stream);

        return $rows;
    }
}
```

For large files, do not load everything into memory. Process in chunks.

## 4. Pipeline pattern

A pipeline passes a row through small steps:

1. Normalize SKU
2. Trim title
3. Parse price
4. Validate required fields
5. Save or reject

```php
<?php

declare(strict_types=1);

namespace App\Pipelines\Products;

use Closure;

final class NormalizeSku
{
    public function handle(array $row, Closure $next): array
    {
        $row['sku'] = strtoupper(trim((string) ($row['sku'] ?? '')));

        return $next($row);
    }
}
```

```php
<?php

declare(strict_types=1);

namespace App\Pipelines\Products;

use Closure;

final class ParsePrice
{
    public function handle(array $row, Closure $next): array
    {
        $price = str_replace(['$', ','], '', (string) ($row['price'] ?? ''));
        $row['price'] = is_numeric($price) ? round((float) $price, 2) : null;

        return $next($row);
    }
}
```

Run the pipeline:

```php
<?php

use App\Pipelines\Products\NormalizeSku;
use App\Pipelines\Products\ParsePrice;
use Illuminate\Pipeline\Pipeline;

$clean = app(Pipeline::class)
    ->send($row)
    ->through([
        NormalizeSku::class,
        ParsePrice::class,
    ])
    ->thenReturn();
```

Each class does one job. That is easier to test than a 200-line import method.

## 5. Validate then promote

```php
<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\StagingProduct;
use Illuminate\Support\Facades\Validator;

$stagingRows = StagingProduct::query()->where('is_valid', false)->cursor();

foreach ($stagingRows as $stagingRow) {
    $validator = Validator::make($stagingRow->toArray(), [
        'sku' => ['required', 'string'],
        'title' => ['required', 'string'],
        'price' => ['required', 'numeric', 'min:0'],
        'quantity' => ['required', 'integer', 'min:0'],
    ]);

    if ($validator->fails()) {
        $stagingRow->update([
            'is_valid' => false,
            'errors' => $validator->errors()->toArray(),
        ]);

        continue;
    }

    Product::query()->updateOrCreate(
        [
            'tenant_id' => $stagingRow->tenant_id,
            'sku' => $stagingRow->sku,
        ],
        $validator->validated(),
    );

    $stagingRow->update([
        'is_valid' => true,
        'errors' => null,
    ]);
}
```

`updateOrCreate` makes re-imports safe.

## 6. User feedback

After import, show:

- rows received
- rows imported
- rows failed
- a download of failed rows

Never say “success” if 400 rows failed.

## Common mistakes

1. Inserting CSV rows straight into production tables
2. Loading a 200MB file into one array
3. Using the uploaded filename as a storage path
4. No per-row error report
5. Running a huge import inside the HTTP request

Large imports belong on a queue. That is the next lesson.

## Practice

1. Create a CSV upload form.
2. Store the file and dump rows into `staging_products`.
3. Add two pipeline steps: normalize SKU and parse price.
4. Promote valid rows to `products`.
5. Show failed rows with error messages.

Sample CSV:

```csv
sku,title,price,quantity
abc-100,Wireless Mouse,$24.99,12
,Missing SKU,10,1
abc-101,Keyboard,not-a-price,4
```

## Recap

- Validate uploads.
- Stage dirty data before it becomes catalog data.
- Pipelines keep import steps small and testable.
- Report row-level failures.

## Next

Lesson 12: Queues, jobs, batches, and Redis.
