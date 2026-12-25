<div class="tabular-report-heading">
    <div class="tabular-report-company">
        <img src="{{ asset('img/logo.png') }}" alt="" width="115" height="62">
        <div>
            <strong>{{ config('app.name') }}</strong>
            @foreach(['address', 'contact', 'email'] as $field)
                @if(config('app.'.$field))<div>{{ config('app.'.$field) }}</div>@endif
            @endforeach
        </div>
    </div>
    <h2>{{ $title }}</h2>
    <p><strong>Branch:</strong> {{ \App\Support\ReportBranch::label() }}</p>
    <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($from)->format('d-m-Y') }} to {{ \Carbon\Carbon::parse($to)->format('d-m-Y') }} · BDT</p>
</div>
