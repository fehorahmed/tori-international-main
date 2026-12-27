<?php

namespace Tests\Integration;

use App\Models\BranchManagement\SisterConcern;
use App\Models\Settings\Brand;
use App\Models\Settings\Category;
use App\Models\Settings\Product;
use App\Models\Settings\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class EcommerceProductFiltersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_product_filters_can_be_combined_without_resetting_the_offer_scope(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill([
            'id' => User::query()->value('id'),
            'role' => 'Admin',
            'status' => 1,
            'sister_concern_id' => SisterConcern::query()->where('status', 1)->value('id'),
        ]);
        $user->shouldReceive('hasPermissionTo')
            ->andReturnUsing(fn ($permission) => $permission === 'ecommerce_product');
        $this->actingAs($user);

        $prefix = 'Product filter '.Str::random(12);
        $category = Category::query()->firstOrFail();
        $brand = Brand::query()->firstOrFail();
        $attributes = [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'unit_id' => Unit::query()->value('id'),
            'image' => 'img/no-image.webp',
        ];

        $labels = ['is_featured', 'is_trending', 'is_best_selling', 'is_new_arrival'];
        $hiddenOffer = Product::create($attributes + array_fill_keys($labels, 1) + [
            'name' => "$prefix hidden offer", 'status' => 0, 'is_show' => 0, 'discount' => 5,
        ]);
        $visibleProduct = Product::create($attributes + array_fill_keys($labels, 0) + [
            'name' => "$prefix visible product", 'status' => 1, 'is_show' => 1, 'discount' => 0,
        ]);

        $this->get(route('ecom_product'))->assertOk()
            ->assertSeeInOrder(['Filter Products', 'Featured', 'Trending', 'Best Selling', 'New Arrival']);

        $params = [
            'search' => ['value' => $prefix],
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ];
        $this->getJson(route('ecom_product.datatable', $params + ['status' => '0', 'is_show' => '0']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $hiddenOffer->id);
        $this->getJson(route('ecom_product.datatable', $params + ['status' => '1', 'is_show' => '1']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visibleProduct->id);
        $this->getJson(route('ecom_product.datatable', $params + ['offer' => 1, 'is_show' => '1']))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('ecom_product.datatable', $params + ['offer' => 1]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $hiddenOffer->id);

        foreach ($labels as $label) {
            $this->getJson(route('ecom_product.datatable', $params + [$label => '1']))
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $hiddenOffer->id);
            $this->getJson(route('ecom_product.datatable', $params + [$label => '0']))
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visibleProduct->id);
        }

        $this->getJson(route('ecom_product.datatable', $params + ['offer' => 1, 'is_featured' => '1', 'is_trending' => '0']))
            ->assertOk()->assertJsonCount(0, 'data');
    }
}
