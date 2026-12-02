<?php

namespace App\Http\Controllers\API\Membership;

use App\Http\Controllers\Controller;
use App\Models\Membership\AppBanner;
use App\Models\Membership\AppProduct;

class AppContentImageController extends Controller
{
    public function banner(AppBanner $banner)
    {
        abort_unless($banner->status, 404);
        return $this->image($banner->image);
    }

    public function product(AppProduct $appProduct)
    {
        abort_unless($appProduct->status, 404);
        $product = $appProduct->product;
        abort_unless($product && $product->status && $product->is_show, 404);
        return $this->image($product->image);
    }

    private function image(?string $path)
    {
        abort_if(!$path || !str_starts_with($path, 'uploads/'), 404);
        $publicRoot = realpath(public_path());
        $imagePath = realpath(public_path($path));
        abort_if(!$publicRoot || !$imagePath || !str_starts_with($imagePath, $publicRoot.DIRECTORY_SEPARATOR) || !is_file($imagePath), 404);

        return response()->file($imagePath, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
