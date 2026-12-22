<style>
    .party-ledger-statement {
        max-width: 1150px;
        margin: 20px auto;
        background: #fff;
        color: #212529;
        padding: 28px;
    }

    .party-ledger-contents .statement-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px 30px;
        margin: 22px 0;
    }

    .party-ledger-contents .ledger {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .party-ledger-contents .ledger th,
    .party-ledger-contents .ledger td {
        padding: 10px 8px;
        border-bottom: 1px solid #d9dfe6;
        vertical-align: top;
    }

    .party-ledger-contents .ledger th {
        border-top: 2px solid #333;
        border-bottom: 2px solid #333;
    }

    .party-ledger-contents .money {
        text-align: right;
        white-space: nowrap;
    }

    .party-ledger-contents .ledger tfoot {
        font-weight: bold;
        border-top: 2px solid #333;
    }

    .party-ledger-contents .narration {
        min-width: 180px;
        white-space: pre-line;
    }

    @media (max-width: 600px) {
        .party-ledger-statement { padding: 14px; margin: 0; }
        .party-ledger-contents .statement-info { grid-template-columns: 1fr; }
    }

    @page { size: A4 landscape; margin: 12mm; }

    @media print {
        .party-ledger-statement { max-width: none; margin: 0; padding: 0; }
        .party-ledger-contents { background: #fff; color: #212529; }
        .party-ledger-contents .table-responsive { overflow: visible; }
        .party-ledger-contents thead { display: table-header-group; }
        .party-ledger-contents tr { break-inside: avoid; }
    }
</style>
