<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\ReportController as AccountReportController;
use App\Http\Controllers\Sales\ReportController as SalesReportController;
use App\Models\User;
use App\Services\Reports\BranchTopSheet;
use App\Services\Reports\SalesGrossProfit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class SalesGrossProfitTest extends TestCase
{
    public function test_sales_service_and_return_journals_reconcile_across_report_views(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('The isolated report fixture requires PDO SQLite.');
        }

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->seedReportFixture();

        $gross = app(SalesGrossProfit::class);
        $report = $gross->build(7, '2027-01-01', '2027-01-01');
        $products = $gross->byItem($report['entries']);
        $sheet = app(BranchTopSheet::class)->build(7, '2027-01-01', '2027-01-01');

        // 100 + 30 - 10 - 60 (invoice) + 25 (service only) + 20 - 5
        // (standalone service) - 20 + 12 (return) + 10 - 6 (replacement).
        $this->assertSame(9600, $report['profit']);
        $this->assertSame(9600, $products->sum('profit'));
        $this->assertEquals(96, $sheet['total']['profit']);
        $this->assertEquals(96, collect($sheet['rows'])->sum('profit'));
        $this->assertEquals(40, $sheet['total']['cost']['out']);
        $this->assertTrue($report['partial']);
        $this->assertNull($report['entries']->firstWhere('reference', 'UNPOSTED')['profit']);
        $this->assertNull($report['entries']->firstWhere('reference', 'UNPOSTED-SERVICE')['profit']);
        $this->assertNull($report['entries']->firstWhere('reference', 'UNPOSTED-RETURN')['profit']);
        $this->assertSame(2500, $report['entries']->firstWhere('reference', 'SERVICE-SALE')['profit']);
        $this->assertSame(2769, $products->firstWhere('key', 'service:1:Fitting')['profit']);
        $this->assertSame(-400, $products->firstWhere('key', 'return')['profit']);
        $this->assertSame(1500, $products->firstWhere('key', 'service')['profit']);
        $this->assertSame(0, $gross->build(7, '2026-12-31', '2026-12-31')['profit']);
        $this->assertSame(1000, $gross->build(7, '2027-01-02', '2027-01-02')['profit']);
        $wholePeriod = $gross->build(7, '2027-01-01', '2027-01-02');
        $wholePeriodItems = $gross->byItem($wholePeriod['entries']);
        $this->assertSame(10600, $wholePeriodItems->sum('profit'));
        $this->assertEquals(1, $wholePeriodItems->firstWhere('key', 'product:1')['quantity']);
        $this->assertSame(10000, $gross->build(8, '2027-01-01', '2027-01-01')['profit']);
        $this->assertSame(19600, $gross->build(null, '2027-01-01', '2027-01-01')['profit']);

        $user = \Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('activeConcernId')->andReturn(7);
        $user->shouldReceive('can')->andReturn(false);
        $this->actingAs($user);
        $request = Request::create('/', 'GET', [
            'search' => 1, 'start_date' => '01-01-2027', 'end_date' => '01-01-2027', 'report_branch_id' => 'all',
        ]);
        $this->app->instance('request', $request);

        $sales = app(SalesReportController::class);
        $this->assertSame(9600, $sales->invoiceProfitLossReport($request, $gross)->getData()['report']['profit']);
        $this->assertSame(9600, $sales->productProfitLossReport($request, $gross)->getData()['items']->sum('profit'));

        $statement = app(AccountReportController::class)->balanceSheet($request);
        $this->assertSame(9600, $statement->getData()['salesProfit']['profit']);
        $html = $statement->render();
        $this->assertMatchesRegularExpression('/Other income<\/th>\s*<td[^>]*>1,000\.00<\/td>/', $html);
        $this->assertMatchesRegularExpression('/Operating, financial and tax expenses<\/th>\s*<td[^>]*>-15\.00<\/td>/', $html);
        $this->assertMatchesRegularExpression('/Net profit for the selected period<\/th>\s*<td[^>]*>2,081\.00<\/td>/', $html);
    }

    private function seedReportFixture(): void
    {
        DB::getPdo()->exec(<<<'SQL'
            CREATE TABLE suppliers (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT);
            CREATE TABLE sale_orders (id INTEGER PRIMARY KEY, sister_concern_id INTEGER, customer_id INTEGER, order_no TEXT, date TEXT, status INTEGER, deleted_at TEXT);
            CREATE TABLE sale_order_items (id INTEGER PRIMARY KEY, sale_order_id INTEGER, product_id INTEGER, quantity REAL, selling_price REAL, unit_price REAL, deleted_at TEXT);
            CREATE TABLE sale_order_service_items (id INTEGER PRIMARY KEY, sale_order_id INTEGER, service_catalog_item_id INTEGER, service_name TEXT, quantity REAL, unit_sale_price REAL);
            CREATE TABLE services (id INTEGER PRIMARY KEY, sister_concern_id INTEGER, customer_id INTEGER, service_no TEXT, date TEXT, status INTEGER, service_charge REAL, deleted_at TEXT);
            CREATE TABLE sales_returns (id INTEGER PRIMARY KEY, sister_concern_id INTEGER, customer_id INTEGER, return_no TEXT, return_voucher_id INTEGER, replacement_voucher_id INTEGER, date TEXT, status INTEGER, total_return_amount REAL, return_deduction REAL, total_replacement_amount REAL, deleted_at TEXT);
            CREATE TABLE package_order_checkouts (id INTEGER PRIMARY KEY, sale_order_id INTEGER, lines TEXT);
            CREATE TABLE vouchers (id INTEGER PRIMARY KEY, sister_concern_id INTEGER, voucher_type INTEGER, sale_order_id INTEGER, service_id INTEGER, deleted_at TEXT);
            CREATE TABLE transactions (id INTEGER PRIMARY KEY, date TEXT, sister_concern_id INTEGER, voucher_id INTEGER, account_head_id INTEGER, transaction_type INTEGER, amount REAL, deleted_at TEXT);
            CREATE TABLE sister_concerns (id INTEGER PRIMARY KEY, code TEXT, name TEXT, deleted_at TEXT);
            CREATE TABLE account_groups (id INTEGER PRIMARY KEY, account_group_id INTEGER, reserved_id INTEGER, deleted_at TEXT);
            CREATE TABLE account_heads (id INTEGER PRIMARY KEY, reserved_id INTEGER, account_group_id INTEGER, sister_concern_id INTEGER, deleted_at TEXT);
            CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, selling_price REAL, deleted_at TEXT);
            CREATE TABLE product_price_histories (id INTEGER PRIMARY KEY, product_id INTEGER, effective_date TEXT, old_selling_price REAL, new_selling_price REAL);
            CREATE TABLE inventories (id INTEGER PRIMARY KEY, unit_price REAL, deleted_at TEXT);
            CREATE TABLE inventory_logs (id INTEGER PRIMARY KEY, date TEXT, sister_concern_id INTEGER, inventory_id INTEGER, product_id INTEGER, sale_order_id INTEGER, sales_return_id INTEGER, type INTEGER, quantity REAL, deleted_at TEXT);

            INSERT INTO suppliers VALUES (1,'Customer',NULL);
            INSERT INTO sale_orders VALUES
                (1,7,1,'MIXED','2026-12-31',3,NULL), (2,7,1,'SERVICE-SALE','2027-01-01',3,NULL),
                (3,7,1,'UNPOSTED','2027-01-01',3,NULL), (4,8,1,'OTHER-BRANCH','2027-01-01',3,NULL);
            INSERT INTO products VALUES (1,'Door',100,NULL), (2,'Knob',50,NULL);
            INSERT INTO sale_order_items VALUES (1,1,1,1,70,40,NULL), (2,1,2,1,30,20,NULL);
            INSERT INTO sale_order_service_items VALUES (1,1,1,'Fitting',1,30), (2,2,2,'Inspection',1,25);
            INSERT INTO services VALUES (1,7,1,'FIELD-SERVICE','2027-01-01',4,20,NULL), (2,7,1,'UNPOSTED-SERVICE','2027-01-01',4,10,NULL);
            INSERT INTO sales_returns VALUES
                (1,7,1,'RETURN',4,5,'2027-01-01',2,20,0,10,NULL),
                (2,7,1,'UNPOSTED-RETURN',NULL,NULL,'2027-01-01',2,10,0,0,NULL);
            INSERT INTO sister_concerns VALUES (7,'BR7','Branch 7',NULL);
            INSERT INTO account_groups VALUES (22,NULL,22,NULL),(23,NULL,23,NULL),(24,NULL,24,NULL),(25,NULL,25,NULL);
            INSERT INTO account_heads VALUES
                (1,9,22,NULL,NULL),(2,21,22,NULL,NULL),(3,10,22,NULL,NULL),(4,11,24,NULL,NULL),
                (5,12,NULL,NULL,NULL),(6,18,22,NULL,NULL),(7,31,23,NULL,NULL),(8,34,25,NULL,NULL);
            INSERT INTO vouchers VALUES
                (1,7,1,1,NULL,NULL), (2,7,1,2,NULL,NULL), (3,7,1,NULL,1,NULL),
                (4,7,1,NULL,NULL,NULL), (5,7,1,NULL,NULL,NULL), (6,8,1,4,NULL,NULL),
                (7,7,3,1,NULL,NULL), (8,7,1,NULL,NULL,NULL), (9,7,1,1,NULL,'2027-01-01'),
                (10,7,1,1,NULL,NULL);
            INSERT INTO transactions VALUES
                (1,'2027-01-01',7,1,1,2,100,NULL), (2,'2027-01-01',7,1,2,2,30,NULL),
                (3,'2027-01-01',7,1,3,1,10,NULL), (4,'2027-01-01',7,1,4,1,60,NULL),
                (5,'2027-01-01',7,1,5,2,15,NULL), (6,'2027-01-01',7,2,2,2,25,NULL),
                (7,'2027-01-01',7,3,2,2,20,NULL), (8,'2027-01-01',7,3,4,1,5,NULL),
                (9,'2027-01-01',7,4,6,1,20,NULL), (10,'2027-01-01',7,4,4,2,12,NULL),
                (11,'2027-01-01',7,5,1,2,10,NULL), (12,'2027-01-01',7,5,4,1,6,NULL),
                (13,'2027-01-01',8,6,1,2,100,NULL), (14,'2027-01-01',7,7,1,2,1000,NULL),
                (15,'2027-01-01',7,8,4,1,1000,NULL), (16,'2027-01-01',7,9,1,2,1000,NULL),
                (17,'2027-01-02',7,10,1,2,10,NULL), (18,'2027-01-01',7,1,7,2,1000,NULL),
                (19,'2027-01-01',7,1,1,2,1000,'2027-01-01'), (20,'2027-01-01',7,8,8,1,15,NULL);
            INSERT INTO inventories VALUES (1,20,NULL);
            INSERT INTO inventory_logs VALUES
                (1,'2026-12-31',7,1,1,NULL,NULL,12,5,NULL),
                (2,'2027-01-01',7,1,1,1,NULL,2,1,NULL), (3,'2027-01-01',7,1,1,1,NULL,2,1,NULL),
                (4,'2027-01-01',7,1,1,1,1,7,1,NULL);
            SQL);
    }
}
