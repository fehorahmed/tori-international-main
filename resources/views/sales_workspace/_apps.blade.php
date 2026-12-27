<!-- Sales Module -->
@if(auth()->user()->can('sales'))
<a href="{{ route('sales.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
        <i class="ph ph-shopping-bag"></i>
    </div>
    <div class="odoo-label">Sales</div>
</a>

<!-- Customer Ledger Module -->
<a href="{{ route('report.customer_ledger') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <i class="ph ph-receipt"></i>
    </div>
    <div class="odoo-label">Customer Ledger</div>
</a>
@endif

<!-- Ecommerce Module -->
@if(auth()->user()->can('ecommerce'))
<a href="{{ route('ecom_dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);">
        <i class="ph ph-desktop"></i>
    </div>
    <div class="odoo-label">Ecommerce</div>
</a>
@endif
