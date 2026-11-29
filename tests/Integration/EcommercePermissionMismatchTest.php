<?php
namespace Tests\Integration;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class EcommercePermissionMismatchTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    protected function setUp(): void {
        parent::setUp();
        $this->user = User::firstOrFail();
        $this->user->syncRoles([]);
        $this->user->syncPermissions([]);
        $this->user->role = 'Branch_Manager';
        $this->user->status = 1;
        $this->user->email_verified_at = now();
        $this->actingAs($this->user);
        session(['active_sister_concern_id'=>SisterConcern::firstOrFail()->id]);
    }
    public function test_blog_and_gallery_list_actions_follow_existing_permissions(): void {
        foreach (['blog'=>\App\Models\Ecommerce\Blog::class,'gallery'=>\App\Models\Ecommerce\Gallery::class] as $kind=>$model) {
            $row=$model::create(['title'=>'Permission audit','status'=>1]);
            $this->user->syncPermissions(['ecommerce_'.$kind]);
            $response=$this->getJson(route('ecom_'.$kind.'.datatable',['draw'=>1,'length'=>100000]))->assertOk();
            $data=collect($response->json('data'))->firstWhere('id',$row->id);
            $this->assertNotNull($data);
            $this->assertSame('', $data['action']);
            $this->get(route('ecom_'.$kind))->assertOk()->assertDontSee(route('ecom_'.$kind.'.add'),false);
            $this->getJson(route('ecom_'.$kind.'.add'))->assertForbidden();
            $this->user->givePermissionTo('ecommerce_'.$kind.'_edit');
            $response=$this->getJson(route('ecom_'.$kind.'.datatable',['draw'=>1,'length'=>100000]))->assertOk();
            $data=collect($response->json('data'))->firstWhere('id',$row->id);
            $this->assertStringContainsString(route('ecom_'.$kind.'.edit',[$kind=>$row->id]),$data['action']);
            $this->user->givePermissionTo('ecommerce_'.$kind.'_create');
            $this->get(route('ecom_'.$kind))->assertOk()->assertSee(route('ecom_'.$kind.'.add'),false);
        }
    }
    public function test_order_status_uses_existing_edit_permission(): void {
        $this->user->syncPermissions(['ecommerce_order']);
        $this->postJson(route('ecom_order.status_change'),[])->assertForbidden();
        $this->user->givePermissionTo('ecommerce_order_edit');
        $this->postJson(route('ecom_order.status_change'),[])->assertUnprocessable()->assertJsonValidationErrors(['status_order','status']);
        $this->postJson(route('ecom_order.status_change'),['status_order'=>999999999,'status'=>99])->assertUnprocessable();
        $this->postJson(route('order_receipt_delete'),[])->assertForbidden();
    }
    public function test_contact_add_uses_the_same_edit_permission_as_its_route(): void {
        $url=url('/admin/ecommerce/contact/add');
        $this->postJson($url,[])->assertForbidden();
        $this->user->givePermissionTo('ecommerce_contact_edit');
        $this->postJson($url,[])->assertUnprocessable()->assertJsonValidationErrors(['type','image']);
    }
}
