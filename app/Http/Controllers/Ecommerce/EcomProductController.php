<?php

namespace App\Http\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Settings\Brand;
use App\Models\Settings\Category;
use App\Models\Ecommerce\Filter;
use App\Models\Settings\Product;
use App\Models\Ecommerce\ProductImage;
use App\Models\Settings\SubCategory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Settings\Unit;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Ramsey\Uuid\Uuid;
use App\Traits\UploadTrait;

class EcomProductController extends Controller
{
    use UploadTrait;

    private const HIGHLIGHT_FIELDS = [
        'is_featured' => 'Featured',
        'is_trending' => 'Trending',
        'is_best_selling' => 'Best Selling',
        'is_new_arrival' => 'New Arrival',
    ];

    public function index()
    {
        return view('ecommerce.product.all', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'merchandisingFlags' => self::HIGHLIGHT_FIELDS,
        ]);
    }

    public function dataTable(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'is_show' => ['nullable', 'in:0,1'],
            'status' => ['nullable', 'in:0,1'],
            'is_featured' => ['nullable', 'in:0,1'],
            'is_trending' => ['nullable', 'in:0,1'],
            'is_best_selling' => ['nullable', 'in:0,1'],
            'is_new_arrival' => ['nullable', 'in:0,1'],
        ]);

        $query = Product::with('unit','brand','category');
        if ($request->input('offer') == 1) {
            $query->where('discount','>',0);
        }
        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->filter(function ($query) use ($request, $filters) {
                foreach ($filters as $column => $value) {
                    if ($value !== null) {
                        $query->where($column, (int) $value);
                    }
                }

                if ($search = $request->input('search.value')) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "{$search}%");
                    });
                }
            })
            ->addColumn('action', function(Product $product) {
                $btn = '';
                if ($product->isPackage()) return auth()->user()->can('ecommerce_product_edit') ? '<a class="btn btn-primary btn-sm" href="'.route('product-packages.edit', $product).'">Edit Package</a>' : '';
                if(auth()->user()->can('product_edit')) {
                    $btn .='<a href="'.route('ecom_product.edit', ['product' => $product->id]).'" class="btn btn-primary bg-gradient-primary btn-sm btn-edit"><i class="fa fa-edit"></i></a>&nbsp;';
                }
                if(auth()->user()->can('product_images')) {
                    $btn .='<a href="'.route('ecom_product.images', ['product' => $product->id]).'" class="btn btn-primary bg-gradient-primary btn-sm btn-edit">Images</a>';
                }
                if(auth()->user()->can('product_images')) {
                    $btn .=' <a href="'.route('ecom_product.filters', ['product' => $product->id]).'" class="btn btn-primary bg-gradient-primary btn-sm btn-edit">Filters</a>';
                }
                return $btn;
            })
            ->editColumn('image', function (Product $product) {
                $preview_html = '';
                $preview_html .= '<div class="zoom-gallery">';
                $preview_html .= '<a class="image_preview" title="'. $product->name .'" data-source="'. asset(file_exists($product->image) ? $product->image : 'img/no-image.webp') .'" href="'. asset(file_exists($product->image) ? $product->image : 'img/no-image.webp') .'"><img height="50px" src="'.asset(file_exists($product->image) ? $product->image : 'img/no-image.webp').'"></a>';
                $preview_html .= '</div>';
                return $preview_html;
            })
             ->addColumn('is_show', function (Product $product) {
                $route = route('product.toggle_show', $product->id);
                $badgeClass = $product->is_show ? 'badge-success' : 'badge-danger';
                $label = $product->is_show ? 'Show' : 'Hide';
                return '<a href="' . $route . '" class="badge ' . $badgeClass . '">' . $label . '</a>';
            })
             ->addColumn('status', function (Product $product) {
                $route = route('product.toggle_status', $product->id);
                $badgeClass = $product->status ? 'badge-success' : 'badge-danger';
                $label = $product->status ? 'Active' : 'Inactive';
                return '<a href="' . $route . '" class="badge ' . $badgeClass . '">' . $label . '</a>';
            })
            ->addColumn('brand', function(Product $product) {
                return $product->brand->name ?? '';
            })
            ->addColumn('category', function(Product $product) {
                return $product->category->name ?? '';
            })
            ->addColumn('unit', function(Product $product) {
                return $product->unit->name ?? '';
            })
            ->addColumn('pack_size', function(Product $product) {
                return $product->pack_size->name ?? '';
            })
            ->rawColumns(['action','is_show','status','image'])
            ->toJson();
    }

    public function add() {
        $units = Unit::where('status',1)->get();
        $brands = Brand::where('status',1)->whereNotIn('id',[0])->get();
        $categories = Category::where('status',1)->get();
        $maxSort = (Product::max('sort') ?? 0) + 1;
        // dd((Product::max('sort') ?? 0) + 1);

        return view('ecommerce.product.add',compact('units','brands','categories','maxSort'));
    }

    public function addPost(Request $request) {
        abort_if(!auth()->user()->can('ecommerce_product_create'), 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug',
            'description' => 'nullable',
            'brand' => 'nullable',
            'category' => 'nullable',
            'sub_category' => 'nullable',
            'unit' => 'required',
            'alert_quantity' => 'required',
            'selling_price' => 'required|min:0',
            'discount' => 'required|numeric|decimal:0,2|min:0|max:100',
            'referral_bonus_percent' => 'nullable|numeric|decimal:0,2|min:0|max:100',
            'member_discount_percent' => 'nullable|numeric|decimal:0,2|min:0|max:99.99',
            'is_featured' => 'nullable',
            'is_trending' => 'nullable',
            'is_best_selling' => 'nullable',
            'is_new_arrival' => 'nullable',
            'status' => 'required',
            'image' => [
                'nullable', 'mimes:jpg,png,jpeg,webp'
            ],
        ]);


        $lastProduct = Product::where('category_id', $request->category)
            ->where('code', 'like', '%-%')
            ->orderByRaw('CAST(SUBSTRING_INDEX(code, "-", -1) AS UNSIGNED) DESC')
            ->first();

        $category = Category::findOrFail($request->category);
        // Generate the next code
        if ($lastProduct && preg_match('/-(\d+)$/', $lastProduct->code, $matches)) {
            $nextCodeNumber = intval($matches[1]) + 1;
        } else {
            $nextCodeNumber = 1;
        }
        $newCode = $category->prefix . '-' . str_pad($nextCodeNumber, 4, '0', STR_PAD_LEFT);

        \App\Services\Membership\DiscountService::validateRates($request->discount, $request->input('member_discount_percent', 0));
        $image = null;
        DB::beginTransaction();
        try{
            if ($request->hasFile('image')) {
                $image = $this->uploadImage($request->file('image'), Product::IMAGE_UPLOAD_PATH, squareSize: Product::IMAGE_SIZE);
            }

            $slug = $request->slug ?: Str::slug($request->name);
            $product = new Product();
            $product->name = $request->name;
            $product->slug = $slug;
            $product->code = $newCode;
            $product->alert_quantity = $request->alert_quantity;
            $product->unit_id = $request->unit;
            $product->category_id = $request->category;
            $product->sub_category_id = $request->sub_category;
            $product->brand_id = $request->brand;
            $product->description = $request->description;
            $product->short_description = $request->short_description;
            $product->image = $image;
            if ($request->has('referral_bonus_percent')) {
                $product->referral_bonus_percent = $request->input('referral_bonus_percent') ?? 0;
            }
            $product->member_discount_percent = ($request->input('member_discount_percent') ?? $product->member_discount_percent ?? 0);
            $product->old_selling_price = $request->selling_price; 
            if($request->discount > 0){
                $discount_amount = floor($request->selling_price * ($request->discount / 100));
                $product->discount_percent = $request->discount;
                $product->discount = $discount_amount;
                $product->selling_price = $request->selling_price - $discount_amount;
            }else{
                $product->selling_price = $request->selling_price;
            }
            $product->youtube_video_link = $request->youtube_video_link;
            $product->is_featured = $request->is_featured;
            $product->is_trending = $request->is_trending;
            $product->is_best_selling = $request->is_best_selling;
            $product->is_new_arrival = $request->is_new_arrival;
            $product->is_show = $request->is_show;
            $product->status = $request->status;
            $product->sort = $request->sort;
            $product->user_id = Auth::id();
            $product->save();
            DB::commit();

        }catch(Exception $exception){
            DB::rollBack();
            $this->deleteFile($image);
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->route('ecom_product')->with('message', 'Product add successfully.');
    }

    public function edit(Product $product) {
        $units = Unit::where('status',1)->get();
        $brands = Brand::where('status',1)->whereNotIn('id',[0])->get();
        $categories = Category::where('status',1)->get();

        return view('ecommerce.product.edit', compact('product','units','brands','categories'));
    }

    public function editPost(Product $product, Request $request) {
        abort_if($product->isPackage(), 403, 'Edit packages from Product Packages.');
        abort_if(!auth()->user()->can('ecommerce_product_edit'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable',
            'short_description' => 'nullable',
            'brand' => 'nullable',
            'category' => 'nullable',
            'sub_category' => 'nullable',
            'unit' => 'required',
            'alert_quantity' => 'required',
            'selling_price' => 'required|min:0',
            'discount' => 'required|numeric|decimal:0,2|min:0|max:100',
            'referral_bonus_percent' => 'nullable|numeric|decimal:0,2|min:0|max:100',
            'member_discount_percent' => 'nullable|numeric|decimal:0,2|min:0|max:99.99',
            'is_featured' => 'nullable',
            'is_trending' => 'nullable',
            'is_best_selling' => 'nullable',
            'is_new_arrival' => 'nullable',
            'sort' => 'required',
            'status' => 'required',
            'image' => [
                'nullable', 'mimes:jpg,png,jpeg,webp'
            ],

        ]);

        $slug = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        // Existing products can share a legacy slug; only validate a new slug for uniqueness.
        if ($slug !== $product->slug || $slug === '') {
            validator(['slug' => $slug], [
                'slug' => ['required', 'max:255', Rule::unique('products', 'slug')->ignore($product)],
            ])->validate();
        }

        \App\Services\Membership\DiscountService::validateRates($request->discount, $request->input('member_discount_percent') ?? $product->member_discount_percent ?? 0);
        $image = null;
        $previousImage = null;
        DB::beginTransaction();
        try{
            if ($request->hasFile('image')) {
                $image = $this->uploadImage($request->file('image'), Product::IMAGE_UPLOAD_PATH, squareSize: Product::IMAGE_SIZE);
                $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                $previousImage = $product->image;
                $product->image = $image;
            }

            $product->name = $request->name;
            $product->slug = $slug;
            $product->unit_id = $request->unit;
            $product->brand_id = $request->brand;
            $product->category_id = $request->category;
            $product->sub_category_id = $request->sub_category;
            $product->alert_quantity = $request->alert_quantity;
            $product->short_description = $request->short_description;
            $product->description = $request->description;
            if ($request->has('referral_bonus_percent')) {
                $product->referral_bonus_percent = $request->input('referral_bonus_percent') ?? 0;
            }
            $product->member_discount_percent = ($request->input('member_discount_percent') ?? $product->member_discount_percent ?? 0);
            $product->old_selling_price = $request->selling_price;
            if($request->discount > 0){
                // dd('dd');
                $discount_amount = floor($request->selling_price * ($request->discount / 100));
                $product->discount_percent = $request->discount;
                $product->discount = $discount_amount;
                $product->selling_price = $request->selling_price - $discount_amount;
            }else{
                $product->discount_percent = 0;
                $product->discount = 0;
                $product->selling_price = $request->selling_price;
            }
            $product->youtube_video_link = $request->youtube_video_link;
            $product->is_featured = $request->is_featured;
            $product->is_trending = $request->is_trending;
            $product->is_best_selling = $request->is_best_selling;
            $product->is_new_arrival = $request->is_new_arrival;
            $product->sort = $request->sort;
            $product->is_show = $request->is_show;
            $product->status = $request->status;
            $product->save();

            DB::commit();

        }catch(Exception $exception){
            DB::rollBack();
            $this->deleteFile($image);
            return redirect()->back()->with('error', $exception->getMessage());
        }

        if ($previousImage) {
            $path = ltrim($previousImage, '/');
            try {
                if (preg_match('~^uploads/product/image/(?:optimized/)?[\w.-]+\.(?:jpe?g|png|webp)$~i', $path)
                    && !Product::withTrashed()->whereIn('image', [$path, '/'.$path])->exists()) {
                    $this->deleteFile($path);
                }
            } catch (Exception $exception) {
                report($exception);
            }
        }

        return redirect()->route('ecom_product')->with('message', 'Product edit successfully.');
    }
    public function productImages(Product $product) {
        $units = Unit::where('status',1)->get();
        $brands = Brand::where('status',1)->whereNotIn('id',[0])->get();
        $categories = Category::where('status',1)->get();

        return view('ecommerce.product.images', compact('product','units','brands','categories'));
    }
    public function productImagesUpload(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:1200'],
        ]);

        $path = null;
        try {
            $path = $this->uploadImage($validated['file'], 'product_images');

            $image = ProductImage::create([
                'product_id' => $validated['product_id'],
                'path' => $path,
            ]);

            $image->fullPath = asset($path);

            return response()->json(['success' => true, 'data' => $image->toArray()]);
        } catch (Exception $exception) {
            $this->deleteFile($path);
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Could not upload this image. Please try another file.',
            ], 500);
        }
    }
    public function productImagesPost(Product $product, Request $request) {
        $request->validate([
            'imagesId.*' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try{
            if ($request->imagesId) {
                for ($i = 0; $i < sizeof($request->imagesId); $i++) {
                    $image = ProductImage::where('id', $request->imagesId[$i])->first();
    
                    if ($image->product_id == null || $image->thumbs == null) {
                        $filename = Uuid::uuid1()->toString();
                        $ext = pathinfo($image->path, PATHINFO_EXTENSION);
    
                        $thumbsSavePath = 'uploads/product_images/thumbs/' . $filename . '.' . $ext;
    
                        // Thumbs Image
                        //$thumb = Image::make(public_path($image->path))->resize(650, 650);
                        //$thumb->save(public_path($thumbsSavePath), 50);
    
                        //$image->thumbs = $thumbsSavePath;
                    }
    
                    $image->product_id = $product->id;
                    $image->sort = $i + 1;
                    $image->save();
                }
    
                // Delete Images
                $images = ProductImage::where('product_id', $product->id)
                    ->whereNotIn('id', $request->imagesId)
                    ->get();
    
                foreach ($images as $image) {
                    $this->deleteFile($image->path);
                    $this->deleteFile($image->thumbs);
                    $image->delete();
                }
            }

            DB::commit();

            return redirect()->route('ecom_product')->with('message', 'Product Image Uploaded successfully.');
        }catch(Exception $exception){
            DB::rollBack();
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }
    public function productFilters(Product $product)
    {
        // Get category filters with options
        $categoryFilters = $product->category
            ->filters()
            ->with('options')
            ->get();
            
        // Get existing selected filters for product
        $productFilterValues = $product->filterValues()->get(); // product_filter_values table

        return view('ecommerce.product.filters', compact('product', 'categoryFilters', 'productFilterValues'));
    }

    public function productFiltersPost(Product $product, Request $request)
    {
        DB::transaction(function () use ($product, $request) {

            $filters = $request->input('filters', []);
            
            foreach($filters as $filterId => $value) {
                $filter = Filter::find($filterId);
                if (!$filter) continue;

                if (in_array($filter->type, ['select','radio','checkbox'])) {
                    $optionId = $value;
                    $valueText = $filter->options()->find($optionId)->value ?? null;
                } else {
                    $optionId = null;
                    $valueText = $value;
                }
                // dd($optionId);
                // Update or create
                $product->filterValues()->updateOrCreate(
                    ['filter_id' => $filterId],
                    ['filter_option_id' => $optionId, 'value_text' => $valueText]
                );
            }
        });

        return redirect()->route('ecom_product')->with('success', 'Product filters updated successfully!');
    }
    public function productDeleteImage(Product $product)
    {
        $this->deleteFile($product->image);
        $product->image = null; // ডাটাবেস থেকে ইমেজ কলাম খালি করা
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'ছবিটি সফলভাবে ডিলিট করা হয়েছে।'
        ]);
    }

    public function bulkUpdate(Request $request)
    {
        $data = $request->validate([
            'product_ids' => ['required', 'array', 'list', 'min:1'],
            'product_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'field' => ['required', 'string', Rule::in([...array_keys(self::HIGHLIGHT_FIELDS), 'is_show'])],
            'value' => ['required', 'integer', 'in:0,1'],
        ]);

        DB::transaction(function () use ($data) {
            $productIds = Product::whereKey($data['product_ids'])->orderBy('id')->lockForUpdate()->pluck('id');
            if ($productIds->count() !== count($data['product_ids'])) {
                throw ValidationException::withMessages([
                    'product_ids' => 'One or more selected products no longer exist. Clear the selection and try again.',
                ]);
            }

            Product::whereKey($productIds->all())->update([$data['field'] => (int) $data['value']]);
        }, 3);

        return response()->json(['message' => count($data['product_ids']) . ' selected products updated.']);
    }

    public function toggleStatus(Product $product)
    {
        $product->status = !$product->status;
        $product->save();
        return redirect()->back()->with('message', 'Product status updated successfully.');
    }

    public function toggleShow(Product $product)
    {
        $product->is_show = !$product->is_show;
        $product->save();
        return redirect()->back()->with('message', 'Product show status updated successfully.');
    }

    public function productSubCategory(Request $request)
    {
        try {
            $sub_categories = SubCategory::where('category_id', $request->category)->get()->toArray();
            return response()->json(['status' => true, 'sub_categories' => $sub_categories]);
        } catch (Exception $exception) {
            return response()->json(['status' => false, 'sub_categories' => '']);
        }
    }
}

