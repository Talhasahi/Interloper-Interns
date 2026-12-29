<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;

final class ImportCsvRowsAction
{
    /**
     * @return array{imported: int, failed: list<array{row: int, errors: list<string>}>}
     */
    public function handle(int $tenantId, string $csv): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($csv)) ?: [];
        $header = str_getcsv((string) array_shift($lines));
        $imported = 0;
        $failed = [];

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $rowNumber = $index + 2;
            $values = str_getcsv($line);
            $row = [];

            foreach ($header as $columnIndex => $column) {
                $row[trim((string) $column)] = isset($values[$columnIndex]) ? trim((string) $values[$columnIndex]) : null;
            }

            $row['sku'] = strtoupper((string) ($row['sku'] ?? ''));
            $row['price'] = str_replace(['$', ','], '', (string) ($row['price'] ?? ''));

            $validator = Validator::make($row, [
                'sku' => ['required', 'string', 'max:50'],
                'title' => ['required', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:100'],
                'cost' => ['required', 'numeric', 'min:0'],
                'price' => ['required', 'numeric', 'min:0'],
                'quantity' => ['required', 'integer', 'min:0'],
            ]);

            if ($validator->fails()) {
                $failed[] = [
                    'row' => $rowNumber,
                    'errors' => $validator->errors()->all(),
                ];

                continue;
            }

            $data = $validator->validated();

            $category = Category::query()->firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'name' => $data['category'],
                ],
            );

            Product::query()->updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'sku' => $data['sku'],
                ],
                [
                    'category_id' => $category->id,
                    'title' => $data['title'],
                    'cost' => $data['cost'],
                    'price' => $data['price'],
                    'quantity' => $data['quantity'],
                    'is_active' => true,
                ],
            );

            $imported++;
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
        ];
    }
}
