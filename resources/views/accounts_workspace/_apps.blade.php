<!-- Accounts Module -->
@if(auth()->user()->can('accounts'))
<a href="{{ route('accounts.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
        <i class="ph ph-calculator"></i>
    </div>
    <div class="odoo-label">Accounts</div>
</a>
@endif

<!-- Fixed Asset Module -->
@if(auth()->user()->can('fixed_asset'))
<a href="{{ route('fixed-assets.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
        <i class="ph ph-armchair"></i>
    </div>
    <div class="odoo-label">Fixed Asset</div>
</a>
@endif
