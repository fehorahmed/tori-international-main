<?php

use App\Http\Controllers\Ecommerce\API\CartController;
use App\Http\Controllers\Ecommerce\API\CompareController;
use App\Http\Controllers\Ecommerce\API\FrontendController;
use App\Http\Controllers\Ecommerce\API\OrderController;
use App\Http\Controllers\Ecommerce\API\ProductReviewController;
use App\Http\Controllers\Ecommerce\API\WishlistController;
use App\Http\Controllers\Ecommerce\GalleryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// 
//     Route::get('/user', function (Request $request) {
//         return $request->user();
//     });
// });

//Public Routes
Route::middleware(['ecommerce'])->group(function() {
    Route::post('login', [FrontendController::class, 'login']);
    Route::get('registration-referrer', [FrontendController::class, 'registrationReferrer'])->middleware('throttle:30,1');
    Route::post('register', [FrontendController::class, 'register']);
    Route::get('registration-options', [\App\Http\Controllers\API\Membership\RegistrationController::class, 'options']);
    Route::get('checkout-locations', [\App\Http\Controllers\Ecommerce\API\CheckoutLocationController::class, 'index']);
    Route::get('registration-locations', [\App\Http\Controllers\API\Membership\RegistrationController::class, 'locations']);
    Route::post('forgot-password', [FrontendController::class, 'forgotPassword']);
    Route::post('reset-password', [FrontendController::class, 'resetPassword']);

    Route::get('special-offer-availability', [\App\Http\Controllers\Ecommerce\API\SpecialOfferController::class, 'availability']);
    Route::get('special-offer-banners', [\App\Http\Controllers\Ecommerce\API\SpecialOfferController::class, 'banners']);
    Route::get('special-offers', [\App\Http\Controllers\Ecommerce\API\SpecialOfferController::class, 'index']);
    Route::get('get-search', [FrontendController::class, 'getSearch']);
    Route::get('get-pages', [FrontendController::class, 'getPages']);
    Route::get('get-page/{slug}', [FrontendController::class, 'getPage']);
    Route::get('get-galleries', [GalleryController::class, 'getGalleries']);
    Route::get('get-categories', [FrontendController::class, 'getCategories']);
    Route::get('get-top-niche-products', [FrontendController::class, 'getTopNicheProducts']);
    Route::get('get-new-products', [FrontendController::class, 'getNewProducts']);
    Route::get('get-home-data', [FrontendController::class, 'getHomeData']);
    Route::get('get-filters', [FrontendController::class, 'getFilters']);
    Route::get('get-product-data', [FrontendController::class, 'getProductData']);
    Route::get('get-product-details-data/{slug}', [FrontendController::class, 'getProductDetailsData']);
    Route::post('check-coupon', [FrontendController::class, 'checkCoupon']);

    Route::prefix('cart')->group(function() {
        Route::post('add', [CartController::class,'add']);
        Route::post('update/{productId}', [CartController::class,'update']);
        Route::delete('remove/{productId}', [CartController::class,'remove']);
        Route::post('coupon', [CartController::class,'applyCoupon']);
        Route::delete('coupon', [CartController::class,'removeCoupon']);
        Route::get('summary', [CartController::class,'summary']);
        Route::post('clear', [CartController::class,'clear']);
    });

    Route::prefix('compare')->group(function () {
        Route::get('/', [CompareController::class, 'index']); // list items
        Route::post('/{productId}', [CompareController::class, 'store']); // add item
        Route::delete('/{productId}', [CompareController::class, 'destroy']); // remove item
    });

    //Protected Routes
    Route::middleware('auth:customer')->group(function () {
        Route::get('user', function (Request $request) {
            $customer = Auth::guard('customer')->user()->load('shomriddhiAccount', 'membershipAgent:id,customer_id,agent_code,status');
            $customer->setAttribute('membership_card', app(\App\Services\Membership\CardProfileService::class)->card($customer));
            $accounts = \App\Models\ShomriddhiAdvance\ShomriddhiAccount::where('customer_id', $customer->id)->where('status', 'Active')->get();
            $account = $accounts->count() === 1 ? $accounts->first() : null;
            $customer->setAttribute('savings', $account ? [
                'account_number' => $account->account_number,
                'balance' => \App\Services\Membership\CashoutService::money(\App\Services\Membership\CashoutService::minor($account->principal_balance)),
                'available_balance' => \App\Services\Membership\CashoutService::money(\App\Services\Membership\CashoutService::available($account)),
                'status' => $account->status,
            ] : null);
            return $customer;
        });
        Route::put('user', [FrontendController::class, 'update']);
        Route::post('logout', [FrontendController::class, 'logout']);
        Route::post('change-password', [FrontendController::class, 'changePassword']);
        Route::get('orders', [OrderController::class, 'index']);
        Route::get('checkout-pickup-points', [\App\Http\Controllers\Ecommerce\API\PackageCheckoutController::class, 'pickupPoints']);
        Route::post('package-checkout', [\App\Http\Controllers\Ecommerce\API\PackageCheckoutController::class, 'store'])->middleware('throttle:10,1');
        Route::post('order', [OrderController::class, 'store']);
        Route::get('order/{order_no}', [OrderController::class, 'show']);
        Route::get('order/{order_no}/receipt', [OrderController::class, 'downloadReceipt']);

        //Wishlist
        Route::get('wishlist', [WishlistController::class, 'index']);
        Route::post('wishlist/{productId}', [WishlistController::class, 'store']);
        Route::delete('wishlist/{productId}', [WishlistController::class, 'destroy']);

        Route::post('products/{product}/reviews', [ProductReviewController::class, 'store']);
    });
    Route::post('buy-now', [OrderController::class, 'buyNow']);
    Route::get('buy-now/{order_no}/{mobile}', [OrderController::class, 'buyNowShow']);

    Route::get('order/{order_no}/{mobile}/receipt', [OrderController::class, 'downloadReceipt'])->name('ecommerce_receipt.download');

    Route::get('products/{product}/reviews', [ProductReviewController::class, 'index']);
    Route::get('products/{product}/summary-reviews', [ProductReviewController::class, 'summaryReviews']);

    Route::get('/csrf-token', function () {
        return response()->json(['csrf_token' => csrf_token()]);
    });
});

