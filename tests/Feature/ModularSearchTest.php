<?php

namespace Tests\Feature;

use App\Enumeration\VoucherType;
use App\Models\User;
use App\Support\ModularNavigation;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ModularSearchTest extends TestCase
{
    public function test_every_visible_modular_menu_destination_is_in_search(): void
    {
        $this->signIn(null);

        $results = $this->getJson(route('global.search'))->assertOk()->json();
        $indexed = array_column($results, 'url');

        $views = array_column(ModularNavigation::MODULES, 0);
        if (! Route::has('microfinance.dashboard')) {
            $views = array_diff($views, ['layouts.menu.modular.__microfinance']);
        }

        array_push($views, 'layouts.menu.modular.__apps', 'office_workspace._apps',
            'crm_workspace._apps', 'hr_workspace._apps', 'purchase_workspace._apps',
            'sales_workspace._apps', 'shomriddhi_workspace._apps', 'accounts_workspace._apps');

        foreach ($views as $view) {
            $document = new DOMDocument();
            $document->loadHTML('<!doctype html><meta charset="UTF-8">'.view($view, ['currentRoute' => Route::currentRouteName() ?? ''])->render(), LIBXML_NOERROR | LIBXML_NOWARNING);

            foreach ((new DOMXPath($document))->query('//a[@href]') as $anchor) {
                $url = $anchor->getAttribute('href');
                if (str_starts_with($url, url('/').'/')) {
                    $this->assertContains($url, $indexed, "Missing menu link from $view");
                }
            }
        }

        $this->assertCount(count(array_unique($indexed)), $indexed);
    }

    public function test_search_matches_real_labels_and_preserves_voucher_parameters(): void
    {
        $this->signIn(['dashboard', 'accounts', 'accounts_reports', 'receipt_voucher', 'receipt_voucher_create', 'returns_management']);

        $receipt = ['voucher_type' => VoucherType::$COLLECTION_VOUCHER];

        $this->getJson(route('global.search', ['q' => 'Receipt Voucher']))
            ->assertOk()
            ->assertJsonPath('0.url', route('voucher.index', $receipt))
            ->assertJsonFragment(['url' => route('voucher.create', $receipt)])
            ->assertJsonMissing(['url' => route('voucher.index', ['voucher_type' => VoucherType::$PAYMENT_VOUCHER])]);

        $this->getJson(route('global.search', ['q' => 'Receipt Vouchers']))
            ->assertOk()
            ->assertJsonPath('0.url', route('voucher.index', $receipt));

        $this->getJson(route('global.search', ['q' => 'Branch Top Sheet']))
            ->assertOk()
            ->assertJsonPath('0.url', route('report.branch_top_sheet'));

        $this->getJson(route('global.search', ['q' => 'Returns Management']))
            ->assertOk()
            ->assertJsonFragment(['url' => route('returns-management.dashboard')]);
    }

    public function test_permissions_apply_to_menu_aliases_records_and_search_endpoint(): void
    {
        $this->signIn(['dashboard', 'accounts']);

        $this->getJson(route('global.search', ['q' => 'Accounts Workspace']))
            ->assertOk()
            ->assertJsonPath('0.url', route('accounts_workspace.dashboard'));

        $this->getJson(route('global.search', ['q' => 'Receive Payment']))
            ->assertOk()
            ->assertJsonMissing(['url' => route('inter_company_settlements.receive_list')]);

        $this->withSession(['active_sister_concern_id' => 1])
            ->getJson(route('global.search', ['q' => 'MRV-0099']))
            ->assertOk()
            ->assertExactJson([]);

        $this->signIn([]);
        $this->getJson(route('global.search'))->assertForbidden();
    }

    private function signIn(?array $permissions): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['id' => 1, 'role' => 'Admin', 'status' => 1, 'employee_id' => 1]);
        $user->shouldReceive('hasPermissionTo')
            ->andReturnUsing(fn ($permission) => $permissions === null || in_array($permission, $permissions, true));

        $this->actingAs($user);
    }
}
