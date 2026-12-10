<?php

namespace App\Http\Controllers\Ecommerce\API;

use App\Enumeration\RoleType;
use App\Facades\Cart;
use App\Facades\Compare;
use App\Facades\Wishlist;
use App\Models\Ecommerce\Banner;
use App\Models\Settings\Category;
use App\Models\Ecommerce\CouponUsage;
use App\Models\Settings\Product;
use App\Models\Settings\SubCategory;
use App\Models\User;
use App\Models\Supplier;
use App\Enumeration\SupplierType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\Settings\Brand;
use App\Models\Ecommerce\Coupon;
use App\Models\Ecommerce\Filter;
use App\Models\Ecommerce\Page;
use App\Models\Ecommerce\Setting;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Exception;

class FrontendController extends Controller
{
    public function registrationReferrer(Request $request)
    {
        $d = $request->validate(['type' => 'required|in:member,agent,membership_agent', 'code' => 'required|string|max:64']);
        $code = trim($d['code']);
        $id = \App\Services\Membership\ReferralService::resolve($d['type'], $code);
        $referrer = $d['type'] === 'agent' ? User::findOrFail($id) : Supplier::findOrFail($id);
        return response()->json(['name' => $referrer->name, 'type' => $d['type'], 'code' => $code]);
    }

    public function register(Request $request)
    {
        try {
            if (is_string($request->input('referral_code'))) {
                $request->merge(['referral_code' => trim($request->input('referral_code')) ?: null]);
            }
            $validated = $request->validate([
                'name'     => 'required|string|max:255',
                'mobile'   => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/D', 'unique:suppliers,mobile_no'],
                'email'    => 'nullable|string|email|max:255|unique:suppliers,email',
                'password' => 'required|string|min:8|max:128',
                'agree' => 'required|accepted',
                'branch_id' => 'nullable|integer|exists:sister_concerns,id',
                'division_id' => 'required|integer', 'district_id' => 'required|integer', 'upazila_id' => 'required|integer',
                'referral_code' => 'nullable|string|max:64',
                'referral_type' => 'nullable|required_with:referral_code|in:member,agent,membership_agent',
            ], ['mobile.regex' => 'Enter a valid 11-digit Bangladesh mobile number (e.g. 01712345678), without commas or other characters.']);

            $address = \App\Services\Membership\RegistrationAddressService::validate($request->all());
            $user = DB::transaction(function () use ($validated, $address) {
                $branch = \App\Models\BranchManagement\SisterConcern::whereKey($validated['branch_id'] ?? 1)
                    ->where('status', 1)->lockForUpdate()->first();
                if (! $branch) throw \Illuminate\Validation\ValidationException::withMessages(['branch_id' => 'Select an active branch.']);
                $mobile = $validated['mobile'];
                if (Supplier::withTrashed()->whereIn('mobile_no', [$mobile, substr($mobile, 1), '88'.$mobile, '+88'.$mobile])->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['mobile' => 'This mobile number already has an account. Please sign in or contact your branch.']);
                }
                $referrer = !empty($validated['referral_code'])
                    ? \App\Services\Membership\ReferralService::resolve($validated['referral_type'], $validated['referral_code']) : null;
                if ($referrer) \App\Services\Membership\ReferralService::ensureActive($validated['referral_type'], $referrer);
                $user = Supplier::create($address + [
                    'name' => $validated['name'], 'origin_sister_concern_id' => $branch->id,
                    'registration_source' => 'ecommerce',
                    'member_no' => generatePartyMemberNo($branch->id, SupplierType::$CUSTOMER),
                    'type' => SupplierType::$CUSTOMER, 'mobile_no' => $validated['mobile'],
                    'email' => $validated['email'] ?? null, 'password' => Hash::make($validated['password']), 'status' => 1,
                ]);
                \App\Services\Membership\RegistrationSavingsService::ensure($user);
                if ($referrer) DB::table('membership_referrals')->insert([
                    'customer_id' => $user->id, 'referrer_type' => $validated['referral_type'],
                    'referrer_id' => $referrer, 'referral_code' => $validated['referral_code'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                return $user;
            }, 3);

            Auth::guard('customer')->login($user);

            try {
                Cart::mergeGuestCartToUser($user->id);
            } catch (\Exception $e) {
                \Log::error("Failed to merge guest cart: ".$e->getMessage());
            }

            try {
                Wishlist::mergeGuestWishlistToUser($user->id);
            } catch (\Exception $e) {
                \Log::error("Failed to merge guest wishlist: ".$e->getMessage());
            }

            return response()->json([
                'message' => 'Registration successful.',
                'user' => $user->load('cards', 'shomriddhiAccount'),
                // 'token' => $token
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Return validation errors as JSON
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function login(Request $request){
        $request->validate([
            'login_id' => 'required',
            'password' => 'required',
        ]);

        try {
            $user = Supplier::where(function($query) use ($request) {
                $query->where('email', $request->login_id)
                      ->orWhere('mobile_no', $request->login_id)
                      ->orWhere('member_no', $request->login_id);
            })->where('type', '!=', SupplierType::$SUPPLIER)->first();

            if (!$user || $user->status != 1 || !Hash::check($request->password, $user->password)) {
                return response()->json([
                    'message' => 'Invalid credentials or inactive account.'
                ], 401);
            }

            Auth::guard('customer')->login($user);

            try {
                Cart::mergeGuestCartToUser($user->id);
            } catch (\Exception $e) {
                \Log::error("Failed to merge guest cart: ".$e->getMessage());
            }

            try {
                Wishlist::mergeGuestWishlistToUser($user->id);
            } catch (\Exception $e) {
                \Log::error("Failed to merge guest wishlist: ".$e->getMessage());
            }

            return response()->json([
                'message' => 'Login successful',
                'user' => Auth::guard('customer')->user()->load('cards', 'shomriddhiAccount')
            ]);

        } catch (\Exception $e) {
            \Log::error("Login error: ".$e->getMessage());
            return response()->json([
                'message' => 'Something went wrong during login.'
            ], 500);
        }
    }
    
    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();

        return response()->json(['message' => 'Logged out']);
    }

    public function changePassword(Request $request)
    {   
        $request->validate([
            'current_password' => ['required'],
            'new_password' => ['required', 'min:8', 'confirmed'], // assumes `confirm_password` is sent
        ]);

        if (!Hash::check($request->current_password, auth()->guard('customer')->user()->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        auth()->guard('customer')->user()->update([
            'password' => bcrypt($request->new_password),
        ]);

        return response()->json(['message' => 'Password changed successfully']);
    }
    public function forgotPassword(Request $request)
    {
        try {
            // Validate input
            $request->validate([
                'email' => 'required|email|exists:suppliers,email',
            ]);

            $email = $request->email;
            $user = Supplier::where('email', $email)->where('type', '!=', SupplierType::$SUPPLIER)->firstOrFail();

            // Generate token
            $token = Hash::make(Str::random(40));

            // Store in password_resets table
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => $token,
                    'created_at' => Carbon::now()
                ]
            );

            // Build SPA reset URL
            $resetUrl = url("/reset-password/{$token}?email=" . urlencode($email));

            // Send email using Notification
            Notification::route('mail', $email)
                ->notify(new ResetPasswordNotification($resetUrl));

            // Return JSON response for Vue SPA
            return response()->json([
                'status' => 'success',
                'message' => 'Password reset link sent to your email.',
                // optional: include for debugging or SPA display
                'reset_url' => $resetUrl,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Validation errors
            return response()->json([
                'status' => 'error',
                'message' => $e->validator->errors()->first(),
            ], 422);
        } catch (\Exception $e) {
            // Log the exception for debugging
            Log::error('Forgot Password Error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Unable to send reset link. Please try again later.',
            ], 500);
        }
    }
    public function resetPassword(Request $request)
    {
        // Validate incoming request
        $request->validate([
            'email' => 'required|email|exists:suppliers,email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed', // password_confirmation expected
        ]);

        // Check token in password_reset_tokens table
        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (!$reset) {
            return response()->json([
                'message' => 'Invalid or expired password reset token.'
            ], 422);
        }

        // Optional: Check if token is expired (e.g., older than 60 minutes)
        if (isset($reset->created_at) && Carbon::parse($reset->created_at)->addMinutes(60)->isPast()) {
            return response()->json([
                'message' => 'Token has expired. Please request a new password reset.'
            ], 422);
        }

        // Update the user's password
        $user = Supplier::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Delete token after successful reset
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json([
            'message' => 'Your password has been reset successfully!'
        ]);
    }
    public function update(Request $request)
    {
        $user = Auth::guard('customer')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:suppliers,email,' . $user->id,
            // Add other fields if needed
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user,
        ]);
    }
    public function getSearch(Request $request)
    {
        $query = $request->input('q', '');
        $limit = $request->input('limit', 5);

        if (empty($query)) {
            return response()->json([]);
        }

        $products = Product::select('id', 'name', 'slug', 'image')
            ->where('name', 'like', '%' . $query . '%')
            ->limit($limit)
            ->get()
            ->map(function($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'image' => $product->image,
                ];
            });

        return response()->json($products);
    }
    public function getPages(){
        $pages = Page::select('title','slug','status')->where('status', 1)->orderBy('sort')->orderBy('id')->get();
       
        return response()->json([
            'pages' => $pages,
        ]);
    }
    public function getPage($slug){
        $page = Page::where('slug',$slug)->where('status', 1)->first();
       
        return response()->json([
            'page' => $page,
        ]);
    }
    public function getCategories(){
        $f_categories = Category::with('subCategories:category_id,name,slug')->select('id','name','slug','image','status')->where('status', 1)->get();
        $s_categories = Category::with('subCategories:category_id,name,slug')->select('id','name','slug','image','status')->where('status', 1)->get();
        $categories = Category::with('subCategories:category_id,name,slug')->select('id','name','slug','image','status')->where('status', 1)->get();
        $brands = Brand::select('id','name','image','status')->where('status', 1)->withCount(['products as product_count'])->get();

        return response()->json([
            'f_categories' => $f_categories,
            's_categories' => $s_categories,
            'categories' => $categories,
            'brands' => $brands,
        ]);
    }
    public function getTopNicheProducts(){
        $top_sale_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_new_arrival','is_show','sort')->where('is_show',1)->where('status',1)->where('is_best_selling',1)->orderBy('sort','asc')->take(5)->get();
        $top_rating_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_trending','is_show','sort')->where('is_show',1)->where('status',1)->orderBy('rating','desc')->take(5)->get();
        $top_discount_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_featured','is_show','sort')->where('is_show',1)->where('status',1)->orderBy('discount_percent','desc')->take(5)->get();

        return response()->json([
            'top_sale_products' => $this->memberPrices($top_sale_products),
            'top_rating_products' => $this->memberPrices($top_rating_products),
            'top_discount_products' => $this->memberPrices($top_discount_products),
        ]);
    }
    public function getNewProducts(Request $request)
    {
        $limit = $request->input('limit', 10); // default 10
        $offset = $request->input('offset', 0);
        
        $products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_new_arrival','sort')
            ->where('status',1)
            ->where('is_new_arrival',1)
            ->orderBy('sort','asc')
            ->skip($offset)
            ->take($limit)
            ->get()
            ->toArray();

        $total = Product::select('id','status','is_new_arrival')->where('status',1)->where('is_new_arrival',1)->count();

        return response()->json([
            'products' => $this->memberPrices($products),
            'total' => $total,
        ]);
    }
    public function getHomeData(){
        $banners = Banner::select('type','sort','image','status','url')->where('type', 1)->where('status', 1)->orderBy('sort')->get();
        $new_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_new_arrival','sort')->where('status',1)->where('is_new_arrival',1)->orderBy('sort','asc')->get();
        $trending_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_trending','sort')->where('status',1)->where('is_trending',1)->orderBy('sort','asc')->get();
        $featured_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_featured','sort')->where('status',1)->where('is_featured',1)->orderBy('sort','asc')->get();
        $used_products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_used','sort')->where('status',1)->where('is_used',1)->orderBy('sort','asc')->get();

        $setting = Setting::first();

        return response()->json([
            'banners' => $banners,
            'new_products' => $this->memberPrices($new_products),
            'trending_products' => $this->memberPrices($trending_products),
            'featured_products' => $this->memberPrices($featured_products),
            'used_products' => $this->memberPrices($used_products),
            'setting' => $setting,
        ]);
    }
    // public function getProductData(){
    //     dd(request()->all());
    //     $products = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','is_new_arrival','sort')->where('status',1)->orderBy('sort','asc')->get()->toArray();

    //     return response()->json([
    //         'products' => $this->memberPrices($products),
    //     ]);
    // }
    public function getFilters(Request $request)
    {
        $brands = Brand::select('id','name','status')->where('status', 1)->withCount(['products as product_count'])->get();

        $filters = [];
        
        $slug = $request->get('slug');
        $category = Category::where('slug', $slug)->first();

        // If not found, try subcategory
        if (!$category) {
            $subcategory = SubCategory::where('slug', $slug)->first();

            if ($subcategory) {
                $category = $subcategory->category; // parent category
            }
        }

        if ($category) {
            $filters = $category->filters()
                ->with('options:id,filter_id,value')
                ->get([
                    'filters.id',       // specify table
                    'filters.name',
                    'filters.type'
                ]);
        }
        // dd($filters);
        return response()->json([
            'brands' => $brands,
            'filters' => $filters,
        ]);
    }
    public function getProductData()
    { 
        $query = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_new_arrival','is_show','sort')
            ->where('is_show',1)->where('status', 1)
            ->where('catalog_type', request('catalog_type') === 'package' ? 'package' : 'single');

        $priceColumn = \App\Services\Membership\DiscountService::eligible(Auth::guard('customer')->user())
            ? DB::raw('CASE WHEN member_discount_percent > COALESCE(discount_percent, 0) THEN LEAST(selling_price, GREATEST(0.01, GREATEST(selling_price, COALESCE(old_selling_price, 0)) - ROUND(GREATEST(selling_price, COALESCE(old_selling_price, 0)) * member_discount_percent / 100, 2))) ELSE selling_price END') : 'selling_price';

        $priceColumn = DB::raw(\App\Services\Offers\OfferService::sqlPrice((string) ($priceColumn instanceof \Illuminate\Database\Query\Expression ? $priceColumn->getValue(DB::connection()->getQueryGrammar()) : $priceColumn)));

        // Filters

        if ($brands = request('brands')) {
            $query->whereIn('brand_id', $brands);
        }

        $slug = request('slug');
        if($slug){
            $query->where(function ($q) use ($slug) {
                // Match products where category slug matches
                $q->whereHas('category', function ($q2) use ($slug) {
                    $q2->where('slug', $slug);
                })
                // OR where subcategory slug matches
                ->orWhereHas('subcategory', function ($q3) use ($slug) {
                    $q3->where('slug', $slug);
                });
            });
        }
        $minPrice = request('minPrice');
        $maxPrice = request('maxPrice');
        if ($minPrice && $maxPrice) {
            $query->whereBetween($priceColumn, [$minPrice, $maxPrice]);
        }

        // Sorting
        $sortBy = request('sortBy', 'relevance');
        switch ($sortBy) {
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'price_low_high':
                $query->orderBy($priceColumn, 'asc');
                break;
            case 'price_high_low':
                $query->orderBy($priceColumn, 'desc');
                break;
            default:
                $query->orderBy('sort', 'asc');
                break;
        }

        if ($selectedFilters = request('filters')) {
            $query->whereHas('filterValues', function($q) use ($selectedFilters) {
                $q->whereIn('filter_option_id', $selectedFilters);
            });
        }

        // Pagination
        $perPage = request('perPage', 10);
        $page = request('page', 1);
        $products = $query->skip(($page - 1) * $perPage)->take($perPage)->get()->toArray();

        return response()->json([
            'products' => $this->memberPrices($products),
        ]);
    }

    public function getProductDetailsData($slug){
        $product = Product::with('brand')->where('slug',$slug)->where('status',1)->firstOrFail();
        $product->setRelation('images', collect());
        $relatedProducts = Product::select('id','name','slug','image','youtube_video_link','catalog_type','package_warehouse_id','selling_price','old_selling_price','discount','discount_percent','member_discount_percent','status','total_review','rating','is_show','is_new_arrival','sort')->where('category_id', $product->category_id)->where('id', '!=', $product->id)->where('is_show',1)->where('status', 1)->get();
        return response()->json([
            'product' => $this->memberPrices($product),
            'relatedProducts' => $this->memberPrices($relatedProducts),
        ]);
    }
    private function memberPrices($value): array
    {
        $eligible = \App\Services\Membership\DiscountService::eligible(Auth::guard('customer')->user());
        if ($value instanceof Product) {
            return \App\Services\Membership\DiscountService::present($value->toArray(), $eligible);
        }
        $rows = is_array($value) ? $value : $value->toArray();
        return array_map(fn ($row) => \App\Services\Membership\DiscountService::present($row, $eligible), $rows);
    }

    public function checkCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric',
        ]);

        $coupon = Coupon::where('code', $request->code)->first();

        if (!$coupon) {
            return response()->json(['success' => false, 'message' => 'Coupon not found']);
        }

        // check active
        if (!$coupon->is_active) {
            return response()->json(['success' => false, 'message' => 'Coupon is inactive']);
        }

        // check date validity
        $today = now();
        if ($coupon->start_date && $today->lt($coupon->start_date)) {
            return response()->json(['success' => false, 'message' => 'Coupon not started yet']);
        }
        if ($coupon->end_date && $today->gt($coupon->end_date)) {
            return response()->json(['success' => false, 'message' => 'Coupon expired']);
        }

        // check minimum purchase
        if ($coupon->min_purchase && $request->subtotal < $coupon->min_purchase) {
            return response()->json([
                'success' => false,
                'message' => "Minimum purchase required ৳{$coupon->min_purchase}"
            ]);
        }

        $customerId = auth()->guard('customer')->user()->id ?? null;
        if ($customerId) {
            $alreadyUsed = CouponUsage::where('coupon_id', $coupon->id)
                ->where('customer_id', $customerId)
                ->exists();

            if ($alreadyUsed) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already used this coupon'
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'coupon' => [
                'code'=>$coupon->code,
                'type'=>$coupon->type,
                'discount'=>$coupon->discount,
            ],
            'message' => 'Coupon applied successfully'
        ]);
    }

}

