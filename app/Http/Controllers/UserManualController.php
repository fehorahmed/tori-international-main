<?php

namespace App\Http\Controllers;

use App\Support\ModularNavigation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserManualController extends Controller
{
    public function __invoke(Request $request, ModularNavigation $navigation)
    {
        $filters = $request->validate([
            'module' => ['nullable', 'string', 'max:80'],
            'topic' => ['nullable', 'string', 'size:40'],
            'from' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $sections = $navigation->manualSections($request->user());
        $module = $filters['module'] ?? null;
        $topic = $filters['topic'] ?? null;
        $from = $filters['from'] ?? null;

        if ($from !== null && $module === null) {
            $destination = $this->context($sections, $from);
            if ($destination !== []) {
                return redirect()->route('user-manual', $destination);
            }
        }

        $section = $module === null ? null : ($sections[$module] ?? abort(404));
        $article = $topic === null ? null : ($section['topics'][$topic] ?? abort(404));
        $search = trim($filters['q'] ?? '');
        if ($search !== '' && $section === null) {
            foreach ($sections as $key => $entry) {
                $topics = array_filter($entry['topics'], fn ($link) =>
                    Str::contains($entry['title'].' '.$link['title'].' '.$link['aliases'], $search, ignoreCase: true));
                if ($topics === []) {
                    unset($sections[$key]);
                } else {
                    $sections[$key]['topics'] = $topics;
                }
            }
        }

        $guide = $article ? config('user_manual.topics.'.$this->path($article['url'])) : null;
        $moduleGuide = $module ? config('user_manual.modules.'.$module) : null;

        return view('user_manual.index', compact('sections', 'module', 'section', 'article', 'guide', 'moduleGuide', 'search', 'from'));
    }

    private function context(array $sections, string $from): array
    {
        $path = trim($from, '/');
        $path = match (true) {
            str_starts_with($path, 'admin/sales-details/') => 'admin/sales',
            str_starts_with($path, 'admin/purchase-details/') => 'admin/purchase',
            str_starts_with($path, 'admin/stock-transfers-details/') => 'admin/stock-transfers',
            default => $path,
        };
        $best = [];
        $length = 0;
        foreach ($sections as $module => $section) {
            foreach ($section['topics'] as $topic => $link) {
                $target = $this->path($link['url']);
                if ($target === $path) {
                    return compact('module', 'topic');
                }
                if ($target !== 'admin/dashboard' && strlen($target) > $length && str_starts_with($path, $target.'/')) {
                    $best = compact('module', 'topic');
                    $length = strlen($target);
                }
            }
        }

        return $best;
    }

    private function path(string $url): string
    {
        return trim(parse_url($url, PHP_URL_PATH) ?? '', '/');
    }
}
