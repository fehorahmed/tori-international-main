<!-- Shomriddhi Advance Module -->
@if(auth()->user()->can('shomriddhi_advance'))
<a href="{{ route('shomriddhi-advance.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
        <i class="ph ph-wallet"></i>
    </div>
    <div class="odoo-label">Shomriddhi Adv.</div>
</a>
@endif

<!-- Shomriddhi FDR Module -->
@if(auth()->user()->can('shomriddhi_fdr'))
<a href="{{ route('shomriddhi-fdr.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f87171 0%, #dc2626 100%);">
        <i class="ph ph-file-text"></i>
    </div>
    <div class="odoo-label">Shomriddhi FDR</div>
</a>
@endif

<!-- Shomriddhi DPS Module -->
@if(auth()->user()->can('shomriddhi_dps'))
<a href="{{ route('shomriddhi-dps.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
        <i class="ph ph-piggy-bank"></i>
    </div>
    <div class="odoo-label">Shomriddhi DPS</div>
</a>
@endif

<!-- Shomriddhi Loan Module -->
@if(auth()->user()->can('shomriddhi_loan'))
<a href="{{ route('shomriddhi-loan.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
        <i class="ph ph-hand-coins"></i>
    </div>
    <div class="odoo-label">Shomriddhi Loan</div>
</a>
@endif

<!-- Card Management Module -->
@if(auth()->user()->can('card_management'))
<a href="{{ route('card-management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #4f46e5, #312e81);">
        <i class="ph ph-identification-card"></i>
    </div>
    <div class="odoo-label">Card Mgmt</div>
</a>
@endif
