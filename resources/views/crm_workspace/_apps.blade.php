<!-- CRM Module -->
@if(auth()->user()->can('crm'))
<a href="{{ route('crm.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%);">
        <i class="ph ph-funnel"></i>
    </div>
    <div class="odoo-label">CRM</div>
</a>
@endif

<!-- Monitoring Module -->
@if(auth()->user()->can('live_location') || auth()->user()->can('location_history'))
<a href="{{ route('tracking.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
        <i class="ph ph-map-pin-line"></i>
    </div>
    <div class="odoo-label">Monitoring</div>
</a>
@endif

<!-- SR Management Module -->
@if(auth()->user()->can('sr_management'))
<a href="{{ route('sr_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
        <i class="ph ph-users-three"></i>
    </div>
    <div class="odoo-label">SR Mgmt</div>
</a>
@endif

<!-- Route Plan Module -->
@if(auth()->user()->can('route_plan_management'))
<a href="{{ route('route_plan.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <i class="ph ph-navigation-arrow"></i>
    </div>
    <div class="odoo-label">Route Plan</div>
</a>
@endif

<!-- Incentive Management Module -->
@if(auth()->user()->can('incentive_management'))
<a href="{{ route('incentive-settings.index') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);">
        <i class="ph ph-percent"></i>
    </div>
    <div class="odoo-label">Incentive Mgmt</div>
</a>
@endif
