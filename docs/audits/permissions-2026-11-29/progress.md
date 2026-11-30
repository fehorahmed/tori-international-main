# Permission remediation status — 30 November 2026

## Completed in this batch

- Sales/POS, preorder delivery, corporate/dealer sales and service request action guards.
- Missing operation permissions added through additive migrations, with initial grants only to the existing Admin role.
- Incentive read/payment access separated; legacy microfinance collection and day closing action guards corrected. The legacy microfinance module remains disabled in production routing.
- FDR/DPS create/edit/approval/encashment/report guards and corresponding menu/action visibility. FDR encashment review checks the requested decision permission.
- Savings member action guards, nominee-write guards and a separate permission for deleting approved savings transactions.
- Card member/employee DataTable and operation guards, payment collection permissions, settings permissions and matching menu visibility.
- Accounts DataTables require their own account-head/payment-mode/voucher-type permissions.
- Inter-company settlement list/send/receive/reject/cancel permissions; inter-company ledger uses report/ledger permissions.
- Backup routes restricted to Admin; undefined backup resource actions removed.
- Manager/SR target routes now check the permissions used by their menus; SR distribution/edit require their respective action permissions.
- Fixed asset categories require their own view/action permissions and module permission.

## Verification

- PHP syntax and Blade compilation pass.
- Database inventory: 646 permissions, 10 roles; all four orphan-reference integrity checks return zero.
- No registered route references a permission absent from the database.
- Final combined permission regression: 185 tests passed, 1,791 assertions (76.69 seconds).
- Financial success paths were not executed as part of these permission checks; invalid requests and database transactions prevent posting real test transactions.

## Remaining manual review

This is not a claim that every application authorization path is complete. The refreshed static matrices still contain review candidates, including shared CommonController helpers/attachments, legacy SR resource actions, workspace/dashboard data visibility and older unused view/menu references. Self-service/authentication routes and service-level authorization also appear as static candidates and must not be treated as automatically vulnerable.

Public `/clear` and `/migrate` remain excluded at the user's explicit request.

The HTML report and confirmed-findings CSV retain the original audit narrative. The JSON and route/menu/UI matrices have been refreshed; use them with this progress record when planning the remaining manual review.
