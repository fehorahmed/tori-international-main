<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;

use App\Models\Settings\Product;
use App\Models\Settings\Category;
use App\Models\Ecommerce\Filter;
use App\Services\CategoryImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ProductCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $permissionCreate = 'product_category_create';
        if (!auth()->user()->hasPermissionTo('product_category')) {
            abort(403, 'Unauthorized');
        }
        $pageTitle = 'Product Categories';
        
        return view('settings.product_categories.index', [
            'pageTitle' => $pageTitle,
            'permissionCreate' => $permissionCreate,
            'categoryRoutes' => $this->categoryRoutes($request),
        ]);
    }

    public function dataTable(Request $request)
    {
        $categoryRoutes = $this->categoryRoutes($request);
        $isEcommerce = $request->routeIs('ecom_product_categories.*');

        $query = Category::query();
        if ($isEcommerce) {
            $filters = $request->validate(['show_in_ecommerce' => ['nullable', 'in:0,1']]);
            if (isset($filters['show_in_ecommerce'])) {
                $query->where('show_in_ecommerce', (int) $filters['show_in_ecommerce']);
            }
        }

        $table = DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (Category $category) use ($categoryRoutes, $isEcommerce) {
                $btn = '';
                if(auth()->user()->can('product_category_edit')) {
                    $btn .= '<a href="' . route($categoryRoutes.'.edit', ['product_category' => $category->id]) . '" class="btn btn-info bg-gradient-info btn-sm btn-edit"><i class="fa fa-edit"></i></a>';
                    if (! $isEcommerce) {
                        $btn .= ' <a href="' . route('product-categories.add_edit_filter', ['product_category' => $category->id]) . '" class="btn btn-primary bg-gradient-primary btn-sm btn-edit">Add/Edit Filter</a>';
                    }
                }
                if (! $isEcommerce && auth()->user()->can('product_category_delete')) {
                    $btn .= ' <a role="button" data-id="' . $category->id . '" class="btn btn-danger btn-sm btn-delete"><i class="fa fa-trash"></i></a>';
                }
                return dropdownMenuContainer($btn);

            })
            ->editColumn('image', function (Category $category) {
                $image = $category->image;
                return '<img height="50px" src="'.asset($image && is_file(public_path(ltrim($image, '/'))) ? $image : 'img/no-image.webp').'">';
            })
            ->addColumn('status', function (Category $category) use ($isEcommerce) {
                $badgeClass = $category->status ? 'badge-success' : 'badge-danger';
                $label = $category->status ? 'Active' : 'Inactive';
                if ($isEcommerce || ! auth()->user()->can('product_category_edit')) {
                    return '<span class="badge ' . $badgeClass . '">' . $label . '</span>';
                }

                $route = route('product-categories.toggle_status', $category->id);
                return '<a href="' . $route . '" class="badge ' . $badgeClass . '">' . $label . '</a>';
            })
            ->rawColumns(['action', 'image', 'status']);

        if (! $isEcommerce) {
            $table->removeColumn('show_in_ecommerce');
        }

        return $table->toJson();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('product_category_create')) {
            abort(403, 'Unauthorized');
        }

        $pageTitle = 'Product Category';
        return view('settings.product_categories.create', [
            'pageTitle' => $pageTitle,
            'categoryRoutes' => $this->categoryRoutes($request),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, CategoryImage $categoryImage)
    {
        if (!auth()->user()->hasPermissionTo('product_category_create')) {
            abort(403, 'Unauthorized');
        }
        // Validate the request data
        $validatedData = $request->validate([
            'name' => [
                'required', 'max:255',
                Rule::unique('categories')->whereNull('deleted_at')
            ],
            'slug' => [
                'required', 'max:255',
                Rule::unique('categories')->whereNull('deleted_at')
            ],
            'show_in_ecommerce' => [
                Rule::excludeIf(! $request->routeIs('ecom_product_categories.*')),
                'required', 'boolean',
            ],
            'image' => [
                'nullable', 'mimes:jpg,png,jpeg,webp'
            ],
        ]);

        $image = null;
        DB::beginTransaction();

        try {

            if ($request->hasFile('image')) {
                $image = $categoryImage->store($categoryImage->encode($request->file('image')->getRealPath()));
            }
            $validatedData['image'] = $image;
            $validatedData['create_user_id'] = auth()->id();

            $lastCategory = Category::orderBy('id', 'desc')->first();
            $lastCode = $lastCategory ? intval($lastCategory->code) : 0;
            $validatedData['code'] = str_pad($lastCode + 1, 2, '0', STR_PAD_LEFT);

            // Create a new Product record in the database
            $product = Category::create($validatedData);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            if ($image !== null) {
                File::delete(public_path($image));
            }
            // Handle the error and redirect with an error message
            return redirect()->back()->withInput()->with('error', 'An error occurred while creating the Product category: ' . $e->getMessage());
        }

        return redirect()->route($this->categoryRoutes($request).'.index', ['product_type' => $request->product_type])->with('success', 'Product category created successfully');
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $product_category, Request $request)
    {
        if (!auth()->user()->hasPermissionTo('product_category_edit')) {
            abort(403, 'Unauthorized');
        }

        $pageTitle = 'Product Category';
        return view('settings.product_categories.edit', [
            'pageTitle' => $pageTitle,
            'product_category' => $product_category,
            'categoryRoutes' => $this->categoryRoutes($request),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $product_category, CategoryImage $categoryImage)
    {
        if (!auth()->user()->hasPermissionTo('product_category_edit')) {
            abort(403, 'Unauthorized');
        }
        // Validate the request data
        $validatedData = $request->validate([
            'name' => [
                'required', 'max:255',
                Rule::unique('categories')
                    ->ignore($product_category)
                    ->whereNull('deleted_at')
            ],
            'slug' => [
                'required', 'max:255',
                Rule::unique('categories')
                    ->ignore($product_category)
                    ->whereNull('deleted_at')
            ],
            'show_in_ecommerce' => [
                Rule::excludeIf(! $request->routeIs('ecom_product_categories.*')),
                'required', 'boolean',
            ],
            'image' => [
                'nullable', 'mimes:jpg,png,jpeg,webp'
            ],
        ]);

        $image = null;
        $previousImage = null;
        unset($validatedData['image']);
        DB::beginTransaction();

        try {
            if ($request->hasFile('image')) {
                $image = $categoryImage->store($categoryImage->encode($request->file('image')->getRealPath()));
                $product_category = Category::whereKey($product_category->id)->lockForUpdate()->firstOrFail();
                $previousImage = $product_category->image;
                $validatedData['image'] = $image;
            }
            $validatedData['alter_user_id'] = auth()->id();

            $product_category->update($validatedData);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            if ($image !== null) {
                File::delete(public_path($image));
            }
            // Handle the error and redirect with an error message
            return redirect()->back()->withInput()
                ->with('error', 'An error occurred while updating the Product category: ' . $e->getMessage());
        }

        if ($previousImage !== null) {
            $path = ltrim($previousImage, '/');
            try {
                if (preg_match('~^uploads/product_category/image/(?:optimized/)?[\w.-]+\.(?:jpe?g|png|webp)$~i', $path)
                    && !Category::withTrashed()->whereIn('image', [$path, '/'.$path])->exists()) {
                    File::delete(public_path($path));
                }
            } catch (\Exception $e) {
                report($e);
            }
        }

        return redirect()->route($this->categoryRoutes($request).'.index', ['product_type' => $request->product_type])->with('success', 'Product category updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Category $product_category)
    {
        try {
            if (!auth()->user()->hasPermissionTo('product_category_delete')) {
                abort(403, 'Unauthorized');
            }
            $product = Product::where('category_id', $product_category->id)->first();
            if ($product) {
                // If a related Supplier exists, return an error message
                return response()->json(['success' => false, 'message' => 'It has product logs. Cannot delete.'], Response::HTTP_OK);
            }
            // Delete the Product record
            $product_category->delete();
            // Return a JSON success response
            return response()->json(['success' => true, 'message' => 'Product category deleted successfully'], Response::HTTP_OK);
        } catch (\Exception $e) {
            // Handle any errors, such as record not found
            return response()->json(['success' => false, 'message' => 'Product category not found: ' . $e->getMessage()], Response::HTTP_OK);
        }
    }

    public function toggleStatus(Category $product_category)
    {
        try {
            $product_category->status = !$product_category->status;
            $product_category->save();

            return redirect()->route('product-categories.index')->with('success', 'Category Status Updated Successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something Went Wrong!');
        }
    }

    public function addEditFilter(Category $product_category)
    {
        try {
            $filters = Filter::all();
            // selected filters for this category
            $selectedFilters = $product_category->filters->pluck('id')->toArray();
            return view('settings.product_categories.add_edit_filter', compact('product_category', 'filters', 'selectedFilters'));
        } catch (\Exception $e) {
            return redirect()->route('product-categories.index')->with('error', 'Category not found: ' . $e->getMessage());
        }
    }

    public function addEditFilterPost(Request $request, Category $product_category)
    {
        $validatedData = $request->validate([
            'filters' => 'nullable|array',
            'filters.*' => 'exists:filters,id',
        ]);

        // Sync the selected filters with the category
        $product_category->filters()->sync($validatedData['filters'] ?? []);

        return redirect()->route('product-categories.index')->with('success', 'Category filters updated successfully');
    }

    private function categoryRoutes(Request $request): string
    {
        return $request->routeIs('ecom_product_categories.*') ? 'ecom_product_categories' : 'product-categories';
    }
}
