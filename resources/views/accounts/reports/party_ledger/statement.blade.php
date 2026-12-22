<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @include('layouts.partial.__styles')
    @include('accounts.reports.party_ledger.statement_styles')
</head>
<body style="background: #eef1f5">
    <div class="party-ledger-statement">
        <div class="extra-remove mb-3">
            <a class="btn btn-secondary btn-sm" href="{{ route($route, $filters) }}">Change Filters</a>
        </div>
        @include('accounts.reports.party_ledger.statement_content')
    </div>
    @include('layouts.partial.__scripts')
    @include('layouts.partial.__export_scripts')
</body>
</html>
