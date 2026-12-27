<!-- HRM Module -->
@if(auth()->user()->can('hrm'))
<a href="{{ route('hrm.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
        <i class="ph ph-users-three"></i>
    </div>
    <div class="odoo-label">HRM</div>
</a>
@endif

<!-- Payroll Module -->
@if(auth()->user()->can('payroll'))
<a href="{{ route('payroll.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);">
        <i class="ph ph-wallet"></i>
    </div>
    <div class="odoo-label">Payroll</div>
</a>
@endif

<!-- Contractors Module -->
@if(auth()->user()->can('contractor_management'))
<a href="{{ route('contractor_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #fb923c 0%, #ea580c 100%);">
        <i class="ph ph-hard-hat"></i>
    </div>
    <div class="odoo-label">Contractors</div>
</a>
@endif
