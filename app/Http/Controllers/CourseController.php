<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\CourseCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CourseController extends Controller
{
    public function home(CourseCatalog $catalog): View
    {
        $this->ensureTenant();

        return view('course.home', [
            'modules' => $catalog->modules(),
            'lessonCount' => count($catalog->lessons()),
            'completed' => session('completed_lessons', []),
        ]);
    }

    public function lesson(string $slug, CourseCatalog $catalog): View
    {
        $this->ensureTenant();

        try {
            $lesson = $catalog->findBySlug($slug);
        } catch (\RuntimeException) {
            abort(404);
        }

        return view('course.lesson', [
            'modules' => $catalog->modules(),
            'lesson' => $lesson,
            'html' => $catalog->markdownHtml($lesson),
            'previous' => $catalog->previous($lesson['number']),
            'next' => $catalog->next($lesson['number']),
            'completed' => session('completed_lessons', []),
            'lessonCount' => count($catalog->lessons()),
        ]);
    }

    public function complete(string $slug, CourseCatalog $catalog, Request $request): RedirectResponse
    {
        try {
            $lesson = $catalog->findBySlug($slug);
        } catch (\RuntimeException) {
            abort(404);
        }

        $completed = $request->session()->get('completed_lessons', []);
        $completed[$lesson['slug']] = true;
        $request->session()->put('completed_lessons', $completed);

        $next = $catalog->next($lesson['number']);

        if ($next !== null) {
            return redirect()->route('lessons.show', $next['slug']);
        }

        return redirect()->route('course.home');
    }

    private function ensureTenant(): void
    {
        if (session()->has('tenant_id')) {
            return;
        }

        $tenantId = Tenant::query()->orderBy('id')->value('id');

        if ($tenantId !== null) {
            session(['tenant_id' => $tenantId]);
        }
    }
}
