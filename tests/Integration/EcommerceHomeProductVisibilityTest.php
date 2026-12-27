<?php

namespace Tests\Integration;

use App\Models\Settings\Product;
use App\Models\Settings\Unit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class EcommerceHomeProductVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_sections_and_new_arrival_pagination_exclude_hidden_products(): void
    {
        $totalBefore = Product::where('status', 1)->where('is_show', 1)->where('is_new_arrival', 1)->count();
        $attributes = [
            'unit_id' => Unit::query()->value('id'),
            'status' => 1,
            'is_featured' => 1,
            'is_trending' => 1,
            'is_best_selling' => 1,
            'is_new_arrival' => 1,
            'sort' => -1000000,
        ];

        $hidden = Product::create($attributes + [
            'name' => 'Hidden homepage product', 'slug' => 'home-hidden-'.Str::random(12), 'is_show' => 0,
        ]);
        $visible = Product::create($attributes + [
            'name' => 'Visible homepage product', 'slug' => 'home-visible-'.Str::random(12), 'is_show' => 1,
        ]);

        $home = $this->getJson('/api/get-home-data')->assertOk();
        foreach (['featured_products', 'trending_products', 'new_products'] as $section) {
            $ids = array_column($home->json($section), 'id');
            $this->assertContains($visible->id, $ids);
            $this->assertNotContains($hidden->id, $ids);
        }

        $bestSellingIds = array_column(
            $this->getJson('/api/get-top-niche-products')->assertOk()->json('top_sale_products'),
            'id',
        );
        $this->assertContains($visible->id, $bestSellingIds);
        $this->assertNotContains($hidden->id, $bestSellingIds);

        $this->getJson('/api/get-new-products?limit=1')
            ->assertOk()
            ->assertJsonPath('products.0.id', $visible->id)
            ->assertJsonPath('total', $totalBefore + 1);
    }
}
