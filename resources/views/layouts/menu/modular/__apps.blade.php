<!-- Hot Reload / Refresh -->
<a href="javascript:void(0)" onclick="this.querySelector('i').classList.add('fa-spin'); location.reload(true);" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #64748b 0%, #334155 100%);">
        <i class="ph ph-arrows-clockwise"></i>
    </div>
    <div class="odoo-label">Refresh</div>
</a>

<!-- Performance Dashboard -->
@if(auth()->user()->role == 'Admin')
<a href="{{ route('performance.sr') }}" class="odoo-app" data-search-aliases="Performance Dashboard">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <i class="ph ph-chart-pie-slice"></i>
    </div>
    <div class="odoo-label">Dashboard</div>
</a>
@endif

<!-- 5. Settings -->
@can('settings')
<a href="{{ route('settings.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
        <i class="ph ph-gear"></i>
    </div>
    <div class="odoo-label">Settings</div>
</a>
@endcan

<!-- Office Workspace -->
@if(auth()->user()->can('office_management') || auth()->user()->can('user_management') || auth()->user()->can('manager_management') || auth()->user()->can('trainee_management') || auth()->user()->can('manage_company_loan') || auth()->user()->can('company_loan_report_statement'))
<a href="{{ route('office_workspace.dashboard') }}" class="odoo-app" data-search-aliases="Office Workspace">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
        <i class="ph ph-buildings"></i>
    </div>
    <div class="odoo-label">Office Ws</div>
</a>
@endif

<!-- Employee Profile Module -->
@if(auth()->user()->employee_id)
<a href="{{ route('employee_profile.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #14b8a6 0%, #0f766e 100%);">
        <i class="ph ph-identification-badge"></i>
    </div>
    <div class="odoo-label">My Profile</div>
</a>
@endif


<!-- Branches -->
@if(auth()->user()->can('branch_management'))
<a href="{{ route('branch_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper bg-branches">
        <i class="ph ph-storefront"></i>
    </div>
    <div class="odoo-label">Branches</div>
</a>
@endif

<!-- 2. CRM -->
@if(auth()->user()->can('crm'))
<a href="{{ route('crm_workspace.dashboard') }}" class="odoo-app" data-search-aliases="SR Workspace|CRM Workspace">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
        <i class="ph ph-users-three"></i>
    </div>
    <div class="odoo-label">SR Ws</div>
</a>
@endif

<!-- 3. HR & Payroll Workspace -->
@if(auth()->user()->can('hrm') || auth()->user()->can('payroll') || auth()->user()->can('contractor_management'))
<a href="{{ route('hr_workspace.dashboard') }}" class="odoo-app" data-search-aliases="HR Payroll Workspace">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
        <i class="ph ph-users"></i>
    </div>
    <div class="odoo-label">HR & Payroll</div>
</a>
@endif

<!-- 6. Purchase Workspace -->
@if(auth()->user()->can('purchase') || auth()->user()->can('purchase_management') || auth()->user()->can('inventory'))
<a href="{{ route('purchase_workspace.dashboard') }}" class="odoo-app" data-search-aliases="Purchase Workspace">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
        <i class="ph ph-shopping-cart"></i>
    </div>
    <div class="odoo-label">Purchase</div>
</a>
@endif
<!-- 7. Sales Workspace -->
@if(auth()->user()->can('sales') || auth()->user()->can('ecommerce'))
<a href="{{ route('sales_workspace.dashboard') }}" class="odoo-app" data-search-aliases="Sales Workspace">
    <div class="odoo-icon-wrapper bg-sales">
        <i class="ph ph-shopping-bag"></i>
    </div>
    <div class="odoo-label">Sales</div>
</a>
@endif

<!-- 7.5 Returns Management -->
@if(auth()->user()->can('returns_management'))
<a href="{{ route('returns-management.dashboard') }}" class="odoo-app" data-search-aliases="Returns Management">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f43f5e 0%, #9f1239 100%);">
        <i class="ph ph-arrow-u-up-left"></i>
    </div>
    <div class="odoo-label">Returns Mgmt</div>
</a>
@endif

<!-- Shomriddhi Modules Gateway -->
@if(auth()->user()->can('shomriddhi_advance') || auth()->user()->can('shomriddhi_fdr') || auth()->user()->can('shomriddhi_dps') || auth()->user()->can('shomriddhi_loan'))
<a href="{{ route('shomriddhi.gateway') }}" class="odoo-app" data-search-aliases="Shomriddhi Workspace">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #84cc16 0%, #4d7c0f 100%);">
        <i class="ph ph-piggy-bank"></i>
    </div>
    <div class="odoo-label">Shomriddhi</div>
</a>
@endif

<!-- Accounts Workspace -->
@if(auth()->user()->can('accounts') || auth()->user()->can('fixed_asset'))
<a href="{{ route('accounts_workspace.dashboard') }}" class="odoo-app" data-search-aliases="Accounts Workspace">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
        <i class="ph ph-calculator"></i>
    </div>
    <div class="odoo-label">Accounts Ws</div>
</a>
@endif

{{-- 
<!-- 12. Microfinance --> 
@if(auth()->user()->can('microfinance'))
<a href="{{ route('microfinance.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper bg-microfinance">
        <i class="ph ph-hand-coins"></i>
    </div>
    <div class="odoo-label">Microfinance</div>
</a>
@endif 
--}}
