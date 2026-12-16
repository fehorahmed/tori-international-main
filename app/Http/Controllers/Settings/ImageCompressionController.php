<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class ImageCompressionController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        return $this->compress($request, 'categories:compress-images');
    }

    public function products(Request $request): JsonResponse
    {
        return $this->compress($request, 'products:compress-images');
    }

    private function compress(Request $request, string $command): JsonResponse
    {
        if (!$request->isMethod('POST')) {
            // Only an intentional browser navigation may run the command via GET.
            if (!$request->isMethod('GET')
                || !in_array($request->header('Sec-Fetch-Site'), ['none', 'same-origin'], true)
                || $request->header('Sec-Fetch-Mode') !== 'navigate'
                || $request->header('Sec-Fetch-User') !== '?1') {
                return response()->json([
                    'success' => false,
                    'message' => 'Open this URL directly in your browser or submit a POST with a CSRF token.',
                ], 403, ['Cache-Control' => 'no-store']);
            }
        }

        $exitCode = Artisan::call($command, ['--apply' => true]);

        return response()->json([
            'success' => $exitCode === 0,
            'output' => trim(Artisan::output()),
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
