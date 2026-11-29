<?php
// Read-only permission inventory. No assignment, seed or migration is executed.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$data = [
 'permissions' => DB::table('permissions')->orderBy('id')->get(['id','name','guard_name','parent_id'])->toArray(),
 'roles' => DB::table('roles')->orderBy('id')->get(['id','name','guard_name'])->toArray(),
 'role_permissions' => DB::table('role_has_permissions')->get()->toArray(),
 'integrity' => [
   'orphan_role_permissions' => DB::table('role_has_permissions as rp')->leftJoin('roles as r','r.id','=','rp.role_id')->leftJoin('permissions as p','p.id','=','rp.permission_id')->where(fn ($q) => $q->whereNull('r.id')->orWhereNull('p.id'))->count(),
   'orphan_direct_permission_ids' => DB::table('model_has_permissions as mp')->leftJoin('permissions as p','p.id','=','mp.permission_id')->whereNull('p.id')->count(),
   'orphan_role_ids' => DB::table('model_has_roles as mr')->leftJoin('roles as r','r.id','=','mr.role_id')->whereNull('r.id')->count(),
   'orphan_parent_ids' => DB::table('permissions as p')->leftJoin('permissions as parent','parent.id','=','p.parent_id')->whereNotNull('p.parent_id')->whereNull('parent.id')->count(),
 ],
 'direct_assignment_count' => DB::table('model_has_permissions')->count(),
 'role_assignment_count' => DB::table('model_has_roles')->count(),
];
file_put_contents(__DIR__.'/../docs/audits/permissions-2026-11-29/database.json', json_encode($data, JSON_PRETTY_PRINT));
echo 'Read-only inventory: '.count($data['permissions']).' permissions, '.count($data['roles']).' roles.'.PHP_EOL;
