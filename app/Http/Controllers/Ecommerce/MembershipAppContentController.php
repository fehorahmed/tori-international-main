<?php

namespace App\Http\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Membership\AppBanner;
use App\Models\Membership\AppProduct;
use App\Models\Settings\Product;
use App\Services\ImageFile;
use App\Traits\UploadTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use Throwable;

class MembershipAppContentController extends Controller
{
    use UploadTrait;

    public function products()
    {
        abort_unless(auth()->user()->can('ecommerce_product'), 403);
        $appProducts = AppProduct::with('product')->orderBy('sort_order')->orderByDesc('id')->get();
        $availableProducts = Product::where('status', 1)->where('is_show', 1)
            ->whereNotIn('id', AppProduct::select('product_id'))
            ->orderBy('name')->get();

        return view('ecommerce.app-content.products', compact('appProducts', 'availableProducts'));
    }

    public function saveProduct(Request $request)
    {
        abort_unless(auth()->user()->can('ecommerce_product_create'), 403);
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'status' => 'required|boolean',
        ]);
        $product = Product::whereKey($data['product_id'])->where('status', 1)->where('is_show', 1)->firstOrFail();
        AppProduct::updateOrCreate(['product_id' => $product->id], [
            'sort_order' => $data['sort_order'] ?? 0,
            'status' => $data['status'],
        ]);

        return back()->with('success', 'App product saved.');
    }

    public function updateProduct(Request $request, AppProduct $appProduct)
    {
        abort_unless(auth()->user()->can('ecommerce_product_edit'), 403);
        $data = $request->validate(['sort_order' => 'required|integer|min:0|max:100000', 'status' => 'required|boolean']);
        $appProduct->update($data);
        return back()->with('success', 'App product updated.');
    }

    public function deleteProduct(AppProduct $appProduct)
    {
        abort_unless(auth()->user()->can('ecommerce_product_delete'), 403);
        $appProduct->delete();
        return back()->with('success', 'App product removed.');
    }

    public function banners()
    {
        abort_unless(auth()->user()->can('ecommerce_banner'), 403);
        $banners = AppBanner::orderBy('sort_order')->orderByDesc('id')->get();
        return view('ecommerce.app-content.banners', compact('banners'));
    }

    public function saveBanner(Request $request)
    {
        abort_unless(auth()->user()->can('ecommerce_banner_create'), 403);
        return $this->persistBanner($request, new AppBanner(), false);
    }

    public function updateBanner(Request $request, AppBanner $appBanner)
    {
        abort_unless(auth()->user()->can('ecommerce_banner_edit'), 403);
        return $this->persistBanner($request, $appBanner, true);
    }

    private function persistBanner(Request $request, AppBanner $appBanner, bool $editing)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:255',
            'image' => [$editing ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.AppBanner::MAX_UPLOAD_KB],
            'url' => 'nullable|url:http,https|max:2048',
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'status' => 'required|boolean',
        ], ['image.max' => 'The banner image must not exceed 4 MB.']);

        $newImage = null;
        if ($request->hasFile('image')) {
            try {
                $image = ImageManager::gd()->read($request->file('image')->getRealPath())
                    ->cover(AppBanner::IMAGE_WIDTH, AppBanner::IMAGE_HEIGHT)
                    ->toWebp(80);
            } catch (DecoderException) {
                throw ValidationException::withMessages(['image' => 'The banner image could not be read.']);
            }

            $newImage = ImageFile::store($image, 'uploads/membership/app-banners');
            $data['image'] = $newImage;
        } else {
            unset($data['image']);
        }
        $data['sort_order'] = $data['sort_order'] ?? 0;

        try {
            $previousImage = DB::transaction(function () use ($appBanner, $editing, $data) {
                $banner = $editing ? AppBanner::lockForUpdate()->findOrFail($appBanner->getKey()) : $appBanner;
                $previousImage = $banner->image;
                $banner->fill($data)->saveOrFail();

                return $previousImage;
            });
        } catch (Throwable $exception) {
            $this->deleteFile($newImage);

            throw $exception;
        }

        if ($newImage !== null) {
            $this->deleteFile($previousImage);
        }

        return redirect()->route('membership-app.banners')->with('success', 'App banner saved.');
    }

    public function deleteBanner(AppBanner $appBanner)
    {
        abort_unless(auth()->user()->can('ecommerce_banner_delete'), 403);
        $this->deleteFile($appBanner->image);
        $appBanner->delete();
        return back()->with('success', 'App banner deleted.');
    }
}
