<style>
    .tabular-report-company {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        text-align: right;
        border-bottom: 1.5px solid #111;
        padding-bottom: 10px;
    }
    .tabular-report-company img { object-fit: contain; object-position: left center; }
    .tabular-report-company strong { font-size: 1.25rem; }
    .tabular-report-heading { text-align: center; margin-bottom: 12px; }
    .tabular-report-heading h2 { font-size: 1.35rem; margin: 10px 0 4px; text-decoration: underline; }
    .tabular-report-heading p { margin: 0; }
    .tabular-report table { color: #111; background: #fff; }
    .tabular-report table th, .tabular-report table td { border: 1px solid #111 !important; }
    .tabular-pdf-stage { position: fixed; left: -15000px; top: 0; width: 1280px; background: #fff; }
    .tabular-pdf-stage .table-responsive { overflow: visible; }
    .tabular-pdf-stage table { table-layout: auto; width: 100%; margin-bottom: 0; font-size: 13px; }
    .tabular-pdf-stage th, .tabular-pdf-stage td { overflow-wrap: anywhere; }
    .tabular-pdf-stage td[rowspan] { vertical-align: top; }
</style>
