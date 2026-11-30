<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class SupplierPermissionsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions(['purchase']);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::where('is_head_office',1)->firstOrFail()->id]);
    }
    public function test_purchase_module_does_not_grant_supplier_access(): void {
        foreach (['supplier.index','supplier.datatable','supplier.create','supplier.report','supplier.ledger'] as $n) $this->getJson(route($n))->assertForbidden();
        $this->postJson(route('supplier.store'),[])->assertForbidden();
    }
    public function test_supplier_list_does_not_grant_create(): void {
        $this->user->givePermissionTo('supplier');
        $this->get(route('supplier.index'))->assertOk()->assertDontSee('Create Supplier');
        $this->postJson(route('supplier.store'),[])->assertForbidden();
        $this->getJson(route('supplier.datatable',['draw'=>1,'length'=>1]))->assertOk();
    }
    public function test_role_create_permission_reaches_validation_without_writes(): void {
        $role=\App\Models\UserManagement\Role::create(['name'=>'Audit_supplier_'.uniqid(),'guard_name'=>'web']);$role->givePermissionTo(['supplier','supplier_create']);$this->user->assignRole($role);
        $this->postJson(route('supplier.store'),[])->assertUnprocessable();
        $this->get(route('supplier.index'))->assertOk()->assertSee('Create Supplier');
    }
    public function test_action_routes_have_specific_permissions(): void {
        foreach (['store'=>'create','update'=>'edit','destroy'=>'delete'] as $n=>$suffix) $this->assertContains('permission:supplier_'.$suffix,\Illuminate\Support\Facades\Route::getRoutes()->getByName('supplier.'.$n)->gatherMiddleware());
    }
}
