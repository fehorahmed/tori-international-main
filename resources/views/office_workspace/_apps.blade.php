<!-- Office Utility Module -->
@if(auth()->user()->can('office_management'))
<a href="{{ route('office_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
        <i class="ph ph-buildings"></i>
    </div>
    <div class="odoo-label">Office Utility</div>
</a>
@endif

<!-- Users Mgmt Module -->
@if(auth()->user()->can('user_management'))
<a href="{{ route('user_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
        <i class="ph ph-shield-check"></i>
    </div>
    <div class="odoo-label">Users Mgmt</div>
</a>
@endif

<!-- Managers Module -->
@can('manager_management')
<a href="{{ route('manager_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <i class="ph ph-user-circle-gear"></i>
    </div>
    <div class="odoo-label">Managers</div>
</a>
@endcan

<!-- Trainee Management Module -->
@if(auth()->user()->can('trainee_management'))
<a href="{{ route('trainee_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
        <i class="ph ph-graduation-cap"></i>
    </div>
    <div class="odoo-label">Trainee Mgmt</div>
</a>
@endif

<!-- Company Loan Module -->
@if(auth()->user()->can('manage_company_loan') || auth()->user()->can('company_loan_report_statement'))
<a href="{{ route('company_loan.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
        <i class="ph ph-handshake"></i>
    </div>
    <div class="odoo-label">Company Loan</div>
</a>
@endif

<!-- SMS Mgmt Module -->
@if(auth()->user()->hasPermissionTo('sms_dashboard') || auth()->user()->hasPermissionTo('sms_gateways') || auth()->user()->hasPermissionTo('sms_templates'))
<a href="{{ route('sms_management.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #f43f5e 0%, #9f1239 100%);">
        <i class="ph ph-chat-text"></i>
    </div>
    <div class="odoo-label">SMS Mgmt</div>
</a>
@endif

<!-- Forms Hub Module -->
@if(auth()->user()->can('forms_hub'))
<a href="{{ route('forms_hub.dashboard') }}" class="odoo-app">
    <div class="odoo-icon-wrapper" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
        <i class="ph ph-file-pdf"></i>
    </div>
    <div class="odoo-label">Forms Hub</div>
</a>
@endif
