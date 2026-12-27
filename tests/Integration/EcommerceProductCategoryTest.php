<?php

namespace Tests\Integration;

use App\Models\BranchManagement\SisterConcern;
use App\Models\Settings\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class EcommerceProductCategoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ecommerce_creates_and_edits_the_shared_category_and_controls_public_visibility(): void
    {
        $this->signIn(['settings', 'ecommerce', 'ecommerce_product', 'product_category', 'product_category_create', 'product_category_edit']);
        $slug = 'category-test-'.Str::lower(Str::random(12));
        $categoryData = ['name' => $slug, 'slug' => $slug];

        $this->get(route('ecom_product_categories.index'))
            ->assertOk()->assertSeeInOrder(['<p>Products</p>', '<p>Product Category</p>'], false)
            ->assertSee('id="ecommerce-visibility-filter"', false);
        $this->get(route('ecom_product_categories.create'))
            ->assertOk()->assertSee(route('ecom_product_categories.store'))->assertSee('Show in Ecommerce');
        $this->get(route('product-categories.index'))->assertOk()->assertDontSee('Show in Ecommerce');
        $this->post(route('ecom_product_categories.store'), $categoryData + ['show_in_ecommerce' => '0'])
            ->assertRedirect(route('ecom_product_categories.index'));

        $category = Category::where('slug', $slug)->sole();
        $this->assertFalse($category->show_in_ecommerce);
        $this->assertTrue((bool) $category->status);
        $this->get(route('ecom_product_categories.edit', $category))
            ->assertOk()->assertSee(route('ecom_product_categories.update', $category));
        $rows = $this->getJson(route('ecom_product_categories.datatable', ['length' => -1]))
            ->assertOk()->json('data');
        $row = collect($rows)->firstWhere('id', $category->id);
        $this->assertFalse($row['show_in_ecommerce']);
        $this->assertStringContainsString(route('ecom_product_categories.edit', $category), $row['action']);

        $this->getJson(route('ecom_product_categories.datatable', ['length' => -1, 'show_in_ecommerce' => '0']))
            ->assertOk()->assertJsonFragment(['slug' => $slug]);
        $this->getJson(route('ecom_product_categories.datatable', ['length' => -1, 'show_in_ecommerce' => '1']))
            ->assertOk()->assertJsonMissing(['slug' => $slug]);
        $this->getJson('/api/get-categories')->assertOk()->assertJsonMissing(['slug' => $slug]);

        $this->put(route('ecom_product_categories.update', $category), $categoryData + ['show_in_ecommerce' => '1'])
            ->assertRedirect(route('ecom_product_categories.index'));

        $this->assertTrue($category->fresh()->show_in_ecommerce);
        $this->getJson(route('ecom_product_categories.datatable', ['length' => -1, 'show_in_ecommerce' => '1']))
            ->assertOk()->assertJsonFragment(['slug' => $slug]);
        $this->getJson(route('ecom_product_categories.datatable', ['length' => -1, 'show_in_ecommerce' => '0']))
            ->assertOk()->assertJsonMissing(['slug' => $slug]);
        $this->getJson('/api/get-categories')->assertOk()->assertJsonFragment(['slug' => $slug]);

        $this->put(route('product-categories.update', $category), $categoryData + ['show_in_ecommerce' => '0'])
            ->assertRedirect(route('product-categories.index'));
        $this->assertTrue($category->fresh()->show_in_ecommerce);

        $category->update(['status' => false]);
        $this->getJson('/api/get-categories')->assertOk()->assertJsonMissing(['slug' => $slug]);
    }

    public function test_create_and_edit_require_existing_category_permissions(): void
    {
        $this->signIn(['ecommerce', 'product_category']);

        $this->get(route('ecom_product_categories.index'))->assertOk()
            ->assertDontSee(route('ecom_product_categories.create'));
        $this->get(route('ecom_product_categories.create'))->assertForbidden();
        $this->post(route('ecom_product_categories.store'), [])->assertForbidden();
    }

    private function signIn(array $permissions): void
    {
        $id = User::query()->value('id');
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill([
            'id' => $id,
            'role' => 'Admin',
            'status' => 1,
            'sister_concern_id' => SisterConcern::query()->where('status', 1)->value('id'),
        ]);
        $user->shouldReceive('hasPermissionTo')
            ->andReturnUsing(fn ($permission) => in_array($permission, $permissions, true));

        $this->actingAs($user);
    }
}
