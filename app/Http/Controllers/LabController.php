<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\View\View;

final class LabController extends Controller
{
    public function __invoke(): View
    {
        if (! session()->has('tenant_id')) {
            $tenantId = Tenant::query()->orderBy('id')->value('id');

            if ($tenantId !== null) {
                session(['tenant_id' => $tenantId]);
            }
        }

        return view('course.labs');
    }
}
